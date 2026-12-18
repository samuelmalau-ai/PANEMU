@props([
    'product',
    'variant' => 'default',
    'canAddToCart' => false,
])

@php
    $minQtyFormatted = rtrim(rtrim(number_format((float) $product->minimum_purchase_quantity, 3, ',', '.'), '0'), ',');
    $stockFormatted = rtrim(rtrim(number_format((float) $product->stock_quantity, 3, ',', '.'), '0'), ',');
    $priceFormatted = number_format($product->price_idr, 0, ',', '.');
    $sellerName = $product->sellerName();
    $sellerLocation = trim(($product->sellerCity() ?? '').', '.($product->sellerProvince() ?? ''), ', ');
@endphp

@if ($variant === 'compact')
    <article {{ $attributes->merge(['class' => 'flex flex-col justify-between rounded-xl bg-white p-4 text-panemu-ink shadow-sm']) }}>
        <div>
            <div class="flex items-start gap-3">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-panemu-green-soft text-panemu-green" aria-hidden="true">
                    <span class="material-symbols-outlined text-2xl">eco</span>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-panemu-green">{{ $product->category->name }}</p>
                    <h3 class="mt-1 line-clamp-2 text-sm font-semibold">
                        <a href="{{ route('marketplace.products.show', $product) }}" class="rounded-sm hover:text-panemu-green focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green">{{ $product->name }}</a>
                    </h3>
                    <p class="mt-1 truncate text-xs text-panemu-muted">{{ $sellerName }}</p>
                </div>
            </div>
            <p class="mt-3 text-base font-bold text-panemu-green tabular-nums">
                Rp {{ $priceFormatted }}
                <span class="text-xs font-medium text-panemu-muted">/{{ $product->unit_code }}</span>
            </p>
        </div>

        <div class="mt-3">
            <div class="grid grid-cols-2 gap-2 rounded-lg bg-panemu-surface p-2.5 text-xs tabular-nums">
                <div>
                    <span class="block text-panemu-muted">Minimum</span>
                    <span class="mt-0.5 block font-semibold">{{ $minQtyFormatted }} {{ $product->unit_code }}</span>
                </div>
                <div>
                    <span class="block text-panemu-muted">Stok</span>
                    <span class="mt-0.5 block font-semibold">{{ $stockFormatted }} {{ $product->unit_code }}</span>
                </div>
            </div>
            <p class="mt-2 truncate text-xs text-panemu-muted">{{ $sellerLocation }}</p>
            @include('components.marketplace.partials.add-to-cart-action')
        </div>
    </article>
@else
    <article {{ $attributes->merge(['class' => 'group flex flex-col overflow-hidden rounded-xl border border-panemu-line bg-white transition hover:border-panemu-green hover:shadow-md hover:shadow-panemu-green/10']) }}>
        <div class="relative aspect-[4/3] overflow-hidden bg-panemu-surface-alt">
            <a href="{{ route('marketplace.products.show', $product) }}" class="block h-full w-full focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-panemu-green" aria-label="Lihat detail {{ $product->name }}">
                @if ($product->images->isNotEmpty())
                    <img
                        src="{{ \Illuminate\Support\Facades\Storage::url($product->images->first()->path) }}"
                        alt="{{ $product->images->first()->alt_text ?: $product->name }}"
                        class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                        loading="lazy"
                    >
                @else
                    <div class="flex h-full flex-col items-center justify-center gap-1.5 text-panemu-green/60" aria-label="Gambar produk belum tersedia">
                        <span class="material-symbols-outlined text-4xl" aria-hidden="true">eco</span>
                        <span class="text-[11px] font-medium text-panemu-muted">Belum ada foto produk</span>
                    </div>
                @endif
            </a>
            @if ((float) $product->minimum_purchase_quantity > 1)
                <span class="absolute left-2.5 top-2.5 rounded bg-panemu-wholesale px-2 py-0.5 text-[10px] font-bold text-white shadow-sm">
                    Min. {{ $minQtyFormatted }} {{ $product->unit_code }}
                </span>
            @endif
        </div>

        <div class="flex flex-1 flex-col p-3.5">
            <p class="text-xs font-semibold text-panemu-green">{{ $product->category->name }}</p>
            <h3 class="mt-1 min-h-12 font-semibold leading-6 text-panemu-ink transition group-hover:text-panemu-green">
                <a href="{{ route('marketplace.products.show', $product) }}" class="line-clamp-2 rounded-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green">{{ $product->name }}</a>
            </h3>
            <p class="mt-2 font-display text-lg font-bold text-panemu-green tabular-nums">
                Rp {{ $priceFormatted }}
                <span class="font-sans text-sm font-medium text-panemu-muted">/{{ $product->unit_code }}</span>
            </p>
            <div class="mt-3 space-y-1.5 rounded-lg border border-panemu-line bg-panemu-surface p-2.5 text-xs tabular-nums">
                <p class="flex justify-between gap-2">
                    <span class="text-panemu-muted">Min. pembelian:</span>
                    <span class="font-semibold text-panemu-ink">{{ $minQtyFormatted }} {{ $product->unit_code }}</span>
                </p>
                <p class="flex justify-between gap-2">
                    <span class="text-panemu-muted">Stok tersedia:</span>
                    <span class="font-semibold text-panemu-green">{{ $stockFormatted }} {{ $product->unit_code }}</span>
                </p>
            </div>
            <div class="mt-auto space-y-1 border-t border-panemu-line pt-3 text-xs">
                <p class="flex items-center gap-1 truncate font-medium text-panemu-ink">
                    <span class="material-symbols-outlined shrink-0 text-[14px] text-panemu-green" aria-hidden="true">storefront</span>
                    <span class="truncate">{{ $sellerName }}</span>
                </p>
                <p class="flex items-center gap-1 truncate text-panemu-muted">
                    <span class="material-symbols-outlined shrink-0 text-[14px]" aria-hidden="true">location_on</span>
                    <span class="truncate">{{ $sellerLocation }}</span>
                </p>
            </div>
            @include('components.marketplace.partials.add-to-cart-action')
        </div>
    </article>
@endif
