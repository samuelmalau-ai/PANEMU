<!DOCTYPE html>
<html lang="id" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Pratinjau desain checkout dan pembayaran PANEMU. Bukan transaksi nyata.">
        <title>@yield('title', 'Preview Checkout — PANEMU')</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Alata&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-panemu-surface font-sans text-panemu-ink antialiased">
        <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:text-panemu-green focus:shadow-lg">
            Lewati ke konten utama
        </a>

        <header class="sticky top-0 z-30 border-b border-panemu-line bg-white shadow-sm">
            <div class="mx-auto flex max-w-7xl flex-col gap-3 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <x-ui.brand-logo :href="route('design-preview.checkout')" :show-tagline="false" size="md" />

                <nav aria-label="Tahapan preview pembelian" class="flex items-center gap-1 overflow-x-auto text-xs font-semibold sm:gap-2">
                    <a href="{{ route('design-preview.checkout') }}" @class([
                        'whitespace-nowrap rounded-full px-3 py-1.5',
                        'bg-panemu-green text-white' => request()->routeIs('design-preview.checkout'),
                        'bg-panemu-surface-alt text-panemu-muted' => ! request()->routeIs('design-preview.checkout'),
                    ])>1. Pengiriman</a>
                    <span class="material-symbols-outlined shrink-0 text-sm text-panemu-muted" aria-hidden="true">chevron_right</span>
                    <a href="{{ route('design-preview.payment') }}" @class([
                        'whitespace-nowrap rounded-full px-3 py-1.5',
                        'bg-panemu-green text-white' => request()->routeIs('design-preview.payment', 'design-preview.payment.instruction'),
                        'bg-panemu-surface-alt text-panemu-muted' => ! request()->routeIs('design-preview.payment', 'design-preview.payment.instruction'),
                    ])>2. Pembayaran</a>
                    <span class="material-symbols-outlined shrink-0 text-sm text-panemu-muted" aria-hidden="true">chevron_right</span>
                    <span class="whitespace-nowrap rounded-full bg-panemu-surface-alt px-3 py-1.5 text-panemu-muted">3. Selesai</span>
                </nav>
            </div>
        </header>

        <div class="mx-auto w-full max-w-7xl px-4 pt-4 sm:px-6">
            <p class="flex items-start gap-2 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-950" role="status">
                <span class="material-symbols-outlined mt-0.5 text-lg" aria-hidden="true">science</span>
                <span>PREVIEW DEMO — produk, identitas, alamat, nominal, QR/VA, dan status di halaman ini hanya contoh. Tidak terhubung ke keranjang, pesanan, atau payment gateway.</span>
            </p>
        </div>

        <div class="flex-1">
            @yield('content')
        </div>

        <footer class="mt-8 border-t border-panemu-line bg-panemu-secondary py-5 text-xs text-slate-200">
            <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <p>© 2026 PANEMU Agrikultur Indonesia.</p>
                <p>Preview UI saja • Tidak ada transaksi atau pembayaran nyata</p>
            </div>
        </footer>
    </body>
</html>
