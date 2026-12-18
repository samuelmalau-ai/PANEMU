@props([
    'categories' => collect(),
    'searchTerm' => '',
    'selectedCategorySlug' => null,
    'priceMin' => null,
    'priceMax' => null,
    'selectedProvince' => null,
    'sort' => 'latest',
    'showGreeting' => false,
    'panelHeader' => false,
])

@php
    $baseFilterQuery = fn (?string $categorySlug = null) => array_filter([
        'q' => $searchTerm,
        'category' => $categorySlug,
        'price_min' => $priceMin,
        'price_max' => $priceMax,
        'province' => $selectedProvince,
        'sort' => $sort !== 'latest' ? $sort : null,
    ], fn ($value) => $value !== null && $value !== '');

    $roleLabels = [
        'buyer' => 'Pembeli',
        'farmer' => 'Petani',
        'reseller' => 'Reseller',
    ];
    $displayRoles = collect();
    $cartItemCount = 0;
    $unreadNotificationCount = 0;
    $canUseCart = false;
    $isAdmin = false;
    $toolsUrl = route('login');
    $toolsTitle = 'Masuk untuk mengakses Tools';

    if (auth()->check()) {
        $user = auth()->user();
        $displayRoles = $user->roles()
            ->whereIn('slug', ['buyer', 'farmer', 'reseller'])
            ->orderBy('name')
            ->get();
        $isAdmin = $user->roles()->where('slug', 'admin')->exists();
        $canUseCart = $user->hasBuyerAccess();
        $unreadNotificationCount = $user->unreadNotifications()->count();

        if ($canUseCart) {
            $cartItemCount = $user->cart()->withCount('items')->first()?->items_count ?? 0;
        }

        if ($isAdmin) {
            $toolsUrl = route('admin.dashboard');
            $toolsTitle = 'Buka dashboard admin';
        } elseif ($canUseCart) {
            $toolsUrl = route('dashboard');
            $toolsTitle = 'Buka dashboard pengguna';
        } else {
            $toolsUrl = route('dashboard');
            $toolsTitle = 'Buka dashboard pengguna';
        }
    }
@endphp

<div class="border-b border-panemu-line bg-white text-[11px] text-panemu-subtle sm:text-xs">
    <div class="mx-auto flex min-h-8 max-w-7xl flex-wrap items-center justify-between gap-x-4 gap-y-1 px-4 py-1.5 sm:px-6 lg:px-8">
        <div class="flex items-center gap-3">
            @unless ($panelHeader)
                <span class="hidden items-center gap-1.5 font-medium text-panemu-green sm:inline-flex">
                    <x-ui.icon name="eco" class="h-[15px] w-[15px]" />
                    Marketplace hasil pertanian langsung
                </span>
            @endunless
            @if ($displayRoles->isNotEmpty())
                @unless ($panelHeader)
                    <span class="hidden text-panemu-outline sm:inline" aria-hidden="true">&bull;</span>
                @endunless
                <span class="min-w-0 truncate text-panemu-muted" aria-label="Peran akun">
                    Peran akun:
                    <strong class="font-semibold text-panemu-green">{{ $displayRoles->map(fn ($role) => $roleLabels[$role->slug] ?? $role->name)->implode(' · ') }}</strong>
                </span>
            @endif
        </div>
        @unless ($panelHeader)
            <div class="hidden items-center gap-4 sm:flex">
                <a href="{{ route('home') }}#informasi-marketplace" class="transition hover:text-panemu-green">Informasi Marketplace</a>
                <span class="font-semibold text-panemu-ink">ID / IDR</span>
            </div>
        @endunless
    </div>
</div>

