@php
    $user = auth()->user();
    $approvedSellerTypes = $user->approvedSellerTypes();
    $canBuy = $user->hasBuyerAccess();
    $canSell = $approvedSellerTypes !== [];
    $hasSellerApplication = $user->farmerProfile()->exists() || $user->resellerProfile()->exists();
    $hasPendingSellerApplication = $user->farmerProfile()->where('review_status', 'pending')->exists()
        || $user->resellerProfile()->where('review_status', 'pending')->exists();
    $hasRejectedSellerApplication = $user->farmerProfile()->where('review_status', 'rejected')->exists()
        || $user->resellerProfile()->where('review_status', 'rejected')->exists();
    $sellerAccessMessage = $hasPendingSellerApplication
        ? 'Pengajuan Seller Anda sedang ditinjau Admin. Fitur penjualan akan terbuka setelah disetujui.'
        : ($hasRejectedSellerApplication
            ? 'Pengajuan Seller belum disetujui. Buka halaman pengajuan untuk membaca catatan Admin.'
            : 'Ajukan role Seller dan tunggu persetujuan Admin untuk menggunakan fitur ini.');
    $dashboardUrl = route('dashboard');
    $navigationOffer = isset($offer)
        ? $offer
        : (isset($conversation) ? $conversation->offers->sortByDesc('id')->first() : null);

    $breadcrumbGroup = 'Dashboard';
    $breadcrumbSubgroup = null;
    $breadcrumbSubgroupUrl = null;
    $breadcrumbPage = 'Ringkasan';

    if (request()->routeIs('seller.products.edit')) {
        $breadcrumbGroup = 'Aktivitas Penjualan';
        $breadcrumbSubgroup = 'Produk Saya';
        $breadcrumbSubgroupUrl = route('seller.products.index');
        $breadcrumbPage = 'Edit Produk';
    } elseif (request()->routeIs('seller.products.create')) {
        $breadcrumbGroup = 'Aktivitas Penjualan';
        $breadcrumbPage = 'Tambah Produk';
    } elseif (request()->routeIs('seller.products.*')) {
        $breadcrumbGroup = 'Aktivitas Penjualan';
        $breadcrumbPage = 'Produk Saya';
    } elseif (request()->routeIs('seller.store-profile.*')) {
        $breadcrumbGroup = 'Akun & Pengaturan';
        $breadcrumbPage = 'Profil Toko';
    } elseif (request()->routeIs('seller.application.create')) {
        $breadcrumbGroup = 'Aktivitas Penjualan';
        $breadcrumbPage = $canSell ? 'Profil & Status Usaha' : 'Pengajuan Penjualan';
    } elseif (request()->routeIs('dashboard')) {
        $breadcrumbGroup = 'Dashboard';
        $breadcrumbPage = 'Dashboard Pengguna';
    } elseif (request()->routeIs('conversations.*')) {
        $breadcrumbGroup = 'Komunikasi Dagang';
        $breadcrumbPage = match (true) {
            request()->routeIs('conversations.offers.history') => 'Riwayat Penawaran',
            request()->routeIs('conversations.offers.show') => 'Negosiasi Penawaran Harga',
            default => 'Chat',
        };
    } elseif (request()->routeIs('cart.*')) {
        $breadcrumbGroup = 'Aktivitas Pembelian';
        $breadcrumbPage = 'Keranjang';
    } elseif (request()->routeIs('checkouts.*')) {
        $breadcrumbGroup = 'Aktivitas Pembelian';
        $breadcrumbPage = match (true) {
            request()->routeIs('checkouts.payment') => 'Pembayaran',
            request()->routeIs('checkouts.status') => 'Status Pembayaran',
            request()->routeIs('checkouts.receipt') => 'Bukti Transaksi',
            request()->routeIs('checkouts.index') => 'Riwayat Transaksi',
            default => 'Checkout',
        };
    } elseif (request()->routeIs('seller.orders.*')) {
        $breadcrumbGroup = 'Aktivitas Penjualan';
        $breadcrumbPage = 'Pesanan Penjualan';
    } elseif (request()->routeIs('notifications.*')) {
        $breadcrumbGroup = 'Akun & Pengaturan';
        $breadcrumbPage = 'Notifikasi';
    } elseif (request()->routeIs('profile.contact.*')) {
        $breadcrumbGroup = 'Akun & Pengaturan';
        $breadcrumbPage = 'Verifikasi Kontak';
    } elseif (request()->routeIs('profile.show')) {
        $breadcrumbGroup = 'Akun & Pengaturan';
        $breadcrumbPage = 'Profil & Pengaturan Akun';
    } elseif (request()->routeIs('profile.*')) {
        $breadcrumbGroup = 'Akun & Pengaturan';
        $breadcrumbPage = 'Profil Saya';
    }

    $summaryIsActive = $canSell && request()->routeIs('seller.application.create');
    $sellerProductsIsActive = request()->routeIs('seller.products.index', 'seller.products.edit');
    $createProductIsActive = request()->routeIs('seller.products.create');
    $profileIsActive = request()->routeIs('profile.show', 'profile.contact.*');
    $storeProfileIsActive = request()->routeIs('seller.store-profile.*');
