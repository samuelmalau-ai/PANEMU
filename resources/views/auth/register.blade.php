<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="Buat akun PANEMU untuk terhubung dengan pasar hasil pertanian.">

        <title>Daftar — PANEMU</title>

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
                            Bergabung dengan<br>
                            <span class="text-emerald-300">pasar yang lebih luas.</span>
                        </h1>
                        <p class="mt-5 max-w-lg text-base leading-7 text-emerald-50/80">
                            Buat akun untuk menemukan peluang pasar atau menawarkan hasil pertanian melalui PANEMU.
                        </p>
                    </div>
                </div>
            </section>

            <section class="flex min-h-screen items-center justify-center px-5 py-10 sm:px-8 lg:px-12 xl:px-16">
                <div class="w-full max-w-lg">
                    <a href="{{ route('home') }}" class="mb-8 flex w-fit items-center gap-3 lg:hidden">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-700 text-base font-bold text-white" aria-hidden="true">P</span>
                        <span>
                            <span class="block text-xl font-bold leading-none tracking-tight text-slate-950">PANEMU</span>
                            <span class="mt-1 block text-xs text-slate-500">Connecting Farmers to Better Markets.</span>
                        </span>
                    </a>

                    <div>
                        <p class="text-sm font-bold uppercase tracking-[0.16em] text-emerald-700">Bergabung di marketplace</p>
                        <h2 class="mt-3 text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">Buat akun PANEMU</h2>
                        <p class="mt-3 text-sm leading-6 text-slate-600">Isi informasi akun dan pilih peran yang sesuai. Anda dapat memilih lebih dari satu.</p>
                    </div>

                    @if ($errors->any())
                        <div class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                            <p class="font-semibold">Pendaftaran belum berhasil.</p>
                            <ul class="mt-1 list-disc space-y-1 pl-5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @php
                        $accountRoles = [
                            'farmer' => ['Petani', 'Menawarkan dan mengelola hasil pertanian.'],
                            'buyer' => ['Pembeli', 'Mencari dan membeli produk pertanian.'],
                            'reseller' => ['Reseller', 'Membeli produk untuk dijual kembali.'],
                        ];
                        $selectedRoles = (array) old('roles', []);
                    @endphp

                    <form method="POST" action="{{ route('register.store') }}" class="mt-7 space-y-5">
                        @csrf

                        <div>
                            <label for="name" class="mb-2 block text-sm font-semibold text-slate-800">Nama lengkap</label>
                            <input
                                id="name"
                                name="name"
                                type="text"
                                value="{{ old('name') }}"
                                autocomplete="name"
                                required
                                autofocus
                                class="block w-full rounded-xl border px-4 py-3 text-sm text-slate-950 outline-none transition placeholder:text-slate-400 focus:ring-3 {{ $errors->has('name') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-100' }}"
                                placeholder="Nama Anda"
                            >
                            @error('name')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="email" class="mb-2 block text-sm font-semibold text-slate-800">Email</label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                autocomplete="email"
                                required
                                class="block w-full rounded-xl border px-4 py-3 text-sm text-slate-950 outline-none transition placeholder:text-slate-400 focus:ring-3 {{ $errors->has('email') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-100' }}"
                                placeholder="nama@email.com"
                            >
                            @error('email')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <fieldset>
                            <legend class="text-sm font-semibold text-slate-800">Peran akun</legend>
                            <p class="mt-1 text-xs text-slate-500">Pilih satu atau beberapa sesuai aktivitas Anda.</p>
                            <div class="mt-3 grid gap-2 sm:grid-cols-3">
                                @foreach ($accountRoles as $slug => [$label, $description])
                                    <label class="flex cursor-pointer gap-2 rounded-xl border border-slate-200 bg-white p-3 transition hover:border-emerald-600 has-[:checked]:border-emerald-600 has-[:checked]:bg-emerald-50">
                                        <input
                                            type="checkbox"
                                            name="roles[]"
                                            value="{{ $slug }}"
                                            @checked(in_array($slug, $selectedRoles, true))
                                            class="mt-0.5 rounded border-slate-300 text-emerald-700 focus:ring-emerald-600"
                                        >
                                        <span>
                                            <span class="block text-sm font-semibold text-slate-800">{{ $label }}</span>
                                            <span class="mt-1 block text-xs leading-4 text-slate-500">{{ $description }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            @error('roles')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                            @error('roles.*')
                                <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <div>
                                <label for="password" class="mb-2 block text-sm font-semibold text-slate-800">Password</label>
                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    autocomplete="new-password"
                                    required
                                    class="block w-full rounded-xl border px-4 py-3 text-sm text-slate-950 outline-none transition placeholder:text-slate-400 focus:ring-3 {{ $errors->has('password') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-slate-300 focus:border-emerald-600 focus:ring-emerald-100' }}"
                                    placeholder="Buat password"
                                >
                                @error('password')
                                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="password_confirmation" class="mb-2 block text-sm font-semibold text-slate-800">Konfirmasi password</label>
                                <input
                                    id="password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    autocomplete="new-password"
                                    required
                                    class="block w-full rounded-xl border border-slate-300 px-4 py-3 text-sm text-slate-950 outline-none transition placeholder:text-slate-400 focus:border-emerald-600 focus:ring-3 focus:ring-emerald-100"
                                    placeholder="Ulangi password"
                                >
                            </div>
                        </div>

                        <button type="submit" class="flex w-full items-center justify-center rounded-xl bg-emerald-700 px-5 py-3.5 text-sm font-semibold text-white shadow-lg shadow-emerald-900/10 transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2">
                            Daftar
                        </button>
                    </form>

                    <p class="mt-7 text-center text-sm text-slate-600">
                        Sudah memiliki akun?
                        <a href="{{ route('login') }}" class="font-semibold text-emerald-700 transition hover:text-emerald-900 hover:underline">
                            Masuk
                        </a>
                    </p>
                </div>
            </section>
        </main>
    </body>
</html>
