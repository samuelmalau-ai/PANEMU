<div class="mt-3">
    @auth
        @if ($canAddToCart)
            <div class="space-y-2">
                <form method="POST" action="{{ route('cart.items.store', $product) }}">
                    @csrf
                    <input type="hidden" name="quantity" value="{{ number_format((float) $product->minimum_purchase_quantity, 3, '.', '') }}">
                    <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-panemu-green px-3 py-2 text-xs font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">add_shopping_cart</span>
                        Tambahkan ke keranjang
                    </button>
                </form>
                @php
                    $sellerUserId = $product->farmerProfile?->user_id ?? $product->resellerProfile?->user_id;
                @endphp
                @if ($sellerUserId !== auth()->id())
                    <form method="POST" action="{{ route('conversations.start', $product) }}">
                        @csrf
                        <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg border border-panemu-green px-3 py-2 text-xs font-semibold text-panemu-green transition hover:bg-panemu-green-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">chat</span>
                            Tanya dan tawar penjual
                        </button>
                    </form>
                @endif
            </div>
        @endif
    @else
        <a href="{{ route('login') }}" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg border border-panemu-green px-3 py-2 text-xs font-semibold text-panemu-green transition hover:bg-panemu-green-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green">
            <span class="material-symbols-outlined text-[16px]" aria-hidden="true">login</span>
            Masuk untuk membeli
        </a>
    @endauth
</div>
