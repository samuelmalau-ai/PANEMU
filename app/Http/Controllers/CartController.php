<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\CheckoutTransaction;
use App\Models\Product;
use App\Models\User;
use App\Services\CheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $this->ensureCanPurchase($user);
        app(CheckoutService::class)->expireDueCheckouts();

        $cart = $user->cart()
            ->with([
                'items.activeCheckout',
                'items.product.category',
                'items.product.farmerProfile',
                'items.product.resellerProfile',
                'items.product.images',
            ])
            ->first();

        $subtotal = 0;
        $lines = ($cart?->items ?? collect())->map(function (CartItem $item) use (&$subtotal) {
            $product = $item->product;
            $available = $this->productIsAvailable($product)
                && (float) $item->quantity >= (float) $product->minimum_purchase_quantity
                && (float) $item->quantity <= (float) $product->stock_quantity;
            $unitPrice = $product->priceForQuantity((float) $item->quantity);
            $lineSubtotal = $available ? (int) round($unitPrice * (float) $item->quantity) : null;

            if ($lineSubtotal !== null) {
                $subtotal += $lineSubtotal;
            }

            return [
                'item' => $item,
                'available' => $available,
                'lineSubtotal' => $lineSubtotal,
            ];
        });

        return view('cart.index', [
            'cart' => $cart,
            'lines' => $lines,
            'subtotal' => $subtotal,
            'categories' => Category::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get(),
            'searchTerm' => '',
            'selectedCategorySlug' => null,
            'priceMin' => null,
            'priceMax' => null,
            'selectedProvince' => null,
            'sort' => 'latest',
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $this->ensureCanPurchase($user);
        app(CheckoutService::class)->expireDueCheckouts();

        $validator = Validator::make($request->all(), [
            'quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
        ]);

        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first());
        }

        try {
            DB::transaction(function () use ($user, $product, $validator) {
                User::query()->lockForUpdate()->findOrFail($user->id);
                $product = Product::query()->with('category')->lockForUpdate()->findOrFail($product->id);
                $this->ensureProductIsAvailable($product);

                $cart = $user->cart()->firstOrCreate();
                $item = $cart->items()->where('product_id', $product->id)->lockForUpdate()->first();
                $this->ensureProductIsNotInNegotiatedCheckout($user, $product);
                if ($item !== null) {
                    $this->ensureCartItemIsNotLocked($item);
                }
                $quantity = round((float) $validator->validated()['quantity'] + (float) ($item?->quantity ?? 0), 3);
                $this->validateQuantity($product, $quantity);

                if ($item) {
                    $item->update(['quantity' => $quantity]);
                } else {
                    $cart->items()->create([
                        'product_id' => $product->id,
                        'quantity' => $quantity,
                    ]);
                }
            });
        } catch (ValidationException $exception) {
            $messages = $exception->errors();
            $message = reset($messages)[0] ?? null;

            if (! is_string($message)) {
                throw $exception;
            }

            return back()->with('error', $message);
        }

        return redirect()->route('cart.index')->with('status', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function update(Request $request, int $cartItem): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $this->ensureCanPurchase($user);
        app(CheckoutService::class)->expireDueCheckouts();

        $data = $request->validate([
            'quantity' => ['required', 'numeric', 'gt:0', 'decimal:0,3'],
        ]);

        DB::transaction(function () use ($user, $cartItem, $data) {
            $item = $this->findUserCartItem($user, $cartItem, true);
            $this->ensureCartItemIsNotLocked($item);
            $product = Product::query()->with('category')->lockForUpdate()->findOrFail($item->product_id);
            $this->ensureProductIsAvailable($product);
            $quantity = round((float) $data['quantity'], 3);
            $this->validateQuantity($product, $quantity);

            $item->update(['quantity' => $quantity]);
        });

        return redirect()->route('cart.index')->with('status', 'Jumlah produk di keranjang berhasil diperbarui.');
    }

    public function destroy(Request $request, int $cartItem): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $this->ensureCanPurchase($user);
        app(CheckoutService::class)->expireDueCheckouts();

        DB::transaction(function () use ($user, $cartItem): void {
            $item = $this->findUserCartItem($user, $cartItem, true);
            $this->ensureCartItemIsNotLocked($item);
            $item->delete();
        });

        return redirect()->route('cart.index')->with('status', 'Produk dihapus dari keranjang.');
    }

    private function ensureCanPurchase(User $user): void
    {
        abort_unless(
            $user->hasBuyerAccess(),
            403,
            'Keranjang hanya tersedia untuk akun pembeli atau reseller.'
        );
    }

    private function ensureCartItemIsNotLocked(CartItem $item): void
    {
        if ($item->isLockedByActiveCheckout()) {
            throw ValidationException::withMessages([
                'cart' => 'Item ini sedang dipakai dalam checkout aktif dan belum dapat diubah.',
            ]);
        }
    }

    private function ensureProductIsNotInNegotiatedCheckout(User $user, Product $product): void
    {
        $inActiveNegotiatedCheckout = CheckoutTransaction::query()
            ->where('buyer_id', $user->id)
            ->where('source_type', 'negotiation')
            ->activeForUse()
            ->whereHas('orders.items', fn ($query) => $query->where('product_id', $product->id))
            ->exists();

        if ($inActiveNegotiatedCheckout) {
            throw ValidationException::withMessages([
                'cart' => 'Produk ini sedang berada dalam checkout negosiasi aktif. Tunggu sampai checkout ditutup sebelum menambahkannya ke keranjang.',
            ]);
        }
    }

    private function findUserCartItem(User $user, int $itemId, bool $lock = false): CartItem
    {
        $cart = Cart::query()->where('user_id', $user->id)->firstOrFail();
        $items = $cart->items();

        if ($lock) {
            $items->lockForUpdate();
        }

        return $items->findOrFail($itemId);
    }

    private function ensureProductIsAvailable(Product $product): void
    {
        if (! $this->productIsAvailable($product)) {
            throw ValidationException::withMessages([
                'product' => 'Produk sudah tidak tersedia untuk dibeli.',
            ]);
        }
    }

    private function productIsAvailable(Product $product): bool
    {
        return $product->moderation_status === 'approved'
            && $product->status === 'published'
            && $product->published_at !== null
            && $product->expires_at !== null
            && $product->expires_at->isFuture()
            && (float) $product->stock_quantity >= (float) $product->minimum_purchase_quantity
            && $product->category?->is_active === true;
    }

    private function validateQuantity(Product $product, float $quantity): void
    {
        if ($quantity < (float) $product->minimum_purchase_quantity) {
            throw ValidationException::withMessages([
                'quantity' => 'Jumlah pembelian tidak boleh di bawah minimum produk.',
            ]);
        }

        if ($quantity > (float) $product->stock_quantity) {
            throw ValidationException::withMessages([
                'quantity' => 'Jumlah melebihi stok produk yang tersedia.',
            ]);
        }
    }
}
