@extends('layouts.auth')

@section('title', 'Masuk — PANEMU')
@section('meta_description', 'Masuk ke PANEMU untuk menghubungkan hasil panen dengan pasar yang lebih baik.')

@section('content')
    <div class="grid w-full max-w-4xl overflow-hidden rounded-2xl border border-panemu-line bg-white shadow-sm lg:grid-cols-12">
        <section class="flex flex-col justify-center p-6 sm:p-10 lg:col-span-7" aria-labelledby="login-heading">
            <div class="mb-6">
                <div class="mb-3 inline-flex items-center gap-1.5 rounded-full bg-panemu-green-soft px-3 py-1 text-xs font-semibold text-panemu-green-ink">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified_user</span>
                    <span>Masuk ke Marketplace PANEMU</span>
                </div>
                <h1 id="login-heading" class="font-display text-2xl leading-tight text-panemu-ink sm:text-3xl">
                    Selamat Datang Kembali
                </h1>
                <p class="mt-2 text-sm leading-6 text-panemu-muted">
                    Masuk ke akun PANEMU untuk mengelola aktivitas dan menemukan peluang pasar hasil pertanian.
                </p>
            </div>

            @if ($errors->any())
                <x-ui.alert
                    type="error"
                    title="Masuk belum berhasil."
                    :messages="$errors->all()"
                    class="mb-5"
                />
            @endif

            @if (session('status'))
                <x-ui.alert type="success" class="mb-5">
                    Password berhasil diperbarui. Silakan masuk dengan password baru.
                </x-ui.alert>
            @endif

            <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="mb-1.5 block text-xs font-semibold text-panemu-ink sm:text-sm">Email</label>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined pointer-events-none absolute left-3.5 text-[20px] text-panemu-muted" aria-hidden="true">mail</span>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            autocomplete="email"
                            required
                            autofocus
                            placeholder="nama@email.com"
                            class="w-full rounded-xl border bg-white py-2.5 pl-11 pr-4 text-sm text-panemu-ink shadow-sm transition placeholder:text-slate-400 focus:outline-none focus:ring-2 {{ $errors->has('email') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-panemu-outline focus:border-panemu-green focus:ring-panemu-green/20' }}"
                        >
                    </div>
                    @error('email')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-3">
                        <label for="password" class="block text-xs font-semibold text-panemu-ink sm:text-sm">Password</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-semibold text-panemu-green transition hover:underline sm:text-sm">
                            Lupa password?
                        </a>
                    </div>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined pointer-events-none absolute left-3.5 text-[20px] text-panemu-muted" aria-hidden="true">lock</span>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                            placeholder="Masukkan password"
                            class="w-full rounded-xl border bg-white py-2.5 pl-11 pr-11 text-sm text-panemu-ink shadow-sm transition placeholder:text-slate-400 focus:outline-none focus:ring-2 {{ $errors->has('password') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-panemu-outline focus:border-panemu-green focus:ring-panemu-green/20' }}"
                        >
                        <button
                            id="toggle-password"
                            type="button"
                            class="absolute right-2.5 flex h-8 w-8 items-center justify-center rounded-lg text-panemu-muted transition hover:text-panemu-green focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green"
                            aria-label="Tampilkan password"
                            aria-controls="password"
                            aria-pressed="false"
                        >
                            <span id="toggle-password-icon" class="material-symbols-outlined text-[20px]" aria-hidden="true">visibility</span>
                        </button>
                    </div>
                    @error('password')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between pt-0.5">
                    <label class="flex cursor-pointer select-none items-center gap-2 text-xs text-panemu-muted sm:text-sm">
                        <input
                            type="checkbox"
                            name="remember"
                            value="1"
                            @checked(old('remember'))
                            class="h-4 w-4 rounded border-panemu-outline text-panemu-green focus:ring-panemu-green"
                        >
                        <span>Ingat saya</span>
                    </label>
                </div>

                <button type="submit" class="mt-2 flex w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                    <span>Masuk</span>
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                </button>
            </form>

            <div class="my-5 flex items-center gap-3 text-xs text-panemu-muted">
                <span class="h-px flex-1 bg-panemu-line"></span>
                <span>atau</span>
                <span class="h-px flex-1 bg-panemu-line"></span>
            </div>
            <a href="{{ route('auth.google.redirect') }}" class="flex w-full items-center justify-center gap-2 rounded-xl border border-panemu-outline bg-white px-5 py-3 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:bg-panemu-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green">
                <svg class="h-5 w-5" viewBox="0 0 48 48" aria-hidden="true">
                    <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z"/>
                    <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.73 7.18l7.66 5.94c4.47-4.12 7.11-10.2 7.11-17.59Z"/>
                    <path fill="#FBBC05" d="M10.53 28.59A14.4 14.4 0 0 1 9.75 24c0-1.59.27-3.13.75-4.59l-7.98-6.19A23.9 23.9 0 0 0 0 24c0 3.87.93 7.53 2.56 10.78l7.97-6.19Z"/>
                    <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.9-5.86l-7.66-5.94c-2.13 1.43-4.85 2.28-8.24 2.28-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z"/>
                </svg>
                Masuk dengan Google
            </a>

            <div class="mt-6 border-t border-panemu-line pt-4 text-center">
                <p class="text-sm text-panemu-muted">
                    Belum memiliki akun?
                    <a href="{{ route('register') }}" class="font-semibold text-panemu-green transition hover:underline">
                        Daftar sekarang
                    </a>
                </p>
            </div>
        </section>

        <aside class="relative hidden flex-col justify-between overflow-hidden bg-slate-950 p-8 text-white lg:col-span-5 lg:flex" aria-label="Informasi PANEMU">
            <svg viewBox="0 0 600 720" class="pointer-events-none absolute inset-0 h-full w-full" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                <defs>
                    <linearGradient id="auth-login-bg" x1="0" x2="1" y1="0" y2="1">
                        <stop offset="0" stop-color="#0f172a"/>
                        <stop offset="1" stop-color="#005A2B"/>
                    </linearGradient>
                </defs>
                <rect width="600" height="720" fill="url(#auth-login-bg)"/>
                <circle cx="520" cy="110" r="190" fill="#00773B" opacity=".28"/>
                <circle cx="90" cy="650" r="220" fill="#047857" opacity=".18"/>
            </svg>

            <div class="relative z-10">
                <p class="flex items-center gap-1.5 text-xs font-semibold text-emerald-300">
                    <span class="material-symbols-outlined text-[17px]" aria-hidden="true">eco</span>
                    Connecting Farmers to Better Markets.
                </p>
                <h2 class="mt-2 font-display text-xl leading-tight text-white">
                    Ekosistem Tani yang Transparan untuk Semua
                </h2>
                <p class="mt-2 text-sm leading-6 text-slate-300">
                    Temukan pemasok, produk pertanian, dan informasi stok langsung dari petani, pembeli, serta reseller.
                </p>
            </div>

            <div class="relative z-10 my-auto space-y-3 py-6">
                <div class="flex items-start gap-3 rounded-xl border border-white/15 bg-white/10 p-3.5 backdrop-blur-sm">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/20 text-emerald-300" aria-hidden="true">
                        <span class="material-symbols-outlined text-[19px]">storefront</span>
                    </span>
                    <div>
                        <h3 class="text-sm font-semibold text-white">Akses Pasar Langsung</h3>
                        <p class="mt-0.5 text-xs leading-5 text-slate-300">Menghubungkan petani langsung dengan pembeli dan reseller.</p>
                    </div>
                </div>
                <div class="flex items-start gap-3 rounded-xl border border-white/15 bg-white/10 p-3.5 backdrop-blur-sm">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/20 text-emerald-300" aria-hidden="true">
                        <span class="material-symbols-outlined text-[19px]">inventory_2</span>
                    </span>
                    <div>
                        <h3 class="text-sm font-semibold text-white">Harga &amp; Satuan Jelas</h3>
                        <p class="mt-0.5 text-xs leading-5 text-slate-300">Menampilkan harga per unit, stok tersedia, dan minimum pembelian.</p>
                    </div>
                </div>
            </div>

            <div class="relative z-10 flex items-center justify-between border-t border-white/15 pt-4 text-xs text-slate-300">
                <span>Autentikasi Sesi Laravel</span>
                <span class="flex items-center gap-1 font-semibold text-white">
                    <span class="material-symbols-outlined text-[16px] text-emerald-300" aria-hidden="true">lock</span>
                    Terlindungi
                </span>
            </div>
        </aside>
    </div>
@endsection

@push('scripts')
    <script>
        const passwordInput = document.getElementById('password');
        const togglePassword = document.getElementById('toggle-password');
        const toggleIcon = document.getElementById('toggle-password-icon');

        if (passwordInput && togglePassword && toggleIcon) {
            togglePassword.addEventListener('click', () => {
                const isHidden = passwordInput.type === 'password';
                passwordInput.type = isHidden ? 'text' : 'password';
                toggleIcon.textContent = isHidden ? 'visibility_off' : 'visibility';
                togglePassword.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                togglePassword.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
            });
        }
    </script>
@endpush
