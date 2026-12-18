@extends('layouts.auth')

@section('title', 'Daftar — PANEMU')
@section('meta_description', 'Buat akun PANEMU untuk terhubung dengan pasar hasil pertanian.')

@section('header_action')
    <span class="hidden text-panemu-muted sm:inline">Sudah memiliki akun?</span>
    <a href="{{ route('login') }}" class="font-semibold text-panemu-green transition hover:underline">
        Masuk
    </a>
@endsection

@section('content')
    <div class="grid w-full max-w-5xl overflow-hidden rounded-2xl border border-panemu-line bg-white shadow-sm lg:grid-cols-12">
        <section class="flex flex-col justify-center p-6 sm:p-10 lg:col-span-7" aria-labelledby="register-heading">
            <div class="mb-6">
                <div class="mb-3 inline-flex items-center gap-1.5 rounded-full bg-panemu-green-soft px-3 py-1 text-xs font-semibold text-panemu-green-ink">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">how_to_reg</span>
                    <span>Registrasi Ekosistem PANEMU</span>
                </div>
                <h1 id="register-heading" class="font-display text-2xl leading-tight text-panemu-ink sm:text-3xl">
                    Buat Akun PANEMU Anda
                </h1>
                <p class="mt-2 text-sm leading-6 text-panemu-muted">
                    Buat akun pembeli terlebih dahulu. Setelah masuk, Anda dapat mengajukan profil penjual untuk ditinjau admin.
                </p>
            </div>

            @if ($errors->any())
                <x-ui.alert
                    type="error"
                    title="Pendaftaran belum berhasil."
                    :messages="$errors->all()"
                    class="mb-5"
                />
            @endif

            <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="mb-1.5 block text-xs font-semibold text-panemu-ink sm:text-sm">Nama lengkap</label>
                    <div class="relative flex items-center">
                        <span class="material-symbols-outlined pointer-events-none absolute left-3.5 text-[20px] text-panemu-muted" aria-hidden="true">person</span>
                        <input
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name') }}"
                            autocomplete="name"
                            required
                            autofocus
                            placeholder="Nama Anda"
                            class="w-full rounded-xl border bg-white py-2.5 pl-11 pr-4 text-sm text-panemu-ink shadow-sm transition placeholder:text-slate-400 focus:outline-none focus:ring-2 {{ $errors->has('name') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-panemu-outline focus:border-panemu-green focus:ring-panemu-green/20' }}"
                        >
                    </div>
                    @error('name')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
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
                                placeholder="nama@email.com"
                                class="w-full rounded-xl border bg-white py-2.5 pl-11 pr-4 text-sm text-panemu-ink shadow-sm transition placeholder:text-slate-400 focus:outline-none focus:ring-2 {{ $errors->has('email') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-panemu-outline focus:border-panemu-green focus:ring-panemu-green/20' }}"
                            >
                        </div>
                        @error('email')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="phone" class="mb-1.5 block text-xs font-semibold text-panemu-ink sm:text-sm">No. WhatsApp <span class="font-normal text-panemu-muted">(opsional)</span></label>
                        <div class="relative flex items-center">
                            <span class="material-symbols-outlined pointer-events-none absolute left-3.5 text-[20px] text-panemu-muted" aria-hidden="true">call</span>
                            <input
                                id="phone"
                                name="phone"
                                type="tel"
                                value="{{ old('phone') }}"
                                autocomplete="tel"
                                inputmode="tel"
                                placeholder="+62 812 3456 7890"
                                class="w-full rounded-xl border bg-white py-2.5 pl-11 pr-4 text-sm text-panemu-ink shadow-sm transition placeholder:text-slate-400 focus:outline-none focus:ring-2 {{ $errors->has('phone') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-panemu-outline focus:border-panemu-green focus:ring-panemu-green/20' }}"
                            >
                        </div>
                        @error('phone')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="mb-1.5 block text-xs font-semibold text-panemu-ink sm:text-sm">Password</label>
                        <div class="relative flex items-center">
                            <span class="material-symbols-outlined pointer-events-none absolute left-3.5 text-[20px] text-panemu-muted" aria-hidden="true">lock</span>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                autocomplete="new-password"
                                required
                                placeholder="Buat password"
                                class="w-full rounded-xl border bg-white py-2.5 pl-11 pr-10 text-sm text-panemu-ink shadow-sm transition placeholder:text-slate-400 focus:outline-none focus:ring-2 {{ $errors->has('password') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-panemu-outline focus:border-panemu-green focus:ring-panemu-green/20' }}"
                            >
                            <button
                                type="button"
                                data-toggle-target="password"
                                data-toggle-icon="reg-pass-icon"
                                class="absolute right-2.5 flex h-8 w-8 items-center justify-center rounded-lg text-panemu-muted transition hover:text-panemu-green focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green"
                                aria-label="Tampilkan password"
                                aria-controls="password"
                                aria-pressed="false"
                            >
                                <span id="reg-pass-icon" class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
                            </button>
                        </div>
                        <div class="mt-2 space-y-1">
                            <div class="grid grid-cols-4 gap-1.5" aria-hidden="true">
                                <div id="strength-bar-1" class="h-1.5 rounded-full bg-panemu-line"></div>
                                <div id="strength-bar-2" class="h-1.5 rounded-full bg-panemu-line"></div>
                                <div id="strength-bar-3" class="h-1.5 rounded-full bg-panemu-line"></div>
                                <div id="strength-bar-4" class="h-1.5 rounded-full bg-panemu-line"></div>
                            </div>
                            <div class="flex items-center justify-between text-[11px]">
                                <span class="text-panemu-muted">Kekuatan password:</span>
                                <span id="strength-label" class="font-semibold text-panemu-muted">Belum diisi</span>
                            </div>
                        </div>
                        @error('password')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-xs font-semibold text-panemu-ink sm:text-sm">Konfirmasi password</label>
                        <div class="relative flex items-center">
                            <span class="material-symbols-outlined pointer-events-none absolute left-3.5 text-[20px] text-panemu-muted" aria-hidden="true">lock_reset</span>
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                autocomplete="new-password"
                                required
                                placeholder="Ulangi password"
                                class="w-full rounded-xl border border-panemu-outline bg-white py-2.5 pl-11 pr-10 text-sm text-panemu-ink shadow-sm transition placeholder:text-slate-400 focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20"
                            >
                            <button
                                type="button"
                                data-toggle-target="password_confirmation"
                                data-toggle-icon="reg-pass-confirm-icon"
                                class="absolute right-2.5 flex h-8 w-8 items-center justify-center rounded-lg text-panemu-muted transition hover:text-panemu-green focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green"
                                aria-label="Tampilkan konfirmasi password"
                                aria-controls="password_confirmation"
                                aria-pressed="false"
                            >
                                <span id="reg-pass-confirm-icon" class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
                            </button>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="roles[]" value="buyer">
                <div class="rounded-xl border border-panemu-green/20 bg-panemu-green-soft/50 p-3.5">
                    <p class="text-sm font-semibold text-panemu-green-ink">Akun pembeli</p>
                    <p class="mt-1 text-xs leading-5 text-panemu-muted">Pendaftaran penjual tersedia setelah akun dibuat. Peran penjual baru aktif setelah admin meninjau pengajuan Anda.</p>
                </div>

                <div>
                    <h2 class="mb-2 text-xs font-semibold text-panemu-ink sm:text-sm">Pilih metode verifikasi</h2>
                    <div class="grid gap-2.5 sm:grid-cols-2">
                        <div class="flex items-start gap-2.5 rounded-xl border-2 border-panemu-green bg-panemu-green-soft/40 p-3.5" aria-current="true">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-panemu-green" aria-hidden="true">
                                <span class="material-symbols-outlined text-[19px]">mail</span>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-panemu-ink">Email OTP</p>
                                <p class="mt-0.5 text-xs leading-4 text-panemu-muted">Kode verifikasi dikirim ke email Anda.</p>
                            </div>
                            <span class="material-symbols-outlined text-[18px] text-panemu-green" aria-label="Metode aktif">check_circle</span>
                        </div>
                        <div class="flex items-start gap-2.5 rounded-xl border border-panemu-line bg-panemu-surface p-3.5 opacity-70" aria-disabled="true">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-panemu-muted" aria-hidden="true">
                                <span class="material-symbols-outlined text-[19px]">chat</span>
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-panemu-ink">WhatsApp OTP</p>
                                <p class="mt-0.5 text-xs leading-4 text-panemu-muted">Belum tersedia. Provider WhatsApp belum dikonfigurasi.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="submit" class="mt-2 flex w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                    <span>Daftar dan kirim kode OTP</span>
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                </button>
            </form>

            <div class="mt-6 border-t border-panemu-line pt-4 text-center">
                <p class="text-sm text-panemu-muted">
                    Sudah memiliki akun?
                    <a href="{{ route('login') }}" class="font-semibold text-panemu-green transition hover:underline">
                        Masuk
                    </a>
                </p>
            </div>
        </section>

        <aside class="relative hidden flex-col justify-between overflow-hidden bg-slate-950 p-8 text-white lg:col-span-5 lg:flex" aria-label="Keunggulan PANEMU">
            <svg viewBox="0 0 600 780" class="pointer-events-none absolute inset-0 h-full w-full" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                <defs>
                    <linearGradient id="auth-reg-bg" x1="0" x2="1" y1="0" y2="1">
                        <stop offset="0" stop-color="#0f172a"/>
                        <stop offset="1" stop-color="#005A2B"/>
                    </linearGradient>
                </defs>
                <rect width="600" height="780" fill="url(#auth-reg-bg)"/>
                <path d="M220 780 540 0h60v780Z" fill="#00773B" opacity=".24"/>
                <circle cx="95" cy="140" r="150" fill="#047857" opacity=".18"/>
            </svg>

            <div class="relative z-10">
                <p class="flex items-center gap-1.5 text-xs font-semibold text-emerald-300">
                    <span class="material-symbols-outlined text-[17px]" aria-hidden="true">eco</span>
                    Connecting Farmers to Better Markets.
                </p>
                <h2 class="mt-2 font-display text-2xl leading-tight text-white">
                    Satu Platform, Peluang Pasar Lebih Luas.
                </h2>
                <p class="mt-2.5 text-sm leading-6 text-slate-300">
                    Bangun jaringan perdagangan hasil pertanian yang transparan dan mudah diakses bagi petani maupun pembeli.
                </p>
            </div>

            <div class="relative z-10 my-auto space-y-3.5 py-6">
                <div class="flex items-start gap-3 rounded-xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/20 text-emerald-300" aria-hidden="true">
                        <span class="material-symbols-outlined text-[20px]">groups</span>
                    </span>
                    <div>
                        <h3 class="text-sm font-semibold text-white">Jangkau lebih banyak pembeli.</h3>
                        <p class="mt-0.5 text-xs leading-5 text-slate-300">Terhubung dengan pembeli, pengepul, dan reseller di berbagai wilayah.</p>
                    </div>
                </div>

                <div class="flex items-start gap-3 rounded-xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/20 text-emerald-300" aria-hidden="true">
                        <span class="material-symbols-outlined text-[20px]">trending_up</span>
                    </span>
                    <div>
                        <h3 class="text-sm font-semibold text-white">Satu akun untuk semua aktivitas.</h3>
                        <p class="mt-0.5 text-xs leading-5 text-slate-300">Anda dapat memilih lebih dari satu peran sekaligus tanpa membuat akun terpisah.</p>
                    </div>
                </div>

                <div class="flex items-start gap-3 rounded-xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-500/20 text-emerald-300" aria-hidden="true">
                        <span class="material-symbols-outlined text-[20px]">handshake</span>
                    </span>
                    <div>
                        <h3 class="text-sm font-semibold text-white">Informasi produk lebih transparan.</h3>
                        <p class="mt-0.5 text-xs leading-5 text-slate-300">Harga per satuan, stok tersedia, dan minimum pembelian dicantumkan dengan jelas.</p>
                    </div>
                </div>
            </div>

            <div class="relative z-10 flex items-center justify-between border-t border-white/15 pt-4 text-xs text-slate-300">
                <span>Pendaftaran Akun PANEMU</span>
                <span class="flex items-center gap-1 font-semibold text-white">
                    <span class="material-symbols-outlined text-[16px] text-emerald-300" aria-hidden="true">verified_user</span>
                    Tervalidasi
                </span>
            </div>
        </aside>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-toggle-target]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById(button.dataset.toggleTarget);
                const icon = document.getElementById(button.dataset.toggleIcon);
                if (!input || !icon) return;

                const isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                icon.textContent = isHidden ? 'visibility_off' : 'visibility';
                button.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                button.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
            });
        });

        const passwordInput = document.getElementById('password');
        const strengthLabel = document.getElementById('strength-label');
        const strengthBars = [
            document.getElementById('strength-bar-1'),
            document.getElementById('strength-bar-2'),
            document.getElementById('strength-bar-3'),
            document.getElementById('strength-bar-4'),
        ];

        if (passwordInput && strengthLabel && strengthBars.every(Boolean)) {
            passwordInput.addEventListener('input', () => {
                const val = passwordInput.value;
                let score = 0;
                if (val.length >= 8) score++;
                if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
                if (/[0-9]/.test(val)) score++;
                if (/[^A-Za-z0-9]/.test(val)) score++;
                if (val.length > 0 && score === 0) score = 1;

                const labels = ['Belum diisi', 'Lemah', 'Sedang', 'Kuat', 'Sangat Kuat'];
                const barColors = ['bg-panemu-line', 'bg-red-500', 'bg-amber-500', 'bg-panemu-green', 'bg-panemu-green'];
                const textColors = ['text-panemu-muted', 'text-red-600', 'text-panemu-accent', 'text-panemu-green', 'text-panemu-green'];

                strengthBars.forEach((bar, index) => {
                    bar.className = 'h-1.5 rounded-full ' + (index < score ? barColors[score] : 'bg-panemu-line');
                });
                strengthLabel.textContent = labels[score];
                strengthLabel.className = 'font-semibold ' + textColors[score];
            });
        }
    </script>
@endpush