@endphp
<!DOCTYPE html>
<html lang="id" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="@yield('meta_description', 'Panel akun dan aktivitas marketplace PANEMU.')">

        <title>@yield('title', 'PANEMU — Panel Pengguna')</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Alata&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('styles')
    </head>
    <body class="min-h-screen bg-panemu-surface font-sans text-panemu-ink antialiased selection:bg-panemu-green-soft selection:text-panemu-green-ink">
        <div class="flex min-h-screen">
            <div id="panel-backdrop" class="fixed inset-0 z-40 hidden bg-slate-950/50 lg:hidden" aria-hidden="true"></div>

            <aside
                id="panel-sidebar"
                class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-panemu-line bg-white transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:w-64 lg:translate-x-0"
                aria-label="Navigasi dashboard"
            >
                <div class="flex items-center justify-between border-b border-panemu-line px-5 py-4 lg:hidden">
                    <span class="font-display text-lg text-panemu-ink">Navigasi</span>
                    <button
                        id="panel-close-btn"
                        type="button"
                        class="rounded-lg p-2 text-panemu-muted transition hover:bg-panemu-surface hover:text-panemu-ink"
                        aria-label="Tutup menu"
                    >
                        <x-ui.icon name="close" class="h-5 w-5" />
                    </button>
                </div>

                <nav class="min-h-0 flex-1 space-y-5 overflow-y-auto p-4 text-sm" aria-label="Menu pengguna">
                    <a
                        href="{{ route('home') }}"
                        data-panel-nav="home"
                        class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 font-semibold text-panemu-muted transition hover:bg-panemu-surface hover:text-panemu-green"
                    >
                        <x-ui.icon name="storefront" class="h-[19px] w-[19px] shrink-0" />
                        <span>Beranda</span>
                    </a>
                    <section aria-labelledby="panel-dashboard-group">
                        <h2 id="panel-dashboard-group" class="mb-2 px-3 text-[11px] font-bold uppercase tracking-[0.12em] text-panemu-muted">Dashboard</h2>
                        <a
                            href="{{ route('dashboard') }}"
                            data-panel-nav="assistant"
                            @class([
                                'flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition',
                                'bg-panemu-green-soft text-panemu-green' => request()->routeIs('dashboard'),
                                'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => ! request()->routeIs('dashboard'),
                            ])
                            @if (request()->routeIs('dashboard')) aria-current="page" @endif
                        >
                            <x-ui.icon name="dashboard" class="h-[19px] w-[19px] shrink-0" />
                            <span>Dashboard Pengguna</span>
                        </a>
                        @if ($canSell)
                            <a
                                href="{{ route('seller.application.create') }}"
                                data-panel-nav="summary"
                                @class([
                                    'flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition',
                                    'bg-panemu-green-soft text-panemu-green' => $summaryIsActive,
                                    'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => ! $summaryIsActive,
                                ])
                                @if ($summaryIsActive) aria-current="page" @endif
                            >
                                <x-ui.icon name="dashboard" class="h-[19px] w-[19px] shrink-0" />
                                <span>Profil &amp; status usaha</span>
                            </a>
                        @elseif ($hasSellerApplication)
                            <a
                                href="{{ route('seller.application.create') }}"
                                data-panel-nav="application"
                                @class([
                                    'flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition',
                                    'bg-panemu-green-soft text-panemu-green' => request()->routeIs('seller.application.create'),
                                    'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => ! request()->routeIs('seller.application.create'),
                                ])
                                @if (request()->routeIs('seller.application.create')) aria-current="page" @endif
                            >
                                <x-ui.icon name="fact_check" class="h-[19px] w-[19px] shrink-0" />
                                <span>Pengajuan Penjualan</span>
                            </a>
                        @else
                            <a
                                href="{{ route('seller.application.create') }}"
                                data-panel-nav="application"
                                @class([
                                    'flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition',
                                    'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green',
                                ])
                            >
                                <x-ui.icon name="storefront" class="h-[19px] w-[19px] shrink-0" />
                                <span>Pengajuan Penjualan</span>
                            </a>
                        @endif
                    </section>

                    <section class="border-t border-panemu-line pt-4" aria-labelledby="panel-sales-group">
                        <h2 id="panel-sales-group" class="mb-2 px-3 text-[11px] font-bold uppercase tracking-[0.12em] text-panemu-muted">Aktivitas Penjualan</h2>
                        @if ($canSell)
                            <a
                                href="{{ route('seller.products.index') }}"
                                data-panel-nav="products"
                                @class([
                                    'flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition',
                                    'bg-panemu-green-soft text-panemu-green' => $sellerProductsIsActive,
                                    'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => ! $sellerProductsIsActive,
                                ])
                                @if ($sellerProductsIsActive) aria-current="page" @endif
                            >
                                <x-ui.icon name="inventory_2" class="h-[19px] w-[19px] shrink-0" />
                                <span>Produk Saya</span>
                            </a>
                            <a
                                href="{{ route('seller.products.create') }}"
                                data-panel-nav="create-product"
                                @class([
                                    'flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition',
                                    'bg-panemu-green-soft text-panemu-green' => $createProductIsActive,
                                    'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => ! $createProductIsActive,
                                ])
                                @if ($createProductIsActive) aria-current="page" @endif
                            >
                                <x-ui.icon name="add" class="h-[19px] w-[19px] shrink-0" />
                                <span>Tambah Produk</span>
                            </a>
                            <a
                                href="{{ route('seller.management.index') }}"
                                data-panel-nav="sales-requests"
                                @class([
                                    'flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition',
                                    'bg-panemu-green-soft text-panemu-green' => request()->routeIs('seller.management.*'),
                                    'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => ! request()->routeIs('seller.management.*'),
                                ])
                                @if (request()->routeIs('seller.management.*')) aria-current="page" @endif
                            >
                                <x-ui.icon name="shopping_basket" class="h-[19px] w-[19px] shrink-0" />
                                <span>Permintaan Pembelian</span>
                            </a>
                            <a
                                href="{{ route('seller.orders.index') }}"
                                data-panel-nav="seller-orders"
                                @class([
                                    'mt-1 flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition',
                                    'bg-panemu-green-soft text-panemu-green' => request()->routeIs('seller.orders.*'),
                                    'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => ! request()->routeIs('seller.orders.*'),
                                ])
                                @if (request()->routeIs('seller.orders.*')) aria-current="page" @endif
                            >
                                <x-ui.icon name="shopping_basket" class="h-[19px] w-[19px] shrink-0" />
                                <span>Pesanan Penjualan</span>
                            </a>
                        @else
                            @foreach ([
                                ['products', 'Produk Saya', 'inventory_2'],
                                ['create-product', 'Tambah Produk', 'add'],
                                ['sales-requests', 'Permintaan Pembelian', 'shopping_basket'],
                            ] as [$navKey, $label, $icon])
                                <details data-panel-nav="{{ $navKey }}" class="group rounded-xl">
                                    <summary class="flex min-h-11 cursor-pointer list-none items-center gap-3 rounded-xl px-3 py-2.5 font-semibold text-panemu-muted transition hover:bg-panemu-surface hover:text-panemu-green">
                                        <x-ui.icon :name="$icon" class="h-[19px] w-[19px] shrink-0" />
                                        <span class="min-w-0 flex-1">{{ $label }}</span>
                                        <span class="shrink-0 rounded-full bg-panemu-surface px-2 py-0.5 text-[10px] font-semibold">Terkunci</span>
                                    </summary>
                                    <div class="mx-3 mb-2 rounded-lg bg-panemu-surface p-3 text-xs leading-5 text-panemu-muted">
                                        <p>{{ $sellerAccessMessage }}</p>
                                        <a href="{{ route('seller.application.create') }}" class="mt-2 inline-flex font-semibold text-panemu-green hover:underline">
                                            Lihat atau ajukan role Seller
                                        </a>
                                    </div>
                                </details>
                            @endforeach
                        @endif
                    </section>

                    @if ($canBuy || $canSell)
                        @if ($canBuy)
                            <section class="border-t border-panemu-line pt-4" aria-labelledby="panel-purchases-group">
                                <h2 id="panel-purchases-group" class="mb-2 px-3 text-[11px] font-bold uppercase tracking-[0.12em] text-panemu-muted">Aktivitas Pembelian</h2>
                                <a
                                    href="{{ route('checkouts.index') }}"
                                    data-panel-nav="checkouts"
                                    @class([
                                        'flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition',
                                        'bg-panemu-green-soft text-panemu-green' => request()->routeIs('checkouts.*'),
                                        'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => ! request()->routeIs('checkouts.*'),
                                    ])
                                    @if (request()->routeIs('checkouts.*')) aria-current="page" @endif
                                >
                                    <x-ui.icon name="shopping_basket" class="h-[19px] w-[19px] shrink-0" />
                                    <span>Checkout Saya</span>
                                </a>
                                <a
                                    href="{{ route('purchase-requests.index') }}"
                                    data-panel-nav="purchase-requests"
                                    class="mt-1 flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 font-semibold text-panemu-muted transition hover:bg-panemu-surface hover:text-panemu-green"
                                >
                                    <x-ui.icon name="shopping_basket" class="h-[19px] w-[19px] shrink-0" />
                                    <span>Permintaan Pembelian</span>
                                </a>
                            </section>
                        @endif
                        <section class="border-t border-panemu-line pt-4" aria-labelledby="panel-assistant-group">
                            <h2 id="panel-assistant-group" class="mb-2 px-3 text-[11px] font-bold uppercase tracking-[0.12em] text-panemu-muted">Komunikasi Dagang</h2>
                            <a
                                href="{{ route('conversations.index') }}"
                                data-panel-nav="chat"
                                @class([
                                    'flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition',
                                    'bg-panemu-green-soft text-panemu-green' => request()->routeIs('conversations.index', 'conversations.show'),
                                    'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => ! request()->routeIs('conversations.index', 'conversations.show'),
                                ])
                                @if (request()->routeIs('conversations.index', 'conversations.show')) aria-current="page" @endif
                            >
                                <x-ui.icon name="chat" class="h-[19px] w-[19px] shrink-0" />
                                <span>Pesan &amp; Negosiasi</span>
                            </a>
                            @if ($navigationOffer && isset($conversation))
                                <a
                                    href="{{ route('conversations.offers.show', [$conversation, $navigationOffer]) }}"
                                    @class([
                                        'ml-5 mt-1 flex min-h-10 items-center rounded-xl px-3 py-2 text-sm font-semibold transition',
                                        'bg-panemu-green-soft text-panemu-green' => request()->routeIs('conversations.offers.show'),
                                        'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => ! request()->routeIs('conversations.offers.show'),
                                    ])
                                    @if (request()->routeIs('conversations.offers.show')) aria-current="page" @endif
                                >Negosiasi Harga</a>
                                <a
                                    href="{{ route('conversations.offers.history', [$conversation, $navigationOffer]) }}"
                                    @class([
                                        'ml-5 flex min-h-10 items-center rounded-xl px-3 py-2 text-sm font-semibold transition',
                                        'bg-panemu-green-soft text-panemu-green' => request()->routeIs('conversations.offers.history'),
                                        'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => ! request()->routeIs('conversations.offers.history'),
                                    ])
                                    @if (request()->routeIs('conversations.offers.history')) aria-current="page" @endif
                                >Riwayat Penawaran</a>
                            @endif
                        </section>
                    @endif

                    <section class="border-t border-panemu-line pt-4" aria-labelledby="panel-account-group">
                        <h2 id="panel-account-group" class="mb-2 px-3 text-[11px] font-bold uppercase tracking-[0.12em] text-panemu-muted">Akun &amp; Pengaturan</h2>
                        <a
                            href="{{ route('profile.show') }}"
                            data-panel-nav="profile"
                            @class([
                                'flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition',
                                'bg-panemu-green-soft text-panemu-green' => $profileIsActive,
                                'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => ! $profileIsActive,
                            ])
                            @if ($profileIsActive) aria-current="page" @endif
                        >
                            <x-ui.icon name="person" class="h-[19px] w-[19px] shrink-0" />
                            <span>Profil &amp; Pengaturan Akun</span>
                        </a>
                        @if ($canSell)
                            <a
                                href="{{ route('seller.store-profile.edit') }}"
                                data-panel-nav="store-profile"
                                title="Kelola identitas dan informasi toko penjualan Anda."
                                aria-label="Profil Toko — Kelola identitas dan informasi toko penjualan Anda."
                                @class([
                                    'flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition',
                                    'bg-panemu-green-soft text-panemu-green' => $storeProfileIsActive,
                                    'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => ! $storeProfileIsActive,
                                ])
                                @if ($storeProfileIsActive) aria-current="page" @endif
                            >
                                <x-ui.icon name="storefront" class="h-[19px] w-[19px] shrink-0" />
                                <span>Profil Toko</span>
                            </a>
                        @else
                            <details data-panel-nav="store-profile" class="group rounded-xl">
                                <summary class="flex min-h-11 cursor-pointer list-none items-center gap-3 rounded-xl px-3 py-2.5 font-semibold text-panemu-muted transition hover:bg-panemu-surface hover:text-panemu-green">
                                    <x-ui.icon name="storefront" class="h-[19px] w-[19px] shrink-0" />
                                    <span class="min-w-0 flex-1">Profil Toko</span>
                                    <span class="shrink-0 rounded-full bg-panemu-surface px-2 py-0.5 text-[10px] font-semibold">Terkunci</span>
                                </summary>
                                <div class="mx-3 mb-2 rounded-lg bg-panemu-surface p-3 text-xs leading-5 text-panemu-muted">
                                    <p>{{ $sellerAccessMessage }}</p>
                                    <a href="{{ route('seller.application.create') }}" class="mt-2 inline-flex font-semibold text-panemu-green hover:underline">
                                        Lihat atau ajukan role Seller
                                    </a>
                                </div>
                            </details>
                        @endif
                        <a
                            href="{{ route('notifications.index') }}"
                            data-panel-nav="notifications"
                            @class([
                                'flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition',
                                'bg-panemu-green-soft text-panemu-green' => request()->routeIs('notifications.*'),
                                'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => ! request()->routeIs('notifications.*'),
                            ])
                            @if (request()->routeIs('notifications.*')) aria-current="page" @endif
                        >
                            <x-ui.icon name="notifications" class="h-[19px] w-[19px] shrink-0" />
                            <span>Notifikasi</span>
                        </a>
                    </section>
                </nav>

                <div class="space-y-3 border-t border-panemu-line bg-white p-4">
                    <p class="truncate px-1 text-xs text-panemu-muted" title="{{ $user->name }}">
                        Masuk sebagai <span class="font-semibold text-panemu-ink">{{ $user->name }}</span>
                    </p>
                    <form method="POST" action="{{ route('logout') }}" onsubmit="return confirm('Apakah Anda yakin ingin keluar dari akun PANEMU?')">
                        @csrf
                        <button type="submit" class="flex min-h-11 w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-semibold text-rose-700 transition hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500">
                            <x-ui.icon name="logout" class="h-[19px] w-[19px] shrink-0" />
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col">
                <x-navigation.marketplace-header :show-greeting="request()->routeIs('dashboard')" :panel-header="true" />

                <main class="mx-auto w-full max-w-7xl flex-1 space-y-6 p-4 sm:p-6">
                    <header class="flex min-w-0 items-start gap-3 border-b border-panemu-line pb-4">
                        <button
                            id="panel-open-btn"
                            type="button"
                            class="mt-1 shrink-0 rounded-xl border border-panemu-line p-2 text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green lg:hidden"
                            aria-label="Buka menu navigasi"
                            aria-controls="panel-sidebar"
                            aria-expanded="false"
                        >
                            <x-ui.icon name="menu" class="h-5 w-5" />
                        </button>
                        <div class="min-w-0 flex-1">
                            <nav class="mb-2 text-xs text-panemu-muted" aria-label="Breadcrumb">
                                <ol class="flex flex-wrap items-center gap-1.5">
                                    <li><a href="{{ $dashboardUrl }}" class="transition hover:text-panemu-green">Dashboard</a></li>
                                    <li aria-hidden="true">/</li>
                                    @if ($breadcrumbGroup !== 'Dashboard')
                                        <li>{{ $breadcrumbGroup }}</li>
                                        <li aria-hidden="true">/</li>
                                    @endif
                                    @if ($breadcrumbSubgroup && $breadcrumbSubgroupUrl)
                                        <li><a href="{{ $breadcrumbSubgroupUrl }}" class="transition hover:text-panemu-green">{{ $breadcrumbSubgroup }}</a></li>
                                        <li aria-hidden="true">/</li>
                                    @endif
                                    <li class="font-semibold text-panemu-ink" aria-current="page">{{ $breadcrumbPage }}</li>
                                </ol>
                            </nav>
                            <h1 class="font-display text-xl text-panemu-ink sm:text-2xl">@yield('page_heading', 'Panel PANEMU')</h1>
                            @hasSection('page_subheading')
                                <p class="mt-1 text-sm text-panemu-muted">@yield('page_subheading')</p>
                            @endif
                        </div>
                    </header>

                    @yield('content')
                </main>
            </div>
        </div>

        <script>
            const panelSidebar = document.getElementById('panel-sidebar');
            const panelBackdrop = document.getElementById('panel-backdrop');
            const panelOpenBtn = document.getElementById('panel-open-btn');
            const panelCloseBtn = document.getElementById('panel-close-btn');

            function setPanelDrawer(open) {
                if (!panelSidebar || !panelBackdrop || !panelOpenBtn) return;
                panelSidebar.classList.toggle('-translate-x-full', !open);
                panelBackdrop.classList.toggle('hidden', !open);
                panelOpenBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                document.body.classList.toggle('overflow-hidden', open);
            }

            if (panelOpenBtn) panelOpenBtn.addEventListener('click', () => setPanelDrawer(true));
            if (panelCloseBtn) panelCloseBtn.addEventListener('click', () => setPanelDrawer(false));
            if (panelBackdrop) panelBackdrop.addEventListener('click', () => setPanelDrawer(false));
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') setPanelDrawer(false);
            });
        </script>

        @stack('scripts')
    </body>
</html>
