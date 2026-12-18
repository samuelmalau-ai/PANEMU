<!DOCTYPE html>
<html lang="id" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="@yield('meta_description', 'Masuk atau daftar akun PANEMU untuk menghubungkan hasil panen dengan pasar yang lebih baik.')">

        <title>@yield('title', 'PANEMU — Autentikasi Akun')</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Alata&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=block" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen flex-col bg-panemu-surface font-sans text-panemu-ink antialiased selection:bg-panemu-green-soft selection:text-panemu-green-ink">
        <header class="border-b border-panemu-line bg-white px-4 py-3.5 sm:px-6">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4">
                <x-ui.brand-logo />
                <div class="flex items-center gap-2 text-sm">
                    @yield('header_action')
                </div>
            </div>
        </header>

        <main class="flex flex-1 items-center justify-center p-4 sm:p-6 md:p-8">
            @yield('content')
        </main>

        <footer class="px-4 py-5 text-center text-xs text-panemu-muted sm:text-sm">
            <p>&copy; {{ date('Y') }} PANEMU. Connecting Farmers to Better Markets.</p>
        </footer>

        @stack('scripts')
    </body>
</html>
