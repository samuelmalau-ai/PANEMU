<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="@yield('meta_description', 'Jelajahi hasil pertanian dan informasi produk langsung dari penjual di PANEMU.')">

        <title>@yield('title', 'PANEMU — Marketplace Hasil Pertanian')</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Alata&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-panemu-surface font-sans text-panemu-ink antialiased">
        <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:text-panemu-green focus:shadow-lg">
            Lewati ke konten utama
        </a>

        <div class="hidden border-b border-panemu-line bg-white text-xs text-panemu-muted sm:block">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-2 lg:px-8">
                <span class="font-medium text-panemu-green">Marketplace hasil pertanian</span>
                <span>Harga ditampilkan dalam Rupiah (IDR)</span>
            </div>
        </div>

        <header class="sticky top-0 z-30 border-b border-panemu-line bg-white/95 backdrop-blur">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-3 px-4 py-3 sm:gap-4 sm:px-6 lg:px-8">
                <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5" aria-label="PANEMU, beranda">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-panemu-green text-white">
                        <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" aria-hidden="true">
                            <path d="M5 19c7.5 0 13-5.5 13-13C11 6 5 11.5 5 19Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                            <path d="M5 19c2.4-4.1 5.3-6.8 9.3-9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <span class="flex flex-col">
                        <span class="font-display text-xl leading-none tracking-tight text-panemu-green">PANEMU</span>
                        <span class="mt-1 hidden text-[10px] font-medium text-panemu-muted lg:block">Connecting Farmers to Better Markets.</span>
                    </span>
                </a>

                <form action="{{ route('home') }}" method="GET" role="search" class="order-3 flex w-full items-center overflow-hidden rounded-xl border-2 border-panemu-green bg-white focus-within:ring-2 focus-within:ring-panemu-green/20 sm:order-2 sm:ml-2 sm:w-auto sm:flex-1">
                    @if ($selectedCategorySlug)
                        <input type="hidden" name="category" value="{{ $selectedCategorySlug }}">
                    @endif
                    @if ($priceMin !== null)
                        <input type="hidden" name="price_min" value="{{ $priceMin }}">
                    @endif
                    @if ($priceMax !== null)
                        <input type="hidden" name="price_max" value="{{ $priceMax }}">
                    @endif
                    @if ($selectedProvince)
                        <input type="hidden" name="province" value="{{ $selectedProvince }}">
                    @endif
                    @if ($sort !== 'latest')
                        <input type="hidden" name="sort" value="{{ $sort }}">
                    @endif
                    <label for="marketplace-search" class="sr-only">Cari produk, kategori, atau nama petani</label>
                    <input
                        id="marketplace-search"
                        type="search"
                        name="q"
                        value="{{ $searchTerm }}"
                        placeholder="Cari produk, kategori, atau nama petani..."
                        class="min-w-0 flex-1 border-0 bg-transparent px-3 py-2.5 text-sm text-panemu-ink placeholder:text-slate-400 focus:ring-0"
                    >
                    <button type="submit" class="inline-flex items-center gap-2 bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                        <svg viewBox="0 0 24 24" class="h-4 w-4" fill="none" aria-hidden="true">
                            <circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="1.8"/>
                            <path d="m16 16 4.2 4.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                        <span class="hidden sm:inline">Cari</span>
                    </button>
                </form>

                <div class="order-2 ml-auto flex shrink-0 items-center gap-2 sm:order-3 sm:ml-0">
                    @auth
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-800" aria-label="Status akun: sudah masuk">
                            <span class="h-2 w-2 rounded-full bg-emerald-600" aria-hidden="true"></span>
                            Sudah masuk
                        </span>
                        <span class="hidden max-w-36 truncate text-sm font-medium text-panemu-muted md:inline">{{ auth()->user()->name }}</span>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="rounded-lg px-3 py-2 text-sm font-semibold text-panemu-green transition hover:bg-panemu-green-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green">
                                Keluar
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="rounded-lg border border-panemu-line px-3 py-2 text-sm font-semibold text-panemu-green transition hover:bg-panemu-green-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="rounded-lg bg-panemu-green px-3 py-2 text-sm font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                            Daftar
                        </a>
                    @endauth
                </div>
            </div>

            <nav class="border-t border-panemu-line" aria-label="Kategori produk">
                <div class="mx-auto flex max-w-7xl items-center gap-2 overflow-x-auto px-4 py-2.5 sm:px-6 lg:px-8">
                    <a
                        href="{{ route('home', array_filter(['q' => $searchTerm, 'price_min' => $priceMin, 'price_max' => $priceMax, 'province' => $selectedProvince, 'sort' => $sort !== 'latest' ? $sort : null], fn ($value) => $value !== null && $value !== '')) }}"
                        @class([
                            'shrink-0 rounded-full px-3.5 py-2 text-sm font-semibold transition',
                            'bg-panemu-green text-white' => !$selectedCategorySlug,
                            'text-panemu-muted hover:bg-panemu-surface' => (bool) $selectedCategorySlug,
                        ])
                        @if (!$selectedCategorySlug) aria-current="page" @endif
                    >
                        Semua komoditas
                    </a>
                    @foreach ($categories as $category)
                        <a
                            href="{{ route('home', array_filter(['q' => $searchTerm, 'category' => $category->slug, 'price_min' => $priceMin, 'price_max' => $priceMax, 'province' => $selectedProvince, 'sort' => $sort !== 'latest' ? $sort : null], fn ($value) => $value !== null && $value !== '')) }}"
                            @class([
                                'shrink-0 rounded-full px-3.5 py-2 text-sm font-semibold transition',
                                'bg-panemu-green text-white' => $selectedCategorySlug === $category->slug,
                                'text-panemu-muted hover:bg-panemu-surface' => $selectedCategorySlug !== $category->slug,
                            ])
                            @if ($selectedCategorySlug === $category->slug) aria-current="page" @endif
                        >
                            {{ $category->name }}
                        </a>
                    @endforeach
                </div>
            </nav>
        </header>

        @yield('content')

        <footer class="mt-16 border-t border-panemu-line bg-white">
            <div class="mx-auto grid max-w-7xl gap-8 px-4 py-9 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
                <div class="sm:col-span-2">
                    <a href="{{ route('home') }}" class="font-display text-xl text-panemu-green">PANEMU</a>
                    <p class="mt-2 max-w-md text-sm leading-6 text-panemu-muted">
                        Connecting Farmers to Better Markets.
                    </p>
                </div>
                <div>
                    <h2 class="text-sm font-semibold text-panemu-ink">Belanja &amp; komoditas</h2>
                    <ul class="mt-3 space-y-2 text-sm text-panemu-muted">
                        <li><a href="{{ route('home') }}#kategori" class="hover:text-panemu-green">Kategori produk</a></li>
                        <li><a href="{{ route('home') }}#produk" class="hover:text-panemu-green">Produk tersedia</a></li>
                    </ul>
                </div>
                <div>
                    <h2 class="text-sm font-semibold text-panemu-ink">Akun</h2>
                    <ul class="mt-3 space-y-2 text-sm text-panemu-muted">
                        @guest
                            <li><a href="{{ route('login') }}" class="hover:text-panemu-green">Masuk</a></li>
                        @else
                            <li>{{ auth()->user()->name }}</li>
                        @endguest
                    </ul>
                </div>
                <p class="border-t border-panemu-line pt-5 text-xs text-panemu-muted sm:col-span-2 lg:col-span-4">
                    &copy; {{ date('Y') }} PANEMU.
                </p>
            </div>
        </footer>
    </body>
</html>
