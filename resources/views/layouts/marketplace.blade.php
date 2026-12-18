<!DOCTYPE html>
<html lang="id" class="h-full">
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
    <body class="flex min-h-screen flex-col bg-panemu-surface font-sans text-panemu-ink antialiased selection:bg-panemu-green-soft selection:text-panemu-green-ink">
        <a href="#konten-utama" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:text-panemu-green focus:shadow-lg">
            Lewati ke konten utama
        </a>

        <x-navigation.marketplace-header
            :categories="$categories ?? collect()"
            :search-term="$searchTerm ?? ''"
            :selected-category-slug="$selectedCategorySlug ?? null"
            :price-min="$priceMin ?? null"
            :price-max="$priceMax ?? null"
            :selected-province="$selectedProvince ?? null"
            :sort="$sort ?? 'latest'"
        />

        <div class="flex-1">
            @yield('content')
        </div>

        <x-navigation.marketplace-footer />
    </body>
</html>
