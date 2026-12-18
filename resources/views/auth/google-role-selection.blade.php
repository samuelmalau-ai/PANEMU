@extends('layouts.auth')

@section('title', 'Pilih Role Awal — PANEMU')
@section('meta_description', 'Pilih aktivitas awal Anda di PANEMU setelah menghubungkan akun Google.')

@section('content')
    <div class="grid w-full max-w-5xl overflow-hidden rounded-2xl border border-panemu-line bg-white shadow-sm lg:grid-cols-12">
        <section class="flex flex-col justify-center p-5 sm:p-8 lg:col-span-7" aria-labelledby="role-selection-heading">
            <div class="flex items-center justify-between gap-3">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-panemu-green-soft px-3 py-1 text-xs font-semibold text-panemu-green-ink">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">how_to_reg</span>
                    Langkah 1 · Akun Google terhubung
                </span>
                <form method="POST" action="{{ route('auth.google.role-selection.cancel') }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg px-2.5 py-2 text-xs font-semibold text-panemu-muted transition hover:bg-panemu-surface hover:text-panemu-ink">
                        <span class="material-symbols-outlined text-[17px]" aria-hidden="true">close</span>
                        Batal
                    </button>
                </form>
            </div>

            <h1 id="role-selection-heading" class="mt-5 font-display text-2xl leading-tight text-panemu-ink sm:text-3xl">
                Selamat datang di PANEMU!
            </h1>
            <p class="mt-2 text-sm leading-6 text-panemu-muted">
                Pilih aktivitas utama untuk memulai. Anda dapat menambahkan role lain nanti tanpa menghapus role yang sudah dimiliki.
            </p>

            <div class="mt-5 flex items-center justify-between gap-3 rounded-xl border border-panemu-line bg-panemu-surface p-3.5">
                <div class="flex min-w-0 items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-panemu-green text-sm font-bold text-white">
                        {{ mb_strtoupper(mb_substr($googleAccount['name'] ?: $googleAccount['email'], 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-panemu-ink">{{ $googleAccount['name'] ?: 'Pengguna PANEMU' }}</p>
                        <p class="truncate text-xs text-panemu-muted">{{ $googleAccount['email'] }}</p>
                    </div>
                </div>
                <span class="inline-flex shrink-0 items-center gap-1 rounded-full bg-panemu-green-soft px-2.5 py-1 text-[10px] font-semibold text-panemu-green-ink">
                    <span class="material-symbols-outlined text-[14px]" aria-hidden="true">verified</span>
                    Google terhubung
                </span>
            </div>

            @if ($errors->any())
                <x-ui.alert
                    type="error"
                    title="Pilihan role belum dapat disimpan."
                    :messages="$errors->all()"
                    class="mt-5"
                />
            @endif

            <form method="POST" action="{{ route('auth.google.role-selection.store') }}" class="mt-5">
                @csrf
                <fieldset>
                    <legend class="mb-3 text-sm font-semibold text-panemu-ink">Pilih satu role awal</legend>
                    <div class="grid gap-3 sm:grid-cols-3">
                        @foreach ($roleOptions as $option)
                            <label class="group relative block cursor-pointer">
                                <input
                                    class="peer sr-only"
                                    type="radio"
                                    name="role"
                                    value="{{ $option['slug'] }}"
                                    required
                                    @checked(old('role') === $option['slug'])
                                >
                                <span class="flex h-full flex-col rounded-xl border-2 border-panemu-line bg-white p-3.5 shadow-sm transition hover:border-panemu-green/50 group-has-[:checked]:border-panemu-green group-has-[:checked]:bg-panemu-green-soft/50 peer-focus-visible:outline-none peer-focus-visible:ring-2 peer-focus-visible:ring-panemu-green peer-focus-visible:ring-offset-2">
                                    <span class="mb-3 flex items-center justify-between">
                                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-panemu-green-soft text-panemu-green-ink">
                                            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">{{ $option['icon'] }}</span>
                                        </span>
                                        <span class="flex h-5 w-5 items-center justify-center rounded-full border-2 border-panemu-outline text-transparent group-has-[:checked]:border-panemu-green group-has-[:checked]:bg-panemu-green group-has-[:checked]:text-white">
                                            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">check</span>
                                        </span>
                                    </span>
                                    <span class="font-display text-base text-panemu-ink">{{ $option['label'] }}</span>
                                    <span class="mt-1 text-xs leading-5 text-panemu-muted">{{ $option['description'] }}</span>
                                    <span class="mt-3 block space-y-1.5 border-t border-panemu-line pt-3">
                                        @foreach ($option['benefits'] as $benefit)
                                            <span class="flex items-start gap-1.5 text-[11px] leading-4 text-panemu-ink">
                                                <span class="material-symbols-outlined mt-0.5 text-[14px] text-panemu-green" aria-hidden="true">check_circle</span>
                                                <span>{{ $benefit }}</span>
                                            </span>
                                        @endforeach
                                    </span>
                                    <span class="mt-3 border-t border-panemu-line pt-2 text-[10px] leading-4 text-panemu-muted">{{ $option['note'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <p class="mt-4 flex items-start gap-2 rounded-xl border border-panemu-line bg-panemu-surface p-3 text-xs leading-5 text-panemu-muted">
                    <span class="material-symbols-outlined mt-0.5 text-[17px] text-panemu-green" aria-hidden="true">info</span>
                    <span>Role Petani dan Reseller baru aktif setelah pengajuan ditinjau dan disetujui admin. Role Pembeli dapat ditambahkan dari halaman Profil kapan saja.</span>
                </p>

                <button type="submit" class="mt-4 flex w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                    <span>Lanjutkan</span>
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
                </button>
            </form>
        </section>

        <aside class="relative hidden flex-col justify-between overflow-hidden bg-panemu-secondary p-8 text-white lg:col-span-5 lg:flex" aria-label="Informasi PANEMU">
            <div class="pointer-events-none absolute -right-20 -top-20 h-64 w-64 rounded-full bg-panemu-green opacity-20 blur-3xl"></div>
            <div class="relative z-10">
                <p class="flex items-center gap-1.5 text-xs font-semibold text-emerald-300">
                    <span class="material-symbols-outlined text-[17px]" aria-hidden="true">eco</span>
                    Connecting Farmers to Better Markets.
                </p>
                <h2 class="mt-3 font-display text-2xl leading-tight text-white">
                    Satu platform, peluang pasar lebih luas.
                </h2>
                <p class="mt-3 text-sm leading-6 text-slate-300">
                    Pilih cara Anda berpartisipasi di marketplace pertanian PANEMU.
                </p>
            </div>

            <div class="relative z-10 my-auto space-y-3 py-8">
                <div class="flex items-start gap-3 rounded-xl border border-white/10 bg-white/5 p-4">
                    <span class="material-symbols-outlined text-emerald-300" aria-hidden="true">groups</span>
                    <div>
                        <h3 class="text-sm font-semibold text-white">Multi-role</h3>
                        <p class="mt-1 text-xs leading-5 text-slate-300">Tambahkan aktivitas lain nanti; role yang sudah dimiliki tetap tersimpan.</p>
                    </div>
                </div>
                <div class="flex items-start gap-3 rounded-xl border border-white/10 bg-white/5 p-4">
                    <span class="material-symbols-outlined text-emerald-300" aria-hidden="true">verified_user</span>
                    <div>
                        <h3 class="text-sm font-semibold text-white">Pengajuan seller ditinjau</h3>
                        <p class="mt-1 text-xs leading-5 text-slate-300">Hak menjual baru aktif setelah admin menyetujui profil usaha.</p>
                    </div>
                </div>
            </div>

            <div class="relative z-10 flex items-center justify-between border-t border-white/15 pt-4 text-xs text-slate-300">
                <span>Masuk dengan Google</span>
                <span class="flex items-center gap-1 font-semibold text-white">
                    <span class="material-symbols-outlined text-[16px] text-emerald-300" aria-hidden="true">lock</span>
                    Akun terverifikasi
                </span>
            </div>
        </aside>
    </div>
@endsection
