<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="PANEMU menghubungkan petani dengan pasar yang lebih baik melalui marketplace hasil pertanian.">

        <title>PANEMU — Connecting Farmers to Better Markets.</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-stone-50 text-slate-900 antialiased">
        <header class="border-b border-slate-200/80 bg-stone-50/95">
            <nav class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-5 py-5 sm:px-8 lg:px-10" aria-label="Navigasi utama">
                <a href="#beranda" class="flex items-center gap-2 text-xl font-bold tracking-tight text-slate-950">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-700 text-sm font-bold text-white" aria-hidden="true">P</span>
                    PANEMU<span class="text-emerald-700">.</span>
                </a>

                <div class="order-3 flex w-full items-center justify-center gap-x-5 gap-y-2 text-sm font-medium text-slate-600 sm:order-2 sm:w-auto sm:gap-x-7">
                    <a class="transition hover:text-emerald-700" href="#beranda">Beranda</a>
                    <a class="transition hover:text-emerald-700" href="#kategori">Marketplace</a>
                    <a class="transition hover:text-emerald-700" href="#tentang">Tentang Kami</a>
                </div>

                <div class="order-2 flex items-center gap-3 sm:order-3">
                    <a href="#gabung" class="hidden text-sm font-semibold text-slate-700 transition hover:text-emerald-700 sm:inline">Login</a>
                    <a href="#gabung" class="rounded-full bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm shadow-emerald-900/10 transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2">Daftar</a>
                </div>
            </nav>
        </header>

        <main>
            <section id="beranda" class="relative overflow-hidden" aria-labelledby="hero-heading">
                <div class="mx-auto grid max-w-7xl items-center gap-14 px-5 pb-20 pt-16 sm:px-8 lg:grid-cols-[1.05fr_0.95fr] lg:px-10 lg:pb-28 lg:pt-24">
                    <div class="max-w-2xl">
                        <p class="mb-6 inline-flex items-center gap-2 rounded-full bg-emerald-100 px-4 py-2 text-xs font-bold uppercase tracking-[0.18em] text-emerald-800">
                            <span class="h-2 w-2 rounded-full bg-emerald-600" aria-hidden="true"></span>
                            Marketplace hasil pertanian
                        </p>
                        <h1 id="hero-heading" class="max-w-xl text-5xl font-semibold leading-[1.05] tracking-tight text-slate-950 sm:text-6xl lg:text-7xl">
                            Panen lebih baik, <span class="text-emerald-700">pasar lebih luas.</span>
                        </h1>
                        <p class="mt-7 max-w-lg text-lg leading-8 text-slate-600">
                            PANEMU mempertemukan petani, pembeli, dan reseller dalam satu ruang yang transparan untuk menemukan hasil pertanian berkualitas.
                        </p>
                        <div class="mt-9 flex flex-col gap-3 sm:flex-row">
                            <a href="#gabung" class="inline-flex items-center justify-center gap-2 rounded-full bg-emerald-700 px-6 py-3.5 text-sm font-semibold text-white shadow-lg shadow-emerald-900/15 transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2">
                                Mulai Sekarang
                                <span aria-hidden="true">→</span>
                            </a>
                            <a href="#kategori" class="inline-flex items-center justify-center rounded-full border border-slate-300 bg-white px-6 py-3.5 text-sm font-semibold text-slate-700 transition hover:border-emerald-600 hover:text-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2">
                                Jelajahi Marketplace
                            </a>
                        </div>
                        <div class="mt-12 flex items-center gap-8 border-t border-slate-200 pt-6">
                            <div>
                                <p class="text-2xl font-semibold text-slate-950">1.2k+</p>
                                <p class="mt-1 text-sm text-slate-500">Petani terhubung</p>
                            </div>
                            <div>
                                <p class="text-2xl font-semibold text-slate-950">25+</p>
                                <p class="mt-1 text-sm text-slate-500">Kategori produk</p>
                            </div>
                            <div>
                                <p class="text-2xl font-semibold text-slate-950">18</p>
                                <p class="mt-1 text-sm text-slate-500">Kota terjangkau</p>
                            </div>
                        </div>
                    </div>

                    <div class="relative mx-auto w-full max-w-xl lg:ml-auto" aria-label="Ilustrasi hasil pertanian segar">
                        <div class="absolute -right-4 -top-8 h-40 w-40 rounded-full bg-lime-200/70 blur-3xl" aria-hidden="true"></div>
                        <div class="relative overflow-hidden rounded-[2rem] bg-emerald-950 p-3 shadow-2xl shadow-emerald-950/15">
                            <img src="https://images.unsplash.com/photo-1488459716781-31db52582fe9?auto=format&fit=crop&w=1200&q=85" alt="Hasil pertanian segar di pasar" class="h-[25rem] w-full rounded-[1.5rem] object-cover sm:h-[31rem]">
                            <div class="absolute bottom-8 left-8 right-8 rounded-2xl border border-white/30 bg-white/90 p-4 shadow-xl backdrop-blur-md">
                                <div class="flex items-center justify-between gap-4">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Pilihan hari ini</p>
                                        <p class="mt-1 text-lg font-semibold text-slate-950">Sayuran segar lokal</p>
                                    </div>
                                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-800">Tersedia</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section id="tentang" class="bg-white py-20 sm:py-24" aria-labelledby="benefits-heading">
                <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">
                    <div class="max-w-2xl">
                        <p class="text-sm font-bold uppercase tracking-[0.18em] text-emerald-700">Mengapa PANEMU?</p>
                        <h2 id="benefits-heading" class="mt-4 text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">Satu langkah lebih dekat dengan pasar yang tepat.</h2>
                    </div>
                    <div class="mt-12 grid gap-5 md:grid-cols-3">
                        <article class="rounded-3xl border border-slate-200 bg-stone-50 p-7">
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-emerald-100 text-2xl" aria-hidden="true">↗</span>
                            <h3 class="mt-6 text-xl font-semibold text-slate-950">Jangkauan lebih luas</h3>
                            <p class="mt-3 leading-7 text-slate-600">Perkenalkan hasil panen ke lebih banyak calon pembeli tanpa batasan jarak.</p>
                        </article>
                        <article class="rounded-3xl border border-slate-200 bg-stone-50 p-7">
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-amber-100 text-2xl" aria-hidden="true">◎</span>
                            <h3 class="mt-6 text-xl font-semibold text-slate-950">Harga lebih transparan</h3>
                            <p class="mt-3 leading-7 text-slate-600">Bandingkan harga dan temukan penawaran yang sesuai kebutuhan dengan mudah.</p>
                        </article>
                        <article class="rounded-3xl border border-slate-200 bg-stone-50 p-7">
                            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-sky-100 text-2xl" aria-hidden="true">⌁</span>
                            <h3 class="mt-6 text-xl font-semibold text-slate-950">Koneksi lebih bermakna</h3>
                            <p class="mt-3 leading-7 text-slate-600">Bangun hubungan langsung antara petani dan pembeli untuk tumbuh bersama.</p>
                        </article>
                    </div>
                </div>
            </section>

            <section class="bg-stone-100 py-20 sm:py-24" aria-labelledby="steps-heading">
                <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">
                    <div class="flex flex-col justify-between gap-5 md:flex-row md:items-end">
                        <div class="max-w-2xl">
                            <p class="text-sm font-bold uppercase tracking-[0.18em] text-emerald-700">Cara kerja</p>
                            <h2 id="steps-heading" class="mt-4 text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">Dibuat sederhana untuk semua.</h2>
                        </div>
                        <p class="max-w-sm text-slate-600">Dari kebun hingga ke tangan pembeli, PANEMU membantu setiap langkah terasa lebih mudah.</p>
                    </div>
                    <div class="mt-12 grid gap-10 md:grid-cols-2 md:gap-16">
                        <div class="rounded-3xl bg-emerald-900 p-8 text-white sm:p-10">
                            <p class="text-sm font-semibold uppercase tracking-[0.18em] text-emerald-300">Untuk petani</p>
                            <ol class="mt-8 space-y-7">
                                <li class="flex gap-4"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-700 text-sm font-bold">01</span><div><h3 class="font-semibold">Daftarkan hasil panen</h3><p class="mt-1 text-sm leading-6 text-emerald-100/75">Tampilkan produk, harga, stok, dan lokasi Anda.</p></div></li>
                                <li class="flex gap-4"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-700 text-sm font-bold">02</span><div><h3 class="font-semibold">Temukan pembeli</h3><p class="mt-1 text-sm leading-6 text-emerald-100/75">Terhubung dengan pembeli yang membutuhkan produk Anda.</p></div></li>
                                <li class="flex gap-4"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-700 text-sm font-bold">03</span><div><h3 class="font-semibold">Kembangkan usaha</h3><p class="mt-1 text-sm leading-6 text-emerald-100/75">Perluas pasar dan bangun reputasi secara berkelanjutan.</p></div></li>
                            </ol>
                        </div>
                        <div class="rounded-3xl border border-slate-200 bg-white p-8 sm:p-10">
                            <p class="text-sm font-semibold uppercase tracking-[0.18em] text-emerald-700">Untuk pembeli</p>
                            <ol class="mt-8 space-y-7">
                                <li class="flex gap-4"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-sm font-bold text-emerald-800">01</span><div><h3 class="font-semibold text-slate-950">Cari produk pilihan</h3><p class="mt-1 text-sm leading-6 text-slate-600">Temukan hasil pertanian berdasarkan kebutuhan Anda.</p></div></li>
                                <li class="flex gap-4"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-sm font-bold text-emerald-800">02</span><div><h3 class="font-semibold text-slate-950">Bandingkan penawaran</h3><p class="mt-1 text-sm leading-6 text-slate-600">Lihat harga, kualitas, stok, dan lokasi dalam satu tempat.</p></div></li>
                                <li class="flex gap-4"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-sm font-bold text-emerald-800">03</span><div><h3 class="font-semibold text-slate-950">Belanja dengan yakin</h3><p class="mt-1 text-sm leading-6 text-slate-600">Hubungi pemasok dan dapatkan produk yang tepat.</p></div></li>
                            </ol>
                        </div>
                    </div>
                </div>
            </section>

            <section id="kategori" class="bg-white py-20 sm:py-24" aria-labelledby="categories-heading">
                <div class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">
                    <div class="flex items-end justify-between gap-5">
                        <div>
                            <p class="text-sm font-bold uppercase tracking-[0.18em] text-emerald-700">Jelajahi produk</p>
                            <h2 id="categories-heading" class="mt-4 text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">Dari tanah terbaik.</h2>
                        </div>
                        <a href="#gabung" class="hidden text-sm font-semibold text-emerald-700 hover:text-emerald-900 sm:inline">Lihat semua <span aria-hidden="true">→</span></a>
                    </div>
                    <div class="mt-10 grid grid-cols-2 gap-4 md:grid-cols-4">
                        <a href="#gabung" class="group relative overflow-hidden rounded-3xl bg-emerald-900 p-6 text-white sm:p-7">
                            <img src="https://images.unsplash.com/photo-1566385101042-1a0aa0c1268c?auto=format&fit=crop&w=700&q=80" alt="" class="absolute inset-0 h-full w-full object-cover opacity-35 transition duration-500 group-hover:scale-105" aria-hidden="true">
                            <div class="relative flex min-h-36 flex-col justify-end"><p class="text-lg font-semibold">Sayuran</p><p class="mt-1 text-sm text-white/75">Segar setiap hari</p></div>
                        </a>
                        <a href="#gabung" class="group relative overflow-hidden rounded-3xl bg-emerald-900 p-6 text-white sm:p-7">
                            <img src="https://images.unsplash.com/photo-1619566636858-adf3ef46400b?auto=format&fit=crop&w=700&q=80" alt="" class="absolute inset-0 h-full w-full object-cover opacity-35 transition duration-500 group-hover:scale-105" aria-hidden="true">
                            <div class="relative flex min-h-36 flex-col justify-end"><p class="text-lg font-semibold">Buah-buahan</p><p class="mt-1 text-sm text-white/75">Pilihan berkualitas</p></div>
                        </a>
                        <a href="#gabung" class="group relative overflow-hidden rounded-3xl bg-emerald-900 p-6 text-white sm:p-7">
                            <img src="https://images.unsplash.com/photo-1536610275458-7f6a4d7b0b3e?auto=format&fit=crop&w=700&q=80" alt="" class="absolute inset-0 h-full w-full object-cover opacity-35 transition duration-500 group-hover:scale-105" aria-hidden="true">
                            <div class="relative flex min-h-36 flex-col justify-end"><p class="text-lg font-semibold">Biji-bijian</p><p class="mt-1 text-sm text-white/75">Untuk kebutuhan usaha</p></div>
                        </a>
                        <a href="#gabung" class="group relative overflow-hidden rounded-3xl bg-emerald-900 p-6 text-white sm:p-7">
                            <img src="https://images.unsplash.com/photo-1596040033229-a9821ebd058d?auto=format&fit=crop&w=700&q=80" alt="" class="absolute inset-0 h-full w-full object-cover opacity-35 transition duration-500 group-hover:scale-105" aria-hidden="true">
                            <div class="relative flex min-h-36 flex-col justify-end"><p class="text-lg font-semibold">Rempah</p><p class="mt-1 text-sm text-white/75">Aroma nusantara</p></div>
                        </a>
                    </div>
                </div>
            </section>

            <section id="gabung" class="px-5 pb-20 sm:px-8 sm:pb-24 lg:px-10">
                <div class="mx-auto max-w-7xl overflow-hidden rounded-[2rem] bg-emerald-900 px-7 py-14 text-center text-white sm:px-12 sm:py-20">
                    <p class="text-sm font-bold uppercase tracking-[0.18em] text-emerald-300">Tumbuh bersama PANEMU</p>
                    <h2 class="mx-auto mt-4 max-w-2xl text-3xl font-semibold tracking-tight sm:text-5xl">Saatnya hasil panen Anda menemukan jalannya.</h2>
                    <p class="mx-auto mt-5 max-w-xl leading-7 text-emerald-100/80">Bergabunglah dengan komunitas yang membangun masa depan pertanian Indonesia.</p>
                    <a href="#beranda" class="mt-8 inline-flex rounded-full bg-white px-6 py-3.5 text-sm font-semibold text-emerald-900 transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-emerald-900">Mulai perjalanan Anda <span class="ml-2" aria-hidden="true">→</span></a>
                </div>
            </section>
        </main>

        <footer class="border-t border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-5 px-5 py-8 text-sm text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-8 lg:px-10">
                <a href="#beranda" class="text-lg font-bold tracking-tight text-slate-950">PANEMU<span class="text-emerald-700">.</span></a>
                <p>Connecting Farmers to Better Markets.</p>
                <p>&copy; {{ date('Y') }} PANEMU. Semua hak dilindungi.</p>
            </div>
        </footer>
    </body>
</html>
