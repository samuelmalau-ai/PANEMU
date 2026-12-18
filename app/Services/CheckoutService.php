<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\CheckoutTransaction;
use App\Models\ConversationOffer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\StockReservation;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function startFromCart(User $buyer): CheckoutTransaction
    {
        $this->expireDueCheckouts();

        return DB::transaction(function () use ($buyer): CheckoutTransaction {
            $lockedBuyer = User::query()->lockForUpdate()->findOrFail($buyer->id);
            $this->ensureCanBuy($lockedBuyer);
            $address = $this->shippingAddress($lockedBuyer);
            $cart = Cart::query()->where('user_id', $lockedBuyer->id)->lockForUpdate()->first();

            if ($cart === null) {
                throw ValidationException::withMessages(['cart' => 'Keranjang masih kosong.']);
            }

            $cartItems = CartItem::query()
                ->with('activeCheckout')
                ->where('cart_id', $cart->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Keranjang masih kosong.']);
            }

            foreach ($cartItems as $item) {
                if ($item->isLockedByActiveCheckout()) {
                    throw ValidationException::withMessages([
                        'cart' => 'Satu atau beberapa item keranjang sudah terhubung ke checkout aktif.',
                    ]);
                }
            }

            $products = $this->lockProducts($cartItems->pluck('product_id')->all());
            $this->ensureNoOtherActiveCheckout($lockedBuyer, $products->keys()->all());
            $checkout = $this->newCheckout($lockedBuyer, $cart, $address, 'cart');
            $this->createSellerOrders($checkout, $cartItems, $products, false);

            return $checkout->load('orders.items');
        }, 3);
    }

    public function startFromAgreement(User $buyer, ConversationOffer $offer): CheckoutTransaction
    {
        $this->expireDueCheckouts();

        return DB::transaction(function () use ($buyer, $offer): CheckoutTransaction {
            $lockedBuyer = User::query()->lockForUpdate()->findOrFail($buyer->id);
            $this->ensureCanBuy($lockedBuyer);
            $address = $this->shippingAddress($lockedBuyer);
            $lockedOffer = ConversationOffer::query()->lockForUpdate()->findOrFail($offer->id);
            $conversation = $lockedOffer->conversation()->lockForUpdate()->firstOrFail();
            if ($conversation->buyer_id !== $lockedBuyer->id) {
                abort(403);
            }

            $offerCheckouts = CheckoutTransaction::query()
                ->where('source_conversation_offer_id', $lockedOffer->id)
                ->orderByDesc('id');
            $existingCheckout = (clone $offerCheckouts)
                ->activeForUse()
                ->first();

            if ($existingCheckout !== null) {
                return $existingCheckout->load('orders.items');
            }

            if (
                (clone $offerCheckouts)->where('status', 'paid')->exists()
                || (clone $offerCheckouts)->whereHas('payment', fn ($query) => $query->where('status', 'successful'))->exists()
            ) {
                throw ValidationException::withMessages([
                    'offer' => 'Kesepakatan ini sudah digunakan untuk checkout yang berhasil dibayar. Buat kesepakatan baru untuk pembelian berikutnya.',
                ]);
            }

            if ($lockedOffer->status !== 'accepted' || $lockedOffer->responded_at === null) {
                throw ValidationException::withMessages([
                    'offer' => 'Pembayaran hanya dapat dimulai setelah pembeli dan penjual menyepakati tawaran.',
                ]);
            }

            if (! $lockedOffer->responded_at->copy()->addHours(24)->isFuture()) {
                throw ValidationException::withMessages([
                    'offer' => 'Masa berlaku kesepakatan 24 jam sudah berakhir. Minta penawaran baru kepada penjual.',
                ]);
            }

            if (
                $lockedOffer->agreed_product_id === null
                || $lockedOffer->agreed_seller_user_id === null
                || $lockedOffer->agreed_unit_code === null
            ) {
                throw ValidationException::withMessages([
                    'offer' => 'Kesepakatan ini belum memiliki snapshot produk dan satuan yang diperlukan. Buat kesepakatan baru.',
                ]);
            }

            $cart = Cart::query()->where('user_id', $lockedBuyer->id)->lockForUpdate()->first();
            if ($cart !== null && $cart->items()->where('product_id', $lockedOffer->agreed_product_id)->exists()) {
                throw ValidationException::withMessages([
                    'cart' => 'Produk kesepakatan masih ada di keranjang. Hapus item tersebut dahulu agar tidak terjadi pembelian ganda.',
                ]);
            }

            $product = $this->lockProducts([$lockedOffer->agreed_product_id])->first();
            if ($product === null) {
                throw ValidationException::withMessages([
                    'product' => 'Produk kesepakatan sudah tidak tersedia.',
                ]);
            }

            $seller = $this->validateProduct($product);
            if ($seller['user_id'] === $lockedBuyer->id) {
                throw ValidationException::withMessages([
                    'seller' => 'Anda tidak dapat membeli produk milik Anda sendiri.',
                ]);
            }
            if (
                $conversation->product_id !== $product->id
                || $conversation->seller_id !== $seller['user_id']
                || $lockedOffer->agreed_seller_user_id !== $seller['user_id']
                || $lockedOffer->agreed_unit_code !== $product->unit_code
            ) {
                throw ValidationException::withMessages([
                    'offer' => 'Produk, satuan, atau identitas penjual sudah berubah sejak kesepakatan. Kesepakatan tidak dapat digunakan.',
                ]);
            }

            $this->validateQuantity($product, $lockedOffer->quantity);
            $this->ensureAvailableStock($product, $lockedOffer->quantity);
            $this->ensureNoOtherActiveCheckout($lockedBuyer, [$product->id]);

            $checkout = $this->newCheckout($lockedBuyer, null, $address, 'negotiation', $lockedOffer);
            $order = $this->newOrder($checkout, $seller);
            $order->items()->create([
                'product_id' => $product->id,
                'product_name_snapshot' => $product->name,
                'unit_code_snapshot' => $lockedOffer->agreed_unit_code,
                'unit_price_idr' => $lockedOffer->price_idr,
                'quantity' => $lockedOffer->quantity,
                'line_total_idr' => $this->lineTotal($lockedOffer->price_idr, $lockedOffer->quantity),
            ]);
            $this->refreshOrderSubtotal($order);
            $this->recordOrderStatus($order, null, $order->status, 'Checkout dimulai dari kesepakatan negosiasi.');

            return $checkout->load('orders.items');
        }, 3);
    }

    public function confirmShipping(User $sellerUser, Order $order, array $shipping): CheckoutTransaction
    {
        $deadlinePassed = false;
        $finalizationErrors = null;
        $updatedCheckout = DB::transaction(function () use (
            $sellerUser,
            $order,
            $shipping,
            &$deadlinePassed,
            &$finalizationErrors,
        ): CheckoutTransaction {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);
            abort_unless($lockedOrder->seller_user_id === $sellerUser->id, 403);

            $checkout = CheckoutTransaction::query()
                ->lockForUpdate()
                ->findOrFail($lockedOrder->checkout_transaction_id);

            if ($checkout->status !== 'awaiting_shipping_confirmation') {
                throw ValidationException::withMessages([
                    'checkout' => 'Checkout ini tidak lagi menunggu konfirmasi ongkir.',
                ]);
            }

            if (! $checkout->shipping_deadline_at->isFuture()) {
                $this->closeCheckout($checkout, 'expired', 'Batas satu jam konfirmasi ongkir telah berakhir.');
                $deadlinePassed = true;

                return $checkout->fresh()->load('orders.items', 'payment');
            }

            if ($lockedOrder->shipping_confirmed_at !== null) {
                throw ValidationException::withMessages([
                    'shipping' => 'Informasi ongkir untuk pesanan ini sudah dikonfirmasi.',
                ]);
            }

            $lockedOrder->update([
                'shipping_method' => $shipping['shipping_method'],
                'shipping_fee_idr' => (int) $shipping['shipping_fee_idr'],
                'estimated_delivery' => $shipping['estimated_delivery'],
                'shipping_confirmation_note' => $shipping['shipping_confirmation_note'] ?? null,
                'shipping_status' => 'confirmed',
                'shipping_confirmed_at' => now(),
            ]);

            $allConfirmed = ! $checkout->orders()
                ->whereNull('shipping_confirmed_at')
                ->exists();

            if ($allConfirmed) {
                try {
                    $this->finalizeCheckout($checkout);
                } catch (ValidationException $exception) {
                    $finalizationErrors = $exception->errors();
                    $reason = collect($finalizationErrors)->flatten()->first();
                    $this->closeCheckout(
                        $checkout,
                        'closed_unpaid',
                        is_string($reason) ? $reason : 'Validasi akhir checkout gagal.',
                    );
                }
            }

            return $checkout->fresh()->load('orders.items', 'payment');
        }, 3);

        if ($deadlinePassed) {
            throw ValidationException::withMessages([
                'checkout' => 'Batas satu jam konfirmasi ongkir telah berakhir.',
            ]);
        }

        if ($finalizationErrors !== null) {
            throw ValidationException::withMessages($finalizationErrors);
        }

        return $updatedCheckout;
    }

    public function expireDueCheckouts(): int
    {
        $expiredCount = 0;
        $dueCheckouts = CheckoutTransaction::query()
            ->where(function ($query): void {
                $query->where(function ($query): void {
                    $query->where('status', 'awaiting_shipping_confirmation')
                        ->where('shipping_deadline_at', '<=', now());
                })->orWhere(function ($query): void {
                    $query->where('status', 'pending_payment')
                        ->where('expires_at', '<=', now());
                });
            })
            ->orderBy('id')
            ->pluck('id');

        foreach ($dueCheckouts as $checkoutId) {
            $expired = DB::transaction(function () use ($checkoutId): bool {
                $checkout = CheckoutTransaction::query()->lockForUpdate()->find($checkoutId);
                if ($checkout === null) {
                    return false;
                }

                if (
                    $checkout->status === 'awaiting_shipping_confirmation'
                    && ! $checkout->shipping_deadline_at->isFuture()
                ) {
                    $this->closeCheckout($checkout, 'expired', 'Batas satu jam konfirmasi ongkir telah berakhir.');

                    return true;
                }

                if ($checkout->status === 'pending_payment' && ! $checkout->expires_at->isFuture()) {
                    $payment = $checkout->payment;
                    if ($payment !== null && $payment->status === 'pending') {
                        $payment->update(['status' => 'expired']);
                    }
                    $this->closeCheckout($checkout, 'expired', 'Batas pembayaran 30 menit telah berakhir.');

                    return true;
                }

                return false;
            }, 3);

            $expiredCount += (int) $expired;
        }

        return $expiredCount;
    }

    public function closeFromPayment(
        CheckoutTransaction $checkout,
        string $status,
        string $reason,
    ): void {
        $this->closeCheckout($checkout, $status, $reason);
    }

    private function finalizeCheckout(CheckoutTransaction $checkout): void
    {
        $checkout->loadMissing(['orders.items.product.category', 'sourceOffer.conversation']);
        $items = $checkout->orders->flatMap(fn (Order $order) => $order->items);
        $products = $this->lockProducts($items->pluck('product_id')->all());

        foreach ($checkout->orders as $order) {
            $seller = $this->validateSellerForOrder($order);
            if ($order->shipping_confirmed_at === null || $order->shipping_fee_idr === null) {
                throw ValidationException::withMessages([
                    'shipping' => 'Semua penjual harus mengonfirmasi ongkir sebelum checkout dapat dibayar.',
                ]);
            }

            foreach ($order->items as $item) {
                $product = $products->get($item->product_id);
                if ($product === null) {
                    throw ValidationException::withMessages([
                        'product' => "Produk {$item->product_name_snapshot} tidak lagi tersedia.",
                    ]);
                }

                $currentSeller = $this->validateProduct($product);
                if (
                    $currentSeller['user_id'] !== $order->seller_user_id
                    || $currentSeller['type'] !== $order->seller_type_snapshot
                    || $seller['user_id'] !== $order->seller_user_id
                ) {
                    throw ValidationException::withMessages([
                        'seller' => "Identitas penjual untuk {$item->product_name_snapshot} sudah berubah.",
                    ]);
                }

                $this->validateQuantity($product, $item->quantity);
                if ($product->unit_code !== $item->unit_code_snapshot) {
                    throw ValidationException::withMessages([
                        'product' => "Satuan produk {$item->product_name_snapshot} sudah berubah.",
                    ]);
                }

                if ($checkout->source_type === 'negotiation') {
                    $this->validateAgreementSnapshot($checkout, $item, $product);
                } elseif ($product->priceForQuantity((float) $item->quantity) !== $item->unit_price_idr) {
                    throw ValidationException::withMessages([
                        'price' => "Harga {$item->product_name_snapshot} berubah. Mulai checkout baru untuk melihat harga terbaru.",
                    ]);
                }

                $this->ensureAvailableStock($product, $item->quantity);
            }
        }

        $now = now();
        $expiresAt = $now->copy()->addMinutes(30);
        foreach ($items as $item) {
            StockReservation::query()->create([
                'order_item_id' => $item->id,
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'status' => 'active',
                'expires_at' => $expiresAt,
            ]);
        }

        $shippingTotal = (int) $checkout->orders->sum('shipping_fee_idr');
        $productSubtotal = (int) $checkout->orders->sum('product_subtotal_idr');
        $checkout->update([
            'status' => 'pending_payment',
            'product_subtotal_idr' => $productSubtotal,
            'shipping_total_idr' => $shippingTotal,
            'total_amount_idr' => $productSubtotal + $shippingTotal,
            'finalized_at' => $now,
            'expires_at' => $expiresAt,
        ]);

        foreach ($checkout->orders as $order) {
            $fromStatus = $order->status;
            $order->update([
                'status' => 'awaiting_payment',
                'total_amount_idr' => $order->product_subtotal_idr + (int) $order->shipping_fee_idr,
            ]);
            $this->recordOrderStatus($order, $fromStatus, 'awaiting_payment', 'Ongkir dikonfirmasi; checkout final dan stok direservasi.');
        }
    }

    private function validateAgreementSnapshot(
        CheckoutTransaction $checkout,
        OrderItem $item,
        Product $product,
    ): void {
        $offer = $checkout->sourceOffer;

        if (
            $offer === null
            || $offer->status !== 'accepted'
            || $offer->responded_at === null
            || ! $offer->responded_at->copy()->addHours(24)->isFuture()
        ) {
            throw ValidationException::withMessages([
                'offer' => 'Kesepakatan sudah tidak berlaku. Minta penawaran baru kepada penjual.',
            ]);
        }

        if (
            $offer->agreed_product_id !== $product->id
            || $offer->agreed_seller_user_id !== $checkout->orders->first()->seller_user_id
            || $offer->agreed_unit_code !== $item->unit_code_snapshot
            || $offer->price_idr !== $item->unit_price_idr
            || (int) round((float) $offer->quantity * 1000) !== (int) round((float) $item->quantity * 1000)
        ) {
            throw ValidationException::withMessages([
                'offer' => 'Snapshot harga, jumlah, satuan, produk, atau penjual tidak lagi cocok dengan kesepakatan.',
            ]);
        }
    }

    private function newCheckout(
        User $buyer,
        ?Cart $cart,
        string $address,
        string $sourceType,
        ?ConversationOffer $offer = null,
    ): CheckoutTransaction {
        $now = now();

        return CheckoutTransaction::query()->create([
            'checkout_number' => 'PNM-'.now()->format('ymdHis').'-'.str_replace('-', '', (string) Str::uuid()),
            'buyer_id' => $buyer->id,
            'cart_id' => $cart?->id,
            'source_conversation_offer_id' => $offer?->id,
            'source_type' => $sourceType,
            'status' => 'awaiting_shipping_confirmation',
            'currency' => 'IDR',
            'shipping_address_snapshot' => $address,
            'shipping_requested_at' => $now,
            'shipping_deadline_at' => $now->copy()->addHour(),
        ]);
    }

    private function createSellerOrders(
        CheckoutTransaction $checkout,
        EloquentCollection $cartItems,
        Collection $products,
        bool $negotiated,
    ): void {
        $sellerGroups = [];

        foreach ($cartItems as $cartItem) {
            $product = $products->get($cartItem->product_id);
            if ($product === null) {
                throw ValidationException::withMessages(['product' => 'Satu atau beberapa produk keranjang tidak lagi tersedia.']);
            }

            $seller = $this->validateProduct($product);
            $this->validateQuantity($product, $cartItem->quantity);
            $this->ensureAvailableStock($product, $cartItem->quantity);
            $this->ensureNoOtherActiveCheckout($checkout->buyer, [$product->id], $checkout->id);

            $unitPrice = $product->priceForQuantity((float) $cartItem->quantity);
            if ($seller['user_id'] === $checkout->buyer_id) {
                throw ValidationException::withMessages([
                    'seller' => "Anda tidak dapat membeli produk milik Anda sendiri ({$product->name}).",
                ]);
            }

            $key = $seller['user_id'].'-'.$seller['type'];
            $sellerGroups[$key] ??= ['seller' => $seller, 'items' => []];
            $sellerGroups[$key]['items'][] = [
                'cart_item' => $cartItem,
                'product' => $product,
                'unit_price' => $unitPrice,
            ];
        }

        foreach ($sellerGroups as $group) {
            $order = $this->newOrder($checkout, $group['seller']);
            foreach ($group['items'] as $entry) {
                /** @var CartItem $cartItem */
                $cartItem = $entry['cart_item'];
                /** @var Product $product */
                $product = $entry['product'];
                $order->items()->create([
                    'product_id' => $product->id,
                    'cart_item_id' => $negotiated ? null : $cartItem->id,
                    'product_name_snapshot' => $product->name,
                    'unit_code_snapshot' => $product->unit_code,
                    'unit_price_idr' => $entry['unit_price'],
                    'quantity' => $cartItem->quantity,
                    'line_total_idr' => $this->lineTotal($entry['unit_price'], $cartItem->quantity),
                ]);

                if (! $negotiated) {
                    $cartItem->update(['active_checkout_transaction_id' => $checkout->id]);
                }
            }

            $this->refreshOrderSubtotal($order);
            $this->recordOrderStatus($order, null, $order->status, 'Checkout menunggu konfirmasi ongkir penjual.');
        }
    }

    private function newOrder(CheckoutTransaction $checkout, array $seller): Order
    {
        return $checkout->orders()->create([
            'seller_user_id' => $seller['user_id'],
            'seller_name_snapshot' => $seller['name'],
            'seller_type_snapshot' => $seller['type'],
            'status' => 'awaiting_shipping_confirmation',
            'shipping_status' => 'pending',
        ]);
    }

    private function refreshOrderSubtotal(Order $order): void
    {
        $subtotal = (int) $order->items()->sum('line_total_idr');
        $order->update([
            'product_subtotal_idr' => $subtotal,
            'total_amount_idr' => $subtotal,
        ]);
    }

    private function validateSellerForOrder(Order $order): array
    {
        return [
            'user_id' => $order->seller_user_id,
            'type' => $order->seller_type_snapshot,
        ];
    }

    private function validateProduct(Product $product): array
    {
        $product->loadMissing(['category', 'farmerProfile', 'resellerProfile']);

        if (
            $product->moderation_status !== 'approved'
            || $product->status !== 'published'
            || $product->published_at === null
            || $product->expires_at === null
            || ! $product->expires_at->isFuture()
            || $product->category?->is_active !== true
        ) {
            throw ValidationException::withMessages([
                'product' => "Produk {$product->name} tidak lagi aktif atau tidak disetujui.",
            ]);
        }

        $hasFarmer = $product->farmer_profile_id !== null;
        $hasReseller = $product->reseller_profile_id !== null;
        if ($hasFarmer === $hasReseller) {
            throw ValidationException::withMessages([
                'seller' => "Produk {$product->name} tidak memiliki tepat satu pemilik penjual yang valid.",
            ]);
        }

        if ($hasFarmer) {
            $profile = $product->farmerProfile;
            $type = 'farmer';
            $name = $profile?->farm_name;
        } else {
            $profile = $product->resellerProfile;
            $type = 'reseller';
            $name = $profile?->store_name;
        }

        if (
            $profile === null
            || $profile->review_status !== 'approved'
            || $profile->store_status !== 'active'
            || ! $profile->user()->whereHas('roles', fn ($query) => $query->where('slug', $type))->exists()
        ) {
            throw ValidationException::withMessages([
                'seller' => "Penjual produk {$product->name} tidak aktif atau belum disetujui untuk berjualan.",
            ]);
        }

        return [
            'user_id' => (int) $profile->user_id,
            'type' => $type,
            'name' => (string) $name,
        ];
    }

    private function lockProducts(array $productIds): Collection
    {
        $ids = array_values(array_unique(array_map('intval', $productIds)));
        sort($ids);

        return Product::query()
            ->with(['category', 'farmerProfile', 'resellerProfile'])
            ->whereIn('id', $ids)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
    }

    private function ensureNoOtherActiveCheckout(User $buyer, array $productIds, ?int $exceptCheckoutId = null): void
    {
        $query = CheckoutTransaction::query()
            ->where('buyer_id', $buyer->id)
            ->activeForUse()
            ->whereHas('orders.items', fn ($items) => $items->whereIn('product_id', $productIds));

        if ($exceptCheckoutId !== null) {
            $query->whereKeyNot($exceptCheckoutId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'checkout' => 'Produk ini sudah ada di checkout aktif Anda. Selesaikan atau tunggu checkout tersebut ditutup sebelum memulai checkout lain.',
            ]);
        }
    }

    private function ensureAvailableStock(Product $product, int|float|string $quantity): void
    {
        $reserved = (float) StockReservation::query()
            ->where('product_id', $product->id)
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->sum('quantity');
        $availableMilli = (int) round(((float) $product->stock_quantity - $reserved) * 1000);
        $requestedMilli = (int) round((float) $quantity * 1000);

        if ($requestedMilli > $availableMilli) {
            throw ValidationException::withMessages([
                'stock' => "Stok tersedia untuk {$product->name} tidak mencukupi.",
            ]);
        }
    }

    private function validateQuantity(Product $product, int|float|string $quantity): void
    {
        if ((int) round((float) $quantity * 1000) < (int) round((float) $product->minimum_purchase_quantity * 1000)) {
            throw ValidationException::withMessages([
                'quantity' => "Jumlah {$product->name} di bawah MOQ yang berlaku.",
            ]);
        }
    }

    private function ensureCanBuy(User $buyer): void
    {
        abort_unless($buyer->hasBuyerAccess(), 403, 'Checkout hanya tersedia untuk akun pembeli.');
    }

    private function shippingAddress(User $buyer): string
    {
        $address = trim((string) $buyer->profile()->value('address'));
        if ($address === '') {
            throw ValidationException::withMessages([
                'address' => 'Tambahkan alamat lengkap di Profil Pengguna sebelum memulai checkout.',
            ]);
        }

        return $address;
    }

    private function lineTotal(int $unitPrice, int|float|string $quantity): int
    {
        return (int) round($unitPrice * (float) $quantity);
    }

    private function recordOrderStatus(Order $order, ?string $from, string $to, string $note): void
    {
        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
        ]);
    }

    private function closeCheckout(CheckoutTransaction $checkout, string $status, string $reason): void
    {
        $checkout->update([
            'status' => $status,
            'failure_reason' => $reason,
        ]);

        StockReservation::query()
            ->whereHas('orderItem.order', fn ($query) => $query->where('checkout_transaction_id', $checkout->id))
            ->where('status', 'active')
            ->update([
                'status' => $status === 'expired' ? 'expired' : 'released',
                'released_at' => now(),
                'updated_at' => now(),
            ]);

        CartItem::query()
            ->where('active_checkout_transaction_id', $checkout->id)
            ->update([
                'active_checkout_transaction_id' => null,
                'updated_at' => now(),
            ]);

        foreach ($checkout->orders()->whereNotIn('status', ['cancelled', 'delivered'])->get() as $order) {
            $fromStatus = $order->status;
            $order->update(['status' => 'cancelled']);
            $this->recordOrderStatus($order, $fromStatus, 'cancelled', $reason);
        }
    }
}
