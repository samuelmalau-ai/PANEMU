<!DOCTYPE html>
<html lang="id" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="@yield('meta_description', 'Panel administrasi PANEMU.')">

        <title>@yield('title', 'PANEMU — Administrasi')</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Alata&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-panemu-surface font-sans text-panemu-ink antialiased">
        <div class="flex min-h-screen">
            <div id="admin-panel-backdrop" class="fixed inset-0 z-40 hidden bg-slate-950/50 lg:hidden" aria-hidden="true"></div>

            <aside
                id="admin-panel-sidebar"
                class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-panemu-line bg-white transition-transform duration-200 lg:sticky lg:top-0 lg:h-screen lg:w-64 lg:translate-x-0"
                aria-label="Navigasi administrasi"
            >
                <div class="flex items-center justify-between border-b border-panemu-line px-5 py-4">
                    <x-ui.brand-logo :show-tagline="false" size="sm" />
                    <button
                        id="admin-panel-close-btn"
                        type="button"
                        class="rounded-lg p-2 text-panemu-muted transition hover:bg-panemu-surface hover:text-panemu-ink lg:hidden"
                        aria-label="Tutup menu administrasi"
                    >
                        <x-ui.icon name="close" class="h-5 w-5" />
                    </button>
                </div>

                <nav class="min-h-0 flex-1 space-y-5 overflow-y-auto p-4 text-sm" aria-label="Menu administrasi">
                    <section aria-labelledby="admin-navigation-group">
                        <h2 id="admin-navigation-group" class="mb-2 px-3 text-[11px] font-bold uppercase tracking-[0.12em] text-panemu-muted">Administrasi</h2>
                        <a
                            href="{{ route('admin.dashboard') }}"
                            data-admin-module="overview"
                            @class([
                                'flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition',
                                'bg-panemu-green-soft text-panemu-green' => request()->routeIs('admin.dashboard'),
                                'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => ! request()->routeIs('admin.dashboard'),
                            ])
                            @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif
                        >
                            <x-ui.icon name="dashboard" class="h-[19px] w-[19px] shrink-0" />
                            <span>Ringkasan</span>
                        </a>
                        <a
                            href="{{ route('admin.seller-applications.index') }}"
                            data-admin-module="seller-applications"
                            @class([
                                'flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition',
                                'bg-panemu-green-soft text-panemu-green' => request()->routeIs('admin.seller-applications.*'),
                                'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => ! request()->routeIs('admin.seller-applications.*'),
                            ])
                            @if (request()->routeIs('admin.seller-applications.*')) aria-current="page" @endif
                        >
                            <x-ui.icon name="fact_check" class="h-[19px] w-[19px] shrink-0" />
                            <span>Pengajuan Penjual</span>
                        </a>
                        <a
                            href="{{ route('admin.products.index') }}"
                            data-admin-module="products"
                            @class([
                                'flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 font-semibold transition',
                                'bg-panemu-green-soft text-panemu-green' => request()->routeIs('admin.products.*'),
                                'text-panemu-muted hover:bg-panemu-surface hover:text-panemu-green' => ! request()->routeIs('admin.products.*'),
                            ])
                            @if (request()->routeIs('admin.products.*')) aria-current="page" @endif
                        >
                            <x-ui.icon name="inventory_2" class="h-[19px] w-[19px] shrink-0" />
                            <span>Manajemen Produk</span>
                        </a>
                    </section>
                </nav>

                <div class="space-y-3 border-t border-panemu-line bg-white p-4">
                    <p class="truncate px-1 text-xs text-panemu-muted" title="{{ auth()->user()->name }}">
                        Administrator <span class="font-semibold text-panemu-ink">{{ auth()->user()->name }}</span>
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
                <header class="flex items-center justify-between gap-4 border-b border-panemu-line bg-white px-4 py-3.5 sm:px-6">
                    <button
                        id="admin-panel-open-btn"
                        type="button"
                        class="rounded-xl border border-panemu-line p-2 text-panemu-ink transition hover:border-panemu-green lg:hidden"
                        aria-label="Buka menu administrasi"
                        aria-controls="admin-panel-sidebar"
                        aria-expanded="false"
                    >
                        <x-ui.icon name="menu" class="h-5 w-5" />
                    </button>
                    <div class="hidden min-w-0 flex-1 items-center justify-between gap-4 sm:flex">
                        <x-ui.brand-logo :show-tagline="false" size="sm" />
                        <span class="truncate text-sm font-semibold text-panemu-muted">Panel Administrasi</span>
                    </div>
                    <span class="ml-auto max-w-36 truncate text-sm font-semibold text-panemu-ink sm:hidden">{{ auth()->user()->name }}</span>
                </header>

                <main class="mx-auto w-full max-w-7xl flex-1 space-y-6 p-4 sm:p-6">
                    <header class="border-b border-panemu-line pb-4">
                        <nav class="mb-2 text-xs text-panemu-muted" aria-label="Breadcrumb">
                            <ol class="flex items-center gap-1.5">
                                <li>Administrasi</li>
                                <li aria-hidden="true">/</li>
                                <li class="font-semibold text-panemu-ink" aria-current="page">@yield('breadcrumb_label', 'Pengajuan Penjual')</li>
                            </ol>
                        </nav>
                        <h1 class="font-display text-xl text-panemu-ink sm:text-2xl">@yield('page_heading', 'Panel Administrasi')</h1>
                        @hasSection('page_subheading')
                            <p class="mt-1 text-sm text-panemu-muted">@yield('page_subheading')</p>
                        @endif
                    </header>

                    @yield('content')
                </main>
            </div>
        </div>

        <script>
            const adminPanelSidebar = document.getElementById('admin-panel-sidebar');
            const adminPanelBackdrop = document.getElementById('admin-panel-backdrop');
            const adminPanelOpenBtn = document.getElementById('admin-panel-open-btn');
            const adminPanelCloseBtn = document.getElementById('admin-panel-close-btn');

            function setAdminPanelDrawer(open) {
                if (!adminPanelSidebar || !adminPanelBackdrop || !adminPanelOpenBtn) return;
                adminPanelSidebar.classList.toggle('-translate-x-full', !open);
                adminPanelBackdrop.classList.toggle('hidden', !open);
                adminPanelOpenBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                document.body.classList.toggle('overflow-hidden', open);
            }

            if (adminPanelOpenBtn) adminPanelOpenBtn.addEventListener('click', () => setAdminPanelDrawer(true));
            if (adminPanelCloseBtn) adminPanelCloseBtn.addEventListener('click', () => setAdminPanelDrawer(false));
            if (adminPanelBackdrop) adminPanelBackdrop.addEventListener('click', () => setAdminPanelDrawer(false));
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') setAdminPanelDrawer(false);
            });
        </script>

        @stack('scripts')
    </body>
</html>
