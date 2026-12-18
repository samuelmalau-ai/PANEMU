@extends('layouts.marketplace')

@php
    $sellerLocation = collect([$product->sellerCity(), $product->sellerProvince()])
        ->filter()
        ->implode(', ');
    $minimumQuantity = (float) $product->minimum_purchase_quantity;
    $minimumFormatted = rtrim(rtrim(number_format($minimumQuantity, 3, ',', '.'), '0'), ',');
    $stockFormatted = rtrim(rtrim(number_format((float) $product->stock_quantity, 3, ',', '.'), '0'), ',');
    $wholesaleAvailable = $product->wholesale_price_idr !== null
        && $product->wholesale_minimum_quantity !== null;
    $wholesaleMinimum = $wholesaleAvailable
        ? rtrim(rtrim(number_format((float) $product->wholesale_minimum_quantity, 3, ',', '.'), '0'), ',')
        : null;
    $initialQuantity = number_format($minimumQuantity, 3, '.', '');
    $initialPrice = $product->priceForQuantity($minimumQuantity);
@endphp

@section('title', $product->name.' — PANEMU')
@section('meta_description', \Illuminate\Support\Str::limit($product->description, 155))

@section('content')
    <main id="konten-utama" class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        @if (session('status'))
            <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800" role="alert">{{ session('error') }}</p>
        @endif

        <nav aria-label="Breadcrumb" class="text-sm text-panemu-muted">
            <ol class="flex flex-wrap items-center gap-2">
                <li><a href="{{ route('home') }}" class="hover:text-panemu-green hover:underline">Marketplace</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('home', ['category' => $product->category->slug]) }}" class="hover:text-panemu-green hover:underline">{{ $product->category->name }}</a></li>
                <li aria-hidden="true">/</li>
                <li class="font-medium text-panemu-ink" aria-current="page">{{ $product->name }}</li>
            </ol>
        </nav>

        <section class="grid items-start gap-5 lg:grid-cols-12" aria-label="Detail produk">
            <div class="space-y-3 rounded-2xl border border-panemu-line bg-white p-3 shadow-sm sm:p-4 lg:col-span-5">
                <div id="product-gallery-main" class="relative aspect-[4/3] overflow-hidden rounded-xl bg-panemu-surface-alt">
                    @if ($product->images->isNotEmpty())
                        <img
                            id="main-product-image"
                            src="{{ \Illuminate\Support\Facades\Storage::url($product->images->first()->path) }}"
                            alt="{{ $product->images->first()->alt_text ?: $product->name }}"
                            class="h-full w-full object-cover"
                        >
                    @else
                        <div class="flex h-full flex-col items-center justify-center gap-2 text-panemu-muted">
                            <span class="material-symbols-outlined text-5xl text-panemu-green/50" aria-hidden="true">eco</span>
                            <span class="text-sm">Foto produk belum tersedia</span>
                        </div>
                    @endif
                    <span class="absolute left-3 top-3 rounded-full bg-white/95 px-3 py-1 text-xs font-semibold text-panemu-green shadow-sm">
                        {{ $product->category->name }}
                    </span>
                </div>
                @if ($product->images->count() > 1)
                    <div class="grid grid-cols-4 gap-2" aria-label="Galeri foto produk">
                        @foreach ($product->images as $image)
                            <button
                                type="button"
                                data-product-image="{{ \Illuminate\Support\Facades\Storage::url($image->path) }}"
                                data-product-alt="{{ $image->alt_text ?: $product->name }}"
                                class="overflow-hidden rounded-lg border border-panemu-line bg-panemu-surface-alt transition hover:border-panemu-green focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green"
                                aria-label="Tampilkan foto {{ $loop->iteration }}"
                            >
                                <img src="{{ \Illuminate\Support\Facades\Storage::url($image->path) }}" alt="" class="aspect-[4/3] w-full object-cover" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="space-y-5 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5 lg:col-span-4">
                <div class="space-y-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-panemu-green-soft px-2.5 py-1 text-xs font-semibold text-panemu-green-ink">
                        <span class="material-symbols-outlined text-sm" aria-hidden="true">schedule</span>
                        Tayang sampai {{ $product->expires_at->format('d M Y') }}
                    </span>
                    <h1 class="font-display text-2xl leading-tight text-panemu-ink sm:text-3xl">{{ $product->name }}</h1>
                    <p class="text-sm text-panemu-muted">{{ $product->category->name }} <span aria-hidden="true">·</span> {{ $sellerLocation !== '' ? $sellerLocation : 'Lokasi belum dicantumkan' }}</p>
                </div>

                <div class="space-y-2 rounded-xl border border-panemu-line bg-panemu-surface p-4 tabular-nums">
                    <div class="flex flex-wrap items-baseline gap-2">
                        <strong id="active-unit-price" class="font-display text-2xl text-panemu-green">Rp {{ number_format($initialPrice, 0, ',', '.') }}</strong>
                        <span id="active-price-label" class="text-sm text-panemu-muted">/ {{ $product->unit_code }}{{ $product->isWholesaleQuantity($minimumQuantity) ? ' · Harga grosir' : '' }}</span>
                    </div>
                    <p class="text-sm text-panemu-muted">
                        Harga satuan
                        <strong class="text-panemu-ink">Rp {{ number_format($product->price_idr, 0, ',', '.') }}/{{ $product->unit_code }}</strong>
                        · Minimum {{ $minimumFormatted }} {{ $product->unit_code }}.
                    </p>
                    @if ($wholesaleAvailable)
                        <p class="border-t border-panemu-line pt-2 text-sm text-panemu-muted">
                            Harga grosir
                            <strong class="text-panemu-ink">Rp {{ number_format($product->wholesale_price_idr, 0, ',', '.') }}/{{ $product->unit_code }}</strong>
                            berlaku mulai {{ $wholesaleMinimum }} {{ $product->unit_code }}.
                        </p>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-3 text-sm tabular-nums">
                    <div class="rounded-xl border border-panemu-line p-3">
                        <span class="block text-xs text-panemu-muted">Stok tersedia</span>
                        <strong class="mt-1 block text-panemu-ink">{{ $stockFormatted }} {{ $product->unit_code }}</strong>
                    </div>
                    <div class="rounded-xl border border-panemu-line p-3">
                        <span class="block text-xs text-panemu-muted">Minimum pembelian</span>
                        <strong class="mt-1 block text-panemu-ink">{{ $minimumFormatted }} {{ $product->unit_code }}</strong>
                    </div>
                </div>

                <div class="space-y-2 border-t border-panemu-line pt-4">
                    <h2 class="font-display text-lg text-panemu-ink">Deskripsi produk</h2>
                    <p class="whitespace-pre-line text-sm leading-6 text-panemu-muted">{{ $product->description }}</p>
                </div>

                <div class="space-y-3 border-t border-panemu-line pt-4">
                    <div class="flex items-center gap-3">
                        @if ($sellerProfile?->profile_image_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($sellerProfile->profile_image_path) }}" alt="" class="h-11 w-11 rounded-full border border-panemu-line object-cover">
                        @else
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-panemu-green-soft text-panemu-green" aria-hidden="true">
                                <span class="material-symbols-outlined">storefront</span>
                            </span>
                        @endif
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-panemu-ink">{{ $product->sellerName() }}</p>
                            <p class="truncate text-xs text-panemu-muted">{{ $sellerLocation !== '' ? $sellerLocation : 'Lokasi belum dicantumkan' }}</p>
                        </div>
                    </div>
                    @if ($canViewSellerProfile)
                        <a href="{{ route('marketplace.sellers.show', ['sellerType' => $sellerType, 'sellerProfile' => $sellerProfile->id]) }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-panemu-green px-3 py-2.5 text-sm font-semibold text-panemu-green transition hover:bg-panemu-green-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green">
                            <span class="material-symbols-outlined text-lg" aria-hidden="true">store</span>
                            Lihat profil toko
                        </a>
                    @endif
                    @auth
                        @if ($canPurchase)
                            <form method="POST" action="{{ route('conversations.start', $product) }}">
                                @csrf
                                <button type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-panemu-line px-3 py-2.5 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green">
                                    <span class="material-symbols-outlined text-lg" aria-hidden="true">chat</span>
                                    Chat / tanya penjual
                                </button>
                            </form>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-panemu-line px-3 py-2.5 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                            <span class="material-symbols-outlined text-lg" aria-hidden="true">chat</span>
                            Masuk untuk menghubungi penjual
                        </a>
                    @endauth
                </div>
            </div>

            <aside class="space-y-4 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm lg:sticky lg:top-24 lg:col-span-3 sm:p-5" aria-labelledby="purchase-heading">
                <div class="flex items-start justify-between gap-2">
                    <h2 id="purchase-heading" class="font-display text-lg text-panemu-ink">Atur jumlah pembelian</h2>
                    <span class="shrink-0 rounded-full bg-panemu-surface px-2.5 py-1 text-xs font-semibold text-panemu-muted">MOQ {{ $minimumFormatted }} {{ $product->unit_code }}</span>
                </div>

                @if (! $stockAvailable)
                    <p class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2.5 text-sm text-amber-900" role="status">Stok belum mencukupi minimum pembelian.</p>
                @elseif ($canAddToCart)
                    <form id="product-purchase-form" method="POST" action="{{ route('cart.items.store', $product) }}" class="space-y-4">
                        @csrf
                        <div class="flex items-center justify-between gap-3">
                            <label for="detail-quantity" class="text-sm font-semibold text-panemu-ink">Jumlah ({{ $product->unit_code }})</label>
                            <div class="flex items-center overflow-hidden rounded-xl border border-panemu-outline">
                                <button type="button" id="quantity-decrease" class="flex h-10 w-10 items-center justify-center text-panemu-ink hover:bg-panemu-surface" aria-label="Kurangi jumlah">
                                    <span class="material-symbols-outlined" aria-hidden="true">remove</span>
                                </button>
                                <input
                                    id="detail-quantity"
                                    name="quantity"
                                    type="number"
                                    data-number-format="decimal"
                                    value="{{ $initialQuantity }}"
                                    min="{{ number_format($minimumQuantity, 3, '.', '') }}"
                                    max="{{ number_format((float) $product->stock_quantity, 3, '.', '') }}"
                                    step="0.001"
                                    required
                                    class="w-24 border-0 px-1 text-center text-sm font-semibold tabular-nums text-panemu-ink focus:ring-0"
                                    aria-describedby="quantity-validation"
                                >
                                <button type="button" id="quantity-increase" class="flex h-10 w-10 items-center justify-center text-panemu-green hover:bg-panemu-green-soft" aria-label="Tambah jumlah">
                                    <span class="material-symbols-outlined" aria-hidden="true">add</span>
                                </button>
                            </div>
                        </div>
                        <p class="text-right text-xs text-panemu-muted">Maksimal {{ $stockFormatted }} {{ $product->unit_code }}</p>
                        <p id="quantity-validation" class="hidden rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900" role="status" aria-live="polite"></p>

                        <div class="space-y-2 border-t border-panemu-line pt-3 tabular-nums">
                            <div class="flex items-center justify-between gap-3 text-sm">
                                <span class="text-panemu-muted">Harga per satuan</span>
                                <strong id="summary-unit-price" class="text-panemu-ink">Rp {{ number_format($initialPrice, 0, ',', '.') }}/{{ $product->unit_code }}</strong>
                            </div>
                            <div class="flex items-baseline justify-between gap-3">
                                <span class="text-sm text-panemu-muted">Estimasi subtotal</span>
                                <strong id="detail-subtotal" class="font-display text-xl text-panemu-green">Rp {{ number_format((int) round($initialPrice * $minimumQuantity), 0, ',', '.') }}</strong>
                            </div>
                            <p class="text-xs leading-5 text-panemu-muted">Estimasi dihitung dari jumlah yang dipilih. Harga dan stok akan divalidasi kembali saat masuk keranjang.</p>
                        </div>

                        <button id="add-to-cart-button" type="submit" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-4 py-3 text-sm font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                            <span class="material-symbols-outlined text-lg" aria-hidden="true">add_shopping_cart</span>
                            Tambahkan ke keranjang
                        </button>
                    </form>
                @elseif (auth()->check() && $sellerUserId === auth()->id())
                    <p class="rounded-xl border border-sky-200 bg-sky-50 px-3 py-2.5 text-sm text-sky-900">Anda adalah penjual produk ini.</p>
                @elseif (auth()->check())
                    <p class="rounded-xl border border-sky-200 bg-sky-50 px-3 py-2.5 text-sm text-sky-900">Keranjang hanya tersedia untuk akun pembeli atau reseller.</p>
                @else
                    <div class="space-y-3">
                        <p class="text-sm leading-5 text-panemu-muted">Masuk sebagai pembeli atau reseller untuk menambahkan produk ke keranjang.</p>
                        <a href="{{ route('login') }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-panemu-green px-4 py-3 text-sm font-semibold text-panemu-green transition hover:bg-panemu-green-soft">
                            <span class="material-symbols-outlined text-lg" aria-hidden="true">login</span>
                            Masuk untuk membeli
                        </a>
                    </div>
                @endif

                <p class="text-center text-xs leading-5 text-panemu-muted">Produk aktif ditayangkan maksimal 7 hari. Permintaan pembelian bukan pembayaran atau konfirmasi transaksi.</p>
            </aside>
        </section>

        <section class="grid gap-5 lg:grid-cols-2" aria-label="Informasi tambahan produk">
            <article class="space-y-4 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5">
                <div class="flex items-center justify-between border-b border-panemu-line pb-3">
                    <h2 class="font-display text-lg text-panemu-ink">Informasi panen &amp; asal</h2>
                    <span class="material-symbols-outlined text-2xl text-panemu-green" aria-hidden="true">eco</span>
                </div>
                <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="rounded-xl bg-panemu-surface p-3">
                        <dt class="text-xs text-panemu-muted">Tanggal panen</dt>
                        <dd class="mt-1 text-sm font-semibold text-panemu-ink">Belum dicantumkan</dd>
                    </div>
                    <div class="rounded-xl bg-panemu-surface p-3">
                        <dt class="text-xs text-panemu-muted">Lokasi penjual</dt>
                        <dd class="mt-1 text-sm font-semibold text-panemu-ink">{{ $sellerLocation !== '' ? $sellerLocation : 'Belum dicantumkan' }}</dd>
                    </div>
                </dl>
                <p class="text-sm leading-6 text-panemu-muted">Informasi tanggal panen dan kondisi panen belum tersedia pada data produk ini.</p>
            </article>

            <article class="space-y-4 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5">
                <div class="flex items-center justify-between border-b border-panemu-line pb-3">
                    <h2 class="font-display text-lg text-panemu-ink">Spesifikasi produk</h2>
                    <span class="material-symbols-outlined text-2xl text-panemu-green" aria-hidden="true">fact_check</span>
                </div>
                <dl class="divide-y divide-panemu-line text-sm">
                    <div class="flex justify-between gap-4 py-3">
                        <dt class="text-panemu-muted">Satuan</dt>
                        <dd class="font-semibold text-panemu-ink">{{ $product->unit_code }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-3">
                        <dt class="text-panemu-muted">Grade / kualitas</dt>
                        <dd class="font-semibold text-panemu-ink">Belum dicantumkan</dd>
                    </div>
                    <div class="flex justify-between gap-4 py-3">
                        <dt class="text-panemu-muted">Minimum pembelian</dt>
                        <dd class="font-semibold text-panemu-ink">{{ $minimumFormatted }} {{ $product->unit_code }}</dd>
                    </div>
                    @if ($wholesaleAvailable)
                        <div class="flex justify-between gap-4 py-3">
                            <dt class="text-panemu-muted">MOQ harga grosir</dt>
                            <dd class="font-semibold text-panemu-ink">{{ $wholesaleMinimum }} {{ $product->unit_code }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-4 py-3">
                        <dt class="text-panemu-muted">Batas masa tayang</dt>
                        <dd class="text-right font-semibold text-panemu-ink">{{ $product->expires_at->format('d M Y') }}</dd>
                    </div>
                </dl>
            </article>
        </section>

        <section class="grid gap-5 lg:grid-cols-2" aria-label="Riwayat harga dan ulasan">
            <article class="rounded-2xl border border-panemu-line bg-white p-5 shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-panemu-green-soft text-panemu-green" aria-hidden="true">
                        <span class="material-symbols-outlined">query_stats</span>
                    </span>
                    <div>
                        <h2 class="font-display text-lg text-panemu-ink">Riwayat harga</h2>
                        <p class="text-xs text-panemu-muted">Berdasarkan transaksi selesai yang tercatat.</p>
                    </div>
                </div>
                <p class="mt-4 rounded-xl border border-dashed border-panemu-outline bg-panemu-surface px-4 py-5 text-center text-sm text-panemu-muted">Data riwayat harga belum tersedia.</p>
            </article>
            <article class="rounded-2xl border border-panemu-line bg-white p-5 shadow-sm">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-panemu-green-soft text-panemu-green" aria-hidden="true">
                        <span class="material-symbols-outlined">reviews</span>
                    </span>
                    <div>
                        <h2 class="font-display text-lg text-panemu-ink">Rating &amp; ulasan</h2>
                        <p class="text-xs text-panemu-muted">Ulasan hanya ditampilkan bila tersedia dari sistem PANEMU.</p>
                    </div>
                </div>
                <p class="mt-4 rounded-xl border border-dashed border-panemu-outline bg-panemu-surface px-4 py-5 text-center text-sm text-panemu-muted">Belum ada data ulasan untuk produk ini.</p>
            </article>
        </section>

        @if ($relatedProducts->isNotEmpty())
            <section aria-labelledby="related-products-heading" class="space-y-4">
                <div>
                    <h2 id="related-products-heading" class="font-display text-xl text-panemu-ink">Produk serupa</h2>
                    <p class="mt-1 text-sm text-panemu-muted">Produk aktif lain pada kategori yang sama.</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($relatedProducts as $relatedProduct)
                        <a href="{{ route('marketplace.products.show', $relatedProduct) }}" class="group overflow-hidden rounded-xl border border-panemu-line bg-white transition hover:border-panemu-green hover:shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green">
                            <div class="aspect-[4/3] overflow-hidden bg-panemu-surface-alt">
                                @if ($relatedProduct->images->isNotEmpty())
                                    <img src="{{ \Illuminate\Support\Facades\Storage::url($relatedProduct->images->first()->path) }}" alt="{{ $relatedProduct->images->first()->alt_text ?: $relatedProduct->name }}" class="h-full w-full object-cover transition duration-300 group-hover:scale-105" loading="lazy">
                                @else
                                    <div class="flex h-full items-center justify-center text-panemu-green/60"><span class="material-symbols-outlined text-4xl" aria-hidden="true">eco</span></div>
                                @endif
                            </div>
                            <div class="space-y-1 p-3.5">
                                <p class="line-clamp-2 min-h-10 text-sm font-semibold text-panemu-ink group-hover:text-panemu-green">{{ $relatedProduct->name }}</p>
                                <p class="text-sm font-bold text-panemu-green">Rp {{ number_format($relatedProduct->price_idr, 0, ',', '.') }}/{{ $relatedProduct->unit_code }}</p>
                                <p class="truncate text-xs text-panemu-muted">{{ $relatedProduct->sellerCity() }}, {{ $relatedProduct->sellerProvince() }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </main>

    @if ($canAddToCart)
        <script>
            (() => {
                document.addEventListener('DOMContentLoaded', () => {
                    const quantityInput = document.getElementById('detail-quantity');
                    const priceDisplay = document.getElementById('active-unit-price');
                    const priceLabel = document.getElementById('active-price-label');
                    const summaryPrice = document.getElementById('summary-unit-price');
                    const subtotal = document.getElementById('detail-subtotal');
                    const validation = document.getElementById('quantity-validation');
                    const submitButton = document.getElementById('add-to-cart-button');
                    const minimum = Number(quantityInput.min);
                    const maximum = Number(quantityInput.max);
                    const retailPrice = {{ (int) $product->price_idr }};
                    const wholesalePrice = {{ $wholesaleAvailable ? (int) $product->wholesale_price_idr : 'null' }};
                    const wholesaleMinimum = {{ $wholesaleAvailable ? (float) $product->wholesale_minimum_quantity : 'null' }};
                    const unit = @json($product->unit_code);
                    const formatPrice = value => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value);
                    const formatQuantity = value => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 }).format(value);
                    const readQuantity = () => {
                        const value = String(quantityInput.value);
                        const normalized = quantityInput.type === 'number'
                            ? value
                            : value.replace(/\./g, '').replace(',', '.');

                        return Number(normalized);
                    };

                    function updatePurchaseSummary() {
                        const quantity = readQuantity();
                        const hasWholesalePrice = wholesalePrice !== null
                            && wholesaleMinimum !== null
                            && quantity >= wholesaleMinimum;
                        const unitPrice = hasWholesalePrice ? wholesalePrice : retailPrice;
                        const invalid = !Number.isFinite(quantity) || quantity < minimum || quantity > maximum;

                        priceDisplay.textContent = formatPrice(unitPrice);
                        priceLabel.textContent = '/ ' + unit + (hasWholesalePrice ? ' · Harga grosir' : '');
                        summaryPrice.textContent = formatPrice(unitPrice) + '/' + unit;
                        subtotal.textContent = formatPrice(Math.round(Math.max(quantity, 0) * unitPrice));
                        validation.textContent = quantity < minimum
                            ? 'Jumlah minimal ' + minimum + ' ' + unit + '.'
                            : quantity > maximum
                                ? 'Jumlah melebihi stok tersedia (' + maximum + ' ' + unit + ').'
                                : '';
                        validation.classList.toggle('hidden', !invalid);
                        submitButton.disabled = invalid;
                        submitButton.classList.toggle('cursor-not-allowed', invalid);
                        submitButton.classList.toggle('opacity-50', invalid);
                    }

                    document.getElementById('quantity-decrease').addEventListener('click', () => {
                        quantityInput.value = formatQuantity(Math.max(minimum, readQuantity() - 1));
                        quantityInput.dispatchEvent(new Event('input', { bubbles: true }));
                    });
                    document.getElementById('quantity-increase').addEventListener('click', () => {
                        quantityInput.value = formatQuantity(Math.min(maximum, readQuantity() + 1));
                        quantityInput.dispatchEvent(new Event('input', { bubbles: true }));
                    });
                    quantityInput.addEventListener('input', () => queueMicrotask(updatePurchaseSummary));
                    updatePurchaseSummary();
                }, { once: true });
            })();
        </script>
    @endif

    @if ($product->images->count() > 1)
        <script>
            document.querySelectorAll('[data-product-image]').forEach(button => {
                button.addEventListener('click', () => {
                    const mainImage = document.getElementById('main-product-image');
                    mainImage.src = button.dataset.productImage;
                    mainImage.alt = button.dataset.productAlt;
                });
            });
        </script>
    @endif
@endsection
