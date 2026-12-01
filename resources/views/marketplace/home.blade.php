@extends('layouts.marketplace')

@section('title', 'PANEMU — Marketplace Hasil Pertanian')
@section('meta_description', 'Jelajahi produk pertanian, harga per satuan, stok, dan informasi penjual di PANEMU.')

@section('content')
    <main id="konten-utama" class="mx-auto max-w-7xl space-y-8 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        <section class="grid items-stretch gap-5 lg:grid-cols-12" aria-label="Selamat datang di PANEMU">
            <div class="relative isolate overflow-hidden rounded-2xl border border-slate-950 bg-slate-950 px-6 py-9 text-white shadow-sm sm:px-9 sm:py-12 lg:col-span-8 lg:px-10">
                <svg viewBox="0 0 900 440" class="pointer-events-none absolute inset-0 -z-10 h-full w-full" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                    <defs>
                        <linearGradient id="field-background" x1="0" x2="1" y1="0" y2="1">
                            <stop offset="0" stop-color="#0f172a"/>
                            <stop offset="1" stop-color="#005A2B"/>
                        </linearGradient>
                        <linearGradient id="field-shade" x1="0" x2="1">
                            <stop offset="0" stop-color="#020617" stop-opacity=".96"/>
                            <stop offset=".62" stop-color="#020617" stop-opacity=".72"/>
                            <stop offset="1" stop-color="#020617" stop-opacity=".28"/>
                        </linearGradient>
                    </defs>
                    <rect width="900" height="440" fill="url(#field-background)"/>
                    <path d="M360 440 620 0h280v440Z" fill="#00773B" opacity=".34"/>
                    <path d="M470 440 700 0M540 440 770 0M610 440 840 0M680 440 900 20" fill="none" stroke="#b7e4c7" stroke-opacity=".16" stroke-width="3"/>
                    <rect width="900" height="440" fill="url(#field-shade)"/>
                </svg>
                <div class="relative max-w-2xl">
                    <p class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.14em] text-emerald-50">
                        <span class="h-2 w-2 rounded-full bg-lime-300" aria-hidden="true"></span>
                        Pasar hasil tani langsung
                    </p>
                    <h1 class="mt-4 font-display text-3xl leading-tight sm:text-4xl">
                        Temukan panen segar dan stok langsung dari petani.
                    </h1>
                    <p class="mt-3 max-w-xl text-sm leading-6 text-emerald-50/85 sm:text-base sm:leading-7">
                        Jelajahi produk pertanian dengan harga per satuan, stok, dan minimum pembelian yang dicantumkan penjual.
                    </p>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="#produk" class="inline-flex items-center gap-2 rounded-lg bg-white px-4 py-2.5 text-sm font-semibold text-panemu-green-dark transition hover:bg-emerald-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-white focus-visible:ring-offset-2 focus-visible:ring-offset-panemu-green-dark">
                            Belanja hasil panen
                            <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" aria-hidden="true">
                                <path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </a>
                        <a href="#kategori" class="inline-flex items-center gap-2 rounded-lg border border-white/30 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/15 focus:outline-none focus-visible:ring-2 focus-visible:ring-white">
                            Jelajahi kategori
                        </a>
                    </div>
                </div>

            </div>

            <aside class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5 lg:col-span-4" aria-labelledby="latest-products-heading">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 id="latest-products-heading" class="font-display text-lg text-panemu-ink">Penawaran terbaru</h2>
                        <p class="mt-1 text-xs text-panemu-muted">Harga/unit sesuai informasi penjual.</p>
                    </div>
                    <span class="rounded bg-panemu-green-soft px-2 py-1 text-[10px] font-semibold text-panemu-green">Harga penjual</span>
                </div>
                @if ($latestProducts->isNotEmpty())
                    <ul class="mt-4 space-y-2">
                        @foreach ($latestProducts as $product)
                            <li class="flex items-center justify-between gap-3 rounded-xl border border-panemu-line bg-panemu-surface p-2.5">
                                <div class="min-w-0">
                                    <span class="block truncate text-xs font-semibold text-panemu-ink">{{ $product->name }}</span>
                                    <span class="mt-1 block truncate text-[11px] text-panemu-muted">{{ $product->farmerProfile->city }}, {{ $product->farmerProfile->province }}</span>
                                </div>
                                <div class="shrink-0 text-right">
                                    <span class="block text-xs font-bold text-panemu-green">Rp {{ number_format($product->price_idr, 0, ',', '.') }}</span>
                                    <span class="text-[10px] text-panemu-muted">/{{ $product->unit_code }}</span>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="mt-4 flex min-h-40 flex-col items-center justify-center rounded-xl border border-dashed border-panemu-line bg-panemu-surface px-4 text-center">
                        <span class="material-symbols-outlined text-3xl text-panemu-green" aria-hidden="true">monitoring</span>
                        <p class="mt-2 text-sm font-semibold text-panemu-ink">Belum ada penawaran aktif</p>
                        <p class="mt-1 max-w-xs text-xs leading-5 text-panemu-muted">Informasi produk akan tampil setelah produk disetujui untuk ditayangkan.</p>
                    </div>
                @endif
            </aside>
        </section>

        @php
            $categoryIcons = [
                'sayuran' => 'eco',
                'buah-buahan' => 'nutrition',
                'beras-dan-biji-bijian' => 'grain',
                'umbi-umbian' => 'spa',
                'rempah' => 'psychiatry',
                'komoditas-pertanian-lainnya' => 'category',
            ];
            $categoryIconColors = [
                'sayuran' => 'bg-emerald-50 text-emerald-700',
                'buah-buahan' => 'bg-orange-50 text-orange-700',
                'beras-dan-biji-bijian' => 'bg-amber-50 text-amber-700',
                'umbi-umbian' => 'bg-purple-50 text-purple-700',
                'rempah' => 'bg-stone-100 text-stone-700',
                'komoditas-pertanian-lainnya' => 'bg-green-50 text-green-700',
            ];
        @endphp
        <section id="kategori" aria-labelledby="categories-heading" class="scroll-mt-36">
            <div class="mb-4 flex items-end justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-panemu-green">Jelajahi</p>
                    <h2 id="categories-heading" class="mt-1 font-display text-xl text-panemu-ink sm:text-2xl">
                        Kategori komoditas pertanian
                    </h2>
                </div>
                <a href="#produk" class="inline-flex shrink-0 items-center gap-1 text-sm font-semibold text-panemu-green hover:underline">
                Lihat semua
                    <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" aria-hidden="true">
                        <path d="m9 18 6-6-6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a>
            </div>
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($categories as $category)
                    <a href="{{ route('home', array_filter(['q' => $searchTerm, 'category' => $category->slug, 'price_min' => $priceMin, 'price_max' => $priceMax, 'province' => $selectedProvince, 'sort' => $sort !== 'latest' ? $sort : null], fn ($value) => $value !== null && $value !== '')) }}" class="group flex flex-col items-center rounded-xl border border-panemu-line bg-white px-3 py-4 text-center transition hover:border-panemu-green hover:shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green">
                        <span @class([
                            'mb-2 flex h-12 w-12 items-center justify-center rounded-full transition group-hover:scale-105',
                            $categoryIconColors[$category->slug] ?? 'bg-panemu-green-soft text-panemu-green',
                        ]) aria-hidden="true">
                            <span class="material-symbols-outlined text-2xl">{{ $categoryIcons[$category->slug] ?? 'category' }}</span>
                        </span>
                        <span class="text-sm font-semibold text-panemu-ink transition group-hover:text-panemu-green">{{ $category->name }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        <section id="produk" aria-labelledby="products-heading" class="scroll-mt-36">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.12em] text-panemu-green">Marketplace</p>
                    <h2 id="products-heading" class="mt-2 font-display text-2xl text-panemu-ink sm:text-3xl">
                        @if ($searchTerm !== '')
                            Hasil pencarian
                        @elseif ($selectedCategory)
                            {{ $selectedCategory->name }}
                        @else
                            Produk yang tersedia
                        @endif
                    </h2>
                    @if ($products->total() > 0)
                        <p class="mt-1 text-sm text-panemu-muted">
                            {{ number_format($products->total(), 0, ',', '.') }} produk aktif dengan informasi harga, unit, dan stok.
                        </p>
                    @else
                        <p class="mt-1 text-sm text-panemu-muted">Produk aktif yang telah disetujui untuk ditayangkan.</p>
                    @endif
                </div>

                <form action="{{ route('home') }}" method="GET" class="mt-4 grid grid-cols-2 gap-2.5 rounded-2xl border border-panemu-line bg-white p-3 shadow-sm lg:grid-cols-[1.25fr_1fr_1fr_1.2fr_1fr_auto] lg:items-end">
                    @if ($searchTerm !== '')
                        <input type="hidden" name="q" value="{{ $searchTerm }}">
                    @endif
                    <div class="col-span-2 flex items-center gap-1.5 text-sm font-semibold text-panemu-ink lg:col-span-full">
                        <span class="material-symbols-outlined text-lg text-panemu-green" aria-hidden="true">tune</span>
                        Filter produk
                    </div>
                    <div class="min-w-0">
                        <label for="filter-category" class="mb-1 block text-xs font-medium text-panemu-muted">Kategori</label>
                        <select id="filter-category" name="category" class="w-full rounded-lg border-panemu-line bg-panemu-surface py-2 pl-2.5 pr-7 text-xs text-panemu-ink focus:border-panemu-green focus:ring-panemu-green sm:text-sm">
                            <option value="">Semua kategori</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->slug }}" @selected($selectedCategorySlug === $category->slug)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="min-w-0">
                        <label for="filter-price-min" class="mb-1 block text-xs font-medium text-panemu-muted">Harga minimum (Rp)</label>
                        <input id="filter-price-min" name="price_min" type="number" min="0" value="{{ $priceMin }}" class="w-full rounded-lg border-panemu-line bg-panemu-surface py-2 px-2.5 text-xs text-panemu-ink focus:border-panemu-green focus:ring-panemu-green sm:text-sm" placeholder="Tanpa batas">
                    </div>
                    <div class="min-w-0">
                        <label for="filter-price-max" class="mb-1 block text-xs font-medium text-panemu-muted">Harga maksimum (Rp)</label>
                        <input id="filter-price-max" name="price_max" type="number" min="0" value="{{ $priceMax }}" class="w-full rounded-lg border-panemu-line bg-panemu-surface py-2 px-2.5 text-xs text-panemu-ink focus:border-panemu-green focus:ring-panemu-green sm:text-sm" placeholder="Tanpa batas">
                    </div>
                    <div class="min-w-0">
                        <label for="filter-province" class="mb-1 block text-xs font-medium text-panemu-muted">Lokasi penjual</label>
                        <select id="filter-province" name="province" class="w-full rounded-lg border-panemu-line bg-panemu-surface py-2 pl-2.5 pr-7 text-xs text-panemu-ink focus:border-panemu-green focus:ring-panemu-green sm:text-sm">
                            <option value="">Semua lokasi</option>
                            @foreach ($provinces as $province)
                                <option value="{{ $province }}" @selected($selectedProvince === $province)>{{ $province }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="min-w-0">
                        <label for="sort-products" class="mb-1 block text-xs font-medium text-panemu-muted">Urutkan</label>
                        <select id="sort-products" name="sort" class="w-full rounded-lg border-panemu-line bg-panemu-surface py-2 pl-2.5 pr-7 text-xs text-panemu-ink focus:border-panemu-green focus:ring-panemu-green sm:text-sm">
                            <option value="latest" @selected($sort === 'latest')>Terbaru</option>
                            <option value="price_asc" @selected($sort === 'price_asc')>Harga terendah</option>
                            <option value="price_desc" @selected($sort === 'price_desc')>Harga tertinggi</option>
                        </select>
                    </div>
                    <div class="col-span-2 lg:col-span-1">
                        <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg bg-panemu-green px-3.5 py-2.5 text-sm font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                            <span class="material-symbols-outlined text-base" aria-hidden="true">filter_alt</span>
                            Terapkan
                        </button>
                    </div>
                </form>
            </div>

            @if ($errors->any())
                <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    <p class="font-semibold">Filter tidak dapat digunakan.</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($products->isEmpty())
                <div class="mt-6 rounded-2xl border border-dashed border-panemu-line bg-white px-6 py-12 text-center sm:px-10">
                    <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-panemu-green-soft text-panemu-green" aria-hidden="true">
                        <svg viewBox="0 0 24 24" class="h-7 w-7" fill="none">
                            <path d="M5 19c7.5 0 13-5.5 13-13C11 6 5 11.5 5 19Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                            <path d="M5 19c2.4-4.1 5.3-6.8 9.3-9" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <h3 class="mt-5 font-display text-xl text-panemu-ink">
                        @if ($searchTerm !== '' || $selectedCategory || $priceMin !== null || $priceMax !== null || $selectedProvince !== null)
                            Belum ada produk yang cocok
                        @else
                            Belum ada produk aktif
                        @endif
                    </h3>
                    <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-panemu-muted">
                        @if ($searchTerm !== '' || $selectedCategory || $priceMin !== null || $priceMax !== null || $selectedProvince !== null)
                            Coba ubah kata pencarian atau pilih kategori lain.
                        @else
                            Produk akan muncul di sini setelah penjual melengkapi informasinya dan produk disetujui untuk tayang.
                        @endif
                    </p>
                    @if ($searchTerm !== '' || $selectedCategory || $priceMin !== null || $priceMax !== null || $selectedProvince !== null)
                        <a href="{{ route('home') }}" class="mt-5 inline-flex rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                            Hapus filter
                        </a>
                    @endif
                </div>
            @else
                <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($products as $product)
                        <article class="group flex flex-col overflow-hidden rounded-xl border border-panemu-line bg-white transition hover:border-panemu-green hover:shadow-md hover:shadow-panemu-green/5">
                            <div class="relative aspect-[4/3] overflow-hidden bg-slate-100">
                                @if ($product->images->isNotEmpty())
                                    <img
                                        src="{{ \Illuminate\Support\Facades\Storage::url($product->images->first()->path) }}"
                                        alt="{{ $product->images->first()->alt_text ?: $product->name }}"
                                        class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                                        loading="lazy"
                                    >
                                @else
                                    <div class="flex h-full items-center justify-center text-panemu-green/60" aria-label="Gambar produk belum tersedia">
                                        <svg viewBox="0 0 24 24" class="h-12 w-12" fill="none" aria-hidden="true">
                                            <path d="M5 19c7.5 0 13-5.5 13-13C11 6 5 11.5 5 19Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
                                            <path d="M5 19c2.4-4.1 5.3-6.8 9.3-9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                                        </svg>
                                    </div>
                                @endif
                            </div>
                            <div class="flex flex-1 flex-col p-3.5">
                                <p class="text-xs font-semibold text-panemu-green">{{ $product->category->name }}</p>
                                <h3 class="mt-1 line-clamp-2 min-h-12 font-semibold leading-6 text-panemu-ink transition group-hover:text-panemu-green">{{ $product->name }}</h3>
                                <p class="mt-2 text-lg font-bold text-panemu-green">
                                    Rp {{ number_format($product->price_idr, 0, ',', '.') }}
                                    <span class="text-sm font-medium text-panemu-muted">/{{ $product->unit_code }}</span>
                                </p>
                                <div class="mt-3 space-y-1.5 rounded-lg border border-panemu-line bg-panemu-surface p-2.5 text-xs">
                                    <p class="flex justify-between gap-2">
                                        <span class="text-panemu-muted">Min. pembelian:</span>
                                        <span class="font-semibold text-panemu-ink">{{ rtrim(rtrim(number_format((float) $product->minimum_purchase_quantity, 3, ',', '.'), '0'), ',') }} {{ $product->unit_code }}</span>
                                    </p>
                                    <p class="flex justify-between gap-2">
                                        <span class="text-panemu-muted">Stok tersedia:</span>
                                        <span class="font-semibold text-panemu-green">{{ rtrim(rtrim(number_format((float) $product->stock_quantity, 3, ',', '.'), '0'), ',') }} {{ $product->unit_code }}</span>
                                    </p>
                                </div>
                                <div class="mt-auto space-y-1 border-t border-panemu-line pt-3 text-xs">
                                    <p class="truncate font-medium text-panemu-ink">{{ $product->farmerProfile->farm_name }}</p>
                                    <p class="truncate text-panemu-muted">{{ $product->farmerProfile->city }}, {{ $product->farmerProfile->province }}</p>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-8">
                    {{ $products->links() }}
                </div>
            @endif
        </section>

        <section id="lokasi" class="rounded-2xl border border-panemu-line bg-white p-5 shadow-sm sm:p-6" aria-labelledby="seller-locations-heading">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-panemu-green-soft text-panemu-green" aria-hidden="true">
                    <span class="material-symbols-outlined text-xl">location_on</span>
                </span>
                <div>
                    <h2 id="seller-locations-heading" class="font-display text-lg text-panemu-ink">Jelajahi produk berdasarkan lokasi penjual</h2>
                    <p class="mt-1 text-sm text-panemu-muted">Pilih wilayah yang tersedia pada listing produk aktif.</p>
                </div>
            </div>
            @if ($provinces->isNotEmpty())
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($provinces as $province)
                        <a href="{{ route('home', ['province' => $province]) }}" class="rounded-full border border-panemu-line bg-panemu-surface px-3.5 py-2 text-sm font-medium text-panemu-muted transition hover:border-panemu-green hover:text-panemu-green">
                            {{ $province }}
                        </a>
                    @endforeach
                </div>
            @else
                <p class="mt-4 rounded-xl border border-dashed border-panemu-line bg-panemu-surface px-4 py-3 text-sm text-panemu-muted">
                    Wilayah penjual akan muncul setelah tersedia produk aktif.
                </p>
            @endif
        </section>

        <section id="minimum-pembelian" class="relative overflow-hidden rounded-2xl bg-slate-950 p-5 text-white shadow-sm sm:p-7" aria-labelledby="minimum-order-heading">
            <div class="pointer-events-none absolute -right-20 -top-28 h-72 w-72 rounded-full border-[40px] border-white/5" aria-hidden="true"></div>
            <div class="relative">
                <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded bg-panemu-green px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide">
                            <span class="material-symbols-outlined text-sm" aria-hidden="true">inventory_2</span>
                            Minimum pembelian
                        </span>
                        <h2 id="minimum-order-heading" class="mt-2 font-display text-xl sm:text-2xl">Pilihan dengan jumlah minimum tertentu</h2>
                        <p class="mt-1 max-w-2xl text-sm leading-6 text-slate-300">
                            Harga tetap per satuan; jumlah minimum mengikuti ketentuan penjual.
                        </p>
                    </div>
                </div>
                @if ($minimumOrderProducts->isNotEmpty())
                    <div class="grid gap-3 md:grid-cols-3">
                        @foreach ($minimumOrderProducts as $product)
                            <article class="rounded-xl bg-white p-4 text-panemu-ink shadow-sm">
                                <div class="flex items-start gap-3">
                                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-panemu-green-soft text-panemu-green" aria-hidden="true">
                                        <span class="material-symbols-outlined text-2xl">eco</span>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-semibold text-panemu-green">{{ $product->category->name }}</p>
                                        <h3 class="mt-1 line-clamp-2 text-sm font-semibold">{{ $product->name }}</h3>
                                        <p class="mt-1 truncate text-xs text-panemu-muted">{{ $product->farmerProfile->farm_name }}</p>
                                    </div>
                                </div>
                                <p class="mt-3 text-base font-bold text-panemu-green">
                                    Rp {{ number_format($product->price_idr, 0, ',', '.') }}
                                    <span class="text-xs font-medium text-panemu-muted">/{{ $product->unit_code }}</span>
                                </p>
                                <div class="mt-3 grid grid-cols-2 gap-2 rounded-lg bg-panemu-surface p-2.5 text-xs">
                                    <div>
                                        <span class="block text-panemu-muted">Minimum</span>
                                        <span class="mt-0.5 block font-semibold">{{ rtrim(rtrim(number_format((float) $product->minimum_purchase_quantity, 3, ',', '.'), '0'), ',') }} {{ $product->unit_code }}</span>
                                    </div>
                                    <div>
                                        <span class="block text-panemu-muted">Stok</span>
                                        <span class="mt-0.5 block font-semibold">{{ rtrim(rtrim(number_format((float) $product->stock_quantity, 3, ',', '.'), '0'), ',') }} {{ $product->unit_code }}</span>
                                    </div>
                                </div>
                                <p class="mt-2 truncate text-xs text-panemu-muted">{{ $product->farmerProfile->city }}, {{ $product->farmerProfile->province }}</p>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="rounded-xl border border-white/15 bg-white/10 px-4 py-6 text-center">
                        <p class="text-sm font-semibold">Belum ada listing dengan minimum pembelian di atas satu unit.</p>
                        <p class="mt-1 text-xs text-slate-300">Produk dengan jumlah minimum tertentu akan tampil di sini setelah disetujui.</p>
                    </div>
                @endif
            </div>
        </section>

        <section class="grid gap-3 rounded-2xl border border-panemu-line bg-white p-5 sm:grid-cols-3 sm:p-6" aria-label="Informasi marketplace PANEMU">
            <div class="flex items-start gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-panemu-green-soft text-panemu-green" aria-hidden="true">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none">
                        <path d="M4 7h16M6 4h12v16H6z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                        <path d="M9 11h6m-6 4h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-panemu-ink">Harga per satuan</h2>
                    <p class="mt-1 text-xs leading-5 text-panemu-muted">Harga ditampilkan sesuai unit yang dipilih penjual.</p>
                </div>
            </div>
            <div class="flex items-start gap-3 border-panemu-line sm:border-l sm:pl-5">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-panemu-green-soft text-panemu-green" aria-hidden="true">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none">
                        <path d="M4 7h16v13H4zM8 7V4h8v3m-8 5h8m-8 4h5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-panemu-ink">Stok dan minimum pembelian</h2>
                    <p class="mt-1 text-xs leading-5 text-panemu-muted">Informasi ketersediaan mengikuti data penjual.</p>
                </div>
            </div>
            <div class="flex items-start gap-3 border-panemu-line sm:border-l sm:pl-5">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-panemu-green-soft text-panemu-green" aria-hidden="true">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none">
                        <path d="M12 3 4.5 6v5.5c0 4.5 3.2 7.7 7.5 9.5 4.3-1.8 7.5-5 7.5-9.5V6L12 3Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                        <path d="m8.5 12 2.2 2.2 4.8-4.8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm font-semibold text-panemu-ink">Produk ditinjau</h2>
                    <p class="mt-1 text-xs leading-5 text-panemu-muted">Produk harus disetujui sebelum tersedia di marketplace.</p>
                </div>
            </div>
        </section>
    </main>
@endsection
