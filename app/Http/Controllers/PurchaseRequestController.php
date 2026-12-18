<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Product;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseRequestController extends Controller
{
    public function storeFromCart(Request $request): RedirectResponse
    {
        $buyer = $request->user();
        $this->ensureCanPurchase($buyer);
        app(CheckoutService::class)->expireDueCheckouts();

        $purchaseRequest = DB::transaction(function () use ($buyer): PurchaseRequest {
            User::query()->lockForUpdate()->findOrFail($buyer->id);
            $cart = Cart::query()->where('user_id', $buyer->id)->lockForUpdate()->first();

            if ($cart === null) {
                throw ValidationException::withMessages([
                    'cart' => 'Keranjang kosong. Tambahkan produk sebelum mengirim permintaan.',
                ]);
            }

            $cartItems = $cart->items()
                ->with('activeCheckout')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'Keranjang kosong. Tambahkan produk sebelum mengirim permintaan.',
                ]);
            }

            if ($cartItems->contains(fn ($item): bool => $item->isLockedByActiveCheckout())) {
                throw ValidationException::withMessages([
                    'cart' => 'Satu atau beberapa item sedang dipakai dalam checkout aktif dan tidak dapat dikirim sebagai Purchase Request.',
                ]);
            }

            $products = Product::query()
                ->with(['category', 'farmerProfile', 'resellerProfile'])
                ->whereIn('id', $cartItems->pluck('product_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $lines = [];
            $sellerIds = [];
            $total = 0;

            foreach ($cartItems as $cartItem) {
                /** @var Product|null $product */
                $product = $products->get($cartItem->product_id);
                if ($product === null) {
                    throw ValidationException::withMessages([
                        'cart' => 'Salah satu produk di keranjang sudah tidak tersedia.',
                    ]);
                }

                $this->validateProductAndQuantity($product, (float) $cartItem->quantity);
                $sellerId = $this->sellerId($product);
                if ($sellerId === null || $sellerId === $buyer->id) {
                    throw ValidationException::withMessages([
                        'cart' => 'Permintaan hanya dapat dibuat untuk produk milik penjual lain yang valid.',
                    ]);
                }

                $sellerIds[$sellerId] = $sellerId;
                $quantity = round((float) $cartItem->quantity, 3);
                $unitPrice = $product->priceForQuantity($quantity);
                $lineTotal = (int) round($unitPrice * $quantity);
                $total += $lineTotal;
                $lines[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price_idr' => $unitPrice,
                    'line_total_idr' => $lineTotal,
                ];
            }

            if (count($sellerIds) !== 1) {
                throw ValidationException::withMessages([
                    'cart' => 'Permintaan pembelian hanya dapat berisi produk dari satu seller. Pisahkan produk seller lain ke permintaan terpisah.',
                ]);
            }

            $purchaseRequest = PurchaseRequest::query()->create([
                'buyer_id' => $buyer->id,
                'seller_id' => array_values($sellerIds)[0],
                'status' => 'pending',
                'total_amount_idr' => $total,
            ]);

            foreach ($lines as $line) {
                /** @var Product $product */
                $product = $line['product'];
                $purchaseRequest->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_code' => $product->unit_code,
                    'unit_price_idr' => $line['unit_price_idr'],
                    'quantity' => $line['quantity'],
                    'line_total_idr' => $line['line_total_idr'],
                ]);
            }

            $purchaseRequest->statusHistory()->create([
                'actor_user_id' => $buyer->id,
                'from_status' => null,
                'to_status' => 'pending',
            ]);
            $cart->items()->whereIn('id', $cartItems->modelKeys())->delete();

            return $purchaseRequest;
        });

        return redirect()
            ->route('purchase-requests.show', $purchaseRequest)
            ->with('status', 'Permintaan pembelian berhasil dikirim kepada seller. Ini belum merupakan pembayaran.');
    }

    public function index(Request $request): View
    {
        $buyer = $request->user();
        $this->ensureCanPurchase($buyer);
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(PurchaseRequest::STATUSES)],
        ]);

        $requests = PurchaseRequest::query()
            ->where('buyer_id', $buyer->id)
            ->with(['seller', 'items'])
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('dashboard.purchase-requests.index', [
            'requests' => $requests,
            'statusLabels' => PurchaseRequest::STATUS_LABELS,
            'selectedStatus' => $filters['status'] ?? null,
        ]);
    }

    public function show(Request $request, PurchaseRequest $purchaseRequest): View
    {
        $buyer = $request->user();
        $this->ensureCanPurchase($buyer);
        abort_unless($purchaseRequest->buyer_id === $buyer->id, 404);
        $purchaseRequest->load(['seller', 'items', 'statusHistory.actor']);

        return view('dashboard.purchase-requests.show', [
            'purchaseRequest' => $purchaseRequest,
            'statusLabels' => PurchaseRequest::STATUS_LABELS,
            'canCancel' => $purchaseRequest->status === 'pending',
        ]);
    }

    public function cancel(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $buyer = $request->user();
        $this->ensureCanPurchase($buyer);
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($buyer, $purchaseRequest, $validated): void {
            $lockedRequest = PurchaseRequest::query()
                ->where('buyer_id', $buyer->id)
                ->lockForUpdate()
                ->findOrFail($purchaseRequest->id);

            if ($lockedRequest->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Permintaan hanya dapat dibatalkan sebelum seller menerima.',
                ]);
            }

            $lockedRequest->update(['status' => 'cancelled']);
            $lockedRequest->statusHistory()->create([
                'actor_user_id' => $buyer->id,
                'from_status' => 'pending',
                'to_status' => 'cancelled',
                'note' => filled($validated['note'] ?? null) ? trim($validated['note']) : null,
            ]);
        });

        return redirect()
            ->route('purchase-requests.show', $purchaseRequest)
            ->with('status', 'Permintaan pembelian berhasil dibatalkan.');
    }

    private function ensureCanPurchase(User $user): void
    {
        abort_unless(
            $user->hasBuyerAccess(),
            403,
            'Permintaan pembelian hanya tersedia untuk akun pembeli atau reseller.',
        );
    }

    private function validateProductAndQuantity(Product $product, float $quantity): void
    {
        $available = $product->moderation_status === 'approved'
            && $product->status === 'published'
            && $product->published_at !== null
            && $product->expires_at !== null
            && $product->expires_at->isFuture()
            && (float) $product->stock_quantity >= (float) $product->minimum_purchase_quantity
            && $product->category?->is_active === true;

        if (! $available) {
            throw ValidationException::withMessages([
                'cart' => 'Ada produk di keranjang yang sudah tidak tersedia.',
            ]);
        }

        if ($quantity < (float) $product->minimum_purchase_quantity || $quantity > (float) $product->stock_quantity) {
            throw ValidationException::withMessages([
                'cart' => 'Jumlah salah satu produk tidak memenuhi minimum atau melebihi stok saat ini.',
            ]);
        }
    }

    private function sellerId(Product $product): ?int
    {
        $farmerId = $product->farmerProfile?->user_id;
        $resellerId = $product->resellerProfile?->user_id;

        if ($farmerId !== null && $resellerId !== null) {
            throw ValidationException::withMessages([
                'cart' => 'Data seller pada salah satu produk tidak valid. Hubungi administrator.',
            ]);
        }

        return $farmerId ?? $resellerId;
    }
}