<header class="sticky top-0 z-40 border-b border-panemu-line bg-white/95 shadow-sm backdrop-blur" data-panel-header>
    <div class="mx-auto grid max-w-7xl grid-cols-[auto_minmax(0,1fr)] items-center gap-x-3 gap-y-3 px-4 py-3 sm:px-6 lg:grid-cols-[auto_minmax(12rem,1fr)_auto] lg:gap-4 lg:px-8">
        <x-ui.brand-logo :show-tagline="false" />

        <form action="{{ route('home') }}" method="GET" role="search" class="col-span-2 row-start-2 flex w-full min-w-0 items-center overflow-hidden rounded-xl border-2 border-panemu-green bg-white transition focus-within:ring-2 focus-within:ring-panemu-green/20 lg:col-span-1 lg:col-start-2 lg:row-start-1">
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
            <x-ui.icon name="search" class="hidden h-5 w-5 pl-3.5 text-panemu-muted sm:inline-block" />
            <label for="marketplace-search" class="sr-only">Cari produk, kategori, atau nama petani</label>
            <input
                id="marketplace-search"
                type="search"
                name="q"
                value="{{ $searchTerm }}"
                placeholder="Cari produk, kategori, atau nama petani..."
                class="min-w-0 flex-1 border-0 bg-transparent px-3 py-2 text-sm text-panemu-ink placeholder:text-slate-400 focus:outline-none focus:ring-0"
            >
            <button type="submit" class="inline-flex shrink-0 items-center gap-1.5 bg-panemu-green px-4 py-2 text-sm font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2 sm:px-5">
                <x-ui.icon name="search" class="h-[18px] w-[18px] sm:hidden" />
                <span class="hidden sm:inline">Cari</span>
            </button>
        </form>

        <div class="col-start-2 row-start-1 ml-auto flex min-w-0 items-center justify-end gap-0.5 lg:col-start-3 lg:ml-0 lg:gap-1.5">
            @auth
                <span class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-xl border border-emerald-200 bg-panemu-green-soft px-2 text-xs font-semibold text-panemu-green-ink sm:px-2.5" aria-label="Status akun: sudah masuk">
                    <span class="h-2 w-2 rounded-full bg-panemu-green" aria-hidden="true"></span>
                    <span class="sr-only sm:not-sr-only">Sudah masuk</span>
                </span>
                <span class="max-w-14 truncate text-[11px] font-semibold text-panemu-ink sm:max-w-24 sm:text-sm" title="{{ auth()->user()->name }}">{{ $showGreeting ? 'Halo, ' : '' }}{{ auth()->user()->name }}</span>
            @endauth
            @guest
                @unless ($panelHeader)
                    <div data-guest-auth-actions class="flex shrink-0 items-center gap-1 font-semibold sm:gap-2">
                        <a
                            href="{{ route('login') }}"
                            data-guest-auth-login
                            class="inline-flex min-h-8 items-center justify-center rounded-lg bg-panemu-green px-2 py-1 text-[10px] text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2 sm:min-h-9 sm:px-3 sm:text-xs"
                        >Masuk</a>
                        <a
                            href="{{ route('register') }}"
                            data-guest-auth-register
                            class="inline-flex min-h-8 items-center justify-center rounded-lg border border-panemu-green px-2 py-1 text-[10px] text-panemu-green transition hover:bg-panemu-green-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2 sm:min-h-9 sm:px-3 sm:text-xs"
                        >Daftar</a>
                    </div>
                @endunless
            @endguest

            <a
                href="{{ auth()->check() ? ($canUseCart ? route('dashboard') : ($isAdmin ? route('admin.dashboard') : route('profile.show').'#account-roles-heading')) : route('login') }}"
                aria-label="{{ $canUseCart ? 'Asisten AI' : (auth()->check() ? ($isAdmin ? 'Dashboard admin' : 'Tambahkan role Pembeli untuk memakai Asisten AI') : 'Masuk untuk menggunakan Asisten AI') }}"
                title="{{ $canUseCart ? 'Asisten AI' : (auth()->check() ? ($isAdmin ? 'Dashboard admin' : 'Tambahkan role Pembeli untuk memakai Asisten AI') : 'Masuk untuk menggunakan Asisten AI') }}"
                data-marketplace-shortcut="ai"
                class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-panemu-line text-panemu-green transition hover:border-panemu-green hover:bg-panemu-green-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green"
            >
                <x-ui.icon name="auto_awesome" class="h-[18px] w-[18px]" />
            </a>
            <a
                href="{{ auth()->check() ? route('notifications.index') : route('login') }}"
                class="relative inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-panemu-line text-panemu-ink transition hover:border-panemu-green hover:bg-panemu-green-soft hover:text-panemu-green focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green"
                aria-label="{{ $unreadNotificationCount > 0 ? 'Notifikasi, '.$unreadNotificationCount.' belum dibaca' : 'Notifikasi' }}"
                title="Notifikasi"
                data-marketplace-shortcut="notifications"
            >
                <x-ui.icon name="notifications" class="h-[18px] w-[18px]" />
                @if ($unreadNotificationCount > 0)
                    <span class="absolute -right-1 -top-1 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-rose-600 px-1 text-[10px] font-bold text-white" aria-hidden="true">
                        {{ $unreadNotificationCount > 9 ? '9+' : $unreadNotificationCount }}
                    </span>
                @endif
            </a>
            <a
                href="{{ auth()->check() ? ($canUseCart ? route('cart.index') : ($isAdmin ? route('admin.dashboard') : route('profile.show').'#account-roles-heading')) : route('login') }}"
                class="relative inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-panemu-line text-panemu-ink transition hover:border-panemu-green hover:bg-panemu-green-soft hover:text-panemu-green focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green"
                aria-label="{{ $canUseCart ? ($cartItemCount > 0 ? 'Keranjang, '.$cartItemCount.' jenis produk' : 'Keranjang belanja') : (auth()->check() ? 'Tambahkan role Pembeli untuk menggunakan keranjang' : 'Keranjang belanja - masuk untuk menggunakan') }}"
                title="Keranjang belanja"
                data-marketplace-shortcut="cart"
            >
                <x-ui.icon name="shopping_cart" class="h-[18px] w-[18px]" />
                @if ($cartItemCount > 0)
                    <span class="absolute -right-1 -top-1 inline-flex min-h-5 min-w-5 items-center justify-center rounded-full bg-panemu-green px-1 text-[10px] font-bold text-white" aria-hidden="true">
                        {{ $cartItemCount > 9 ? '9+' : $cartItemCount }}
                    </span>
                @endif
            </a>

            <a
                href="{{ $toolsUrl }}"
                aria-label="Tools: {{ $toolsTitle }}"
                title="{{ $toolsTitle }}"
                data-marketplace-shortcut="tools"
                class="inline-flex h-9 shrink-0 items-center justify-center gap-1 rounded-xl border border-panemu-green bg-white px-2 text-panemu-green transition hover:bg-panemu-green-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green sm:px-3"
            >
                <svg data-tools-icon="true" class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true" focusable="false">
                    <rect x="3.5" y="3.5" width="7" height="7" rx="1.5"></rect>
                    <rect x="13.5" y="3.5" width="7" height="7" rx="1.5"></rect>
                    <rect x="3.5" y="13.5" width="7" height="7" rx="1.5"></rect>
                    <rect x="13.5" y="13.5" width="7" height="7" rx="1.5"></rect>
                </svg>
                <span class="sr-only sm:not-sr-only sm:text-sm sm:font-semibold">Tools</span>
            </a>
        </div>
    </div>

    @if ($categories->isNotEmpty())
        <nav class="border-t border-panemu-line bg-white" aria-label="Kategori produk">
            <div class="mx-auto grid max-w-7xl grid-cols-2 gap-2 px-4 py-2 sm:flex sm:flex-wrap sm:px-6 lg:px-8">
                <a
                    href="{{ route('home', $baseFilterQuery()) }}"
                    @class([
                        'inline-flex min-w-0 items-center gap-1.5 rounded-full px-2.5 py-1.5 text-center text-xs font-semibold transition sm:px-3.5 sm:text-sm',
                        'bg-panemu-green text-white' => !$selectedCategorySlug,
                        'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => (bool) $selectedCategorySlug,
                    ])
                    @if (!$selectedCategorySlug) aria-current="page" @endif
                >
                    <x-ui.icon name="grid_view" class="h-4 w-4" />
                    <span>Semua komoditas</span>
                </a>
                @foreach ($categories as $category)
                    <a
                        href="{{ route('home', $baseFilterQuery($category->slug)) }}"
                        @class([
                            'min-w-0 rounded-full px-2.5 py-1.5 text-center text-xs font-semibold transition sm:px-3.5 sm:text-sm',
                            'bg-panemu-green text-white' => $selectedCategorySlug === $category->slug,
                            'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => $selectedCategorySlug !== $category->slug,
                        ])
                        @if ($selectedCategorySlug === $category->slug) aria-current="page" @endif
                    >
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>
        </nav>
    @endif
</header>
