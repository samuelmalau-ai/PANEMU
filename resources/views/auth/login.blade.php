<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Masuk ke PANEMU untuk menghubungkan hasil panen dengan pasar yang lebih baik.">

        <title>Masuk — PANEMU</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-stone-50 text-slate-900 antialiased">
        <main class="grid min-h-screen lg:grid-cols-[1.08fr_0.92fr]">
            <section class="relative hidden overflow-hidden bg-emerald-950 lg:block" aria-label="PANEMU marketplace">
                <img
                    src="https://images.unsplash.com/photo-1488459716781-31db52582fe9?auto=format&fit=crop&w=1400&q=85"
                    alt="Hasil pertanian segar di pasar"
                    class="absolute inset-0 h-full w-full object-cover opacity-55"
                >
                <div class="absolute inset-0 bg-gradient-to-t from-emerald-950 via-emerald-950/45 to-emerald-950/10"></div>

                <div class="relative flex h-full flex-col justify-between p-12 xl:p-16">
                    <a href="{{ route('home') }}" class="flex w-fit items-center gap-3 text-white">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white text-lg font-bold text-emerald-800" aria-hidden="true">P</span>
                        <span>
                            <span class="block text-xl font-bold leading-none tracking-tight">PANEMU</span>
                            <span class="mt-1 block text-xs text-emerald-100/80">Connecting Farmers to Better Markets.</span>
                        </span>
                    </a>

                    <div class="max-w-xl">
                        <p class="mb-5 text-sm font-bold uppercase tracking-[0.18em] text-emerald-300">Marketplace hasil pertanian</p>
                        <h1 class="text-4xl font-semibold leading-tight tracking-tight text-white xl:text-5xl">
                            Panen lebih baik.<br>
                            <span class="text-emerald-300">Pasar lebih luas.</span>
                        </h1>
                        <p class="mt-5 max-w-lg text-base leading-7 text-emerald-50/80">
                            Temukan pemasok, hasil panen, dan peluang pasar dalam satu marketplace yang dibuat untuk petani dan pembeli.
                        </p>
                    </div>
                </div>
            </section>

            <section class="flex min-h-screen items-center justify-center px-5 py-10 sm:px-8 lg:px-12 xl:px-16">
                <div class="w-full max-w-md">
                    <a href="{{ route('home') }}" class="mb-10 flex w-fit items-center gap-3 lg:hidden">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-700 text-base font-bold text-white" aria-hidden="true">P</span>
                        <span>
                            <span class="block text-xl font-bold leading-none tracking-tight text-slate-950">PANEMU</span>
                            <span class="mt-1 block text-xs text-slate-500">Connecting Farmers to Better Markets.</span>
                        </span>
                    </a>

                    <div>
                        <p class="text-sm font-bold uppercase tracking-[0.16em] text-emerald-700">Marketplace PANEMU</p>
                        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">Selamat datang kembali</h2>
                        <p class="mt-3 text-sm leading-6 text-slate-600">Masuk untuk mengelola aktivitas dan menemukan peluang pasar terbaik.</p>
                    </div>

                    @if ($errors->any())
                        <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                            <p class="font-semibold">Masuk belum berhasil.</p>
                            <ul class="mt-1 list-disc space-y-1 pl-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
                        @csrf

                        <div>
                            <label for="email" class="mb-2 block text-sm font-semibold text-slate-800">Email</label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                autocomplete="email"
                                required
                                autofocus
                                class="block w-full rounded-xl border px-4 py-3.5 text-sm text-slate-950 outline-none transition placeholder:text-slate-400 focus:ring-3 {{ $errors->has('email') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-100' }}"
                                placeholder="nama@email.com"
                            >
                            @error('email')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="mb-2 block text-sm font-semibold text-slate-800">Password</label>
                            <div class="relative">
                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    autocomplete="current-password"
                                    required
                                    class="block w-full rounded-xl border px-4 py-3.5 pr-12 text-sm text-slate-950 outline-none transition placeholder:text-slate-400 focus:ring-3 {{ $errors->has('password') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-100' }}"
                                    placeholder="Masukkan password"
                                >
                                <button
                                    id="toggle-password"
                                    type="button"
                                    class="absolute inset-y-0 right-0 flex w-12 items-center justify-center text-slate-500 transition hover:text-emerald-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-emerald-600"
                                    aria-label="Tampilkan password"
                                    aria-controls="password"
                                    aria-pressed="false"
                                >
                                    <svg id="eye-icon" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2.062 12.348a1 1 0 0 1 0-.696C3.5 8.15 7.1 5 12 5c4.9 0 8.5 3.15 9.938 6.652a1 1 0 0 1 0 .696C20.5 15.85 16.9 19 12 19c-4.9 0-8.5-3.15-9.938-6.652Z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                </button>
                            </div>
                            @error('password')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="flex w-full items-center justify-center rounded-xl bg-emerald-700 px-5 py-3.5 text-sm font-semibold text-white shadow-lg shadow-emerald-900/10 transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2">
                            Masuk
                        </button>
                    </form>

                    <p class="mt-7 text-center text-sm text-slate-600">
                        Belum memiliki akun?
                        <a href="{{ route('register') }}" class="font-semibold text-emerald-700 transition hover:text-emerald-900 hover:underline">
                            Daftar sekarang
                        </a>
                    </p>
                </div>
            </section>
        </main>

        <script>
            const passwordInput = document.getElementById('password');
            const togglePassword = document.getElementById('toggle-password');

            togglePassword.addEventListener('click', () => {
                const isHidden = passwordInput.type === 'password';

                passwordInput.type = isHidden ? 'text' : 'password';
                togglePassword.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                togglePassword.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
            });
        </script>
    </body>
</html>