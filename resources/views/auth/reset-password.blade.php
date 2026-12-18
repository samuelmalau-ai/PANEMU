@extends('layouts.auth')

@section('title', 'Atur Ulang Password — PANEMU')
@section('meta_description', 'Buat password baru untuk akun PANEMU Anda.')

@section('content')
    <section class="w-full max-w-lg rounded-2xl border border-panemu-line bg-white p-6 shadow-sm sm:p-8" aria-labelledby="reset-password-heading">
        <a href="{{ route('login') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-panemu-green transition hover:underline">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
            Kembali ke halaman masuk
        </a>

        <div class="mt-7 flex h-12 w-12 items-center justify-center rounded-xl bg-panemu-green-soft text-panemu-green-ink">
            <span class="material-symbols-outlined text-[24px]" aria-hidden="true">password</span>
        </div>
        <h1 id="reset-password-heading" class="mt-4 font-display text-2xl leading-tight text-panemu-ink sm:text-3xl">
            Buat password baru
        </h1>
        <p class="mt-2 text-sm leading-6 text-panemu-muted">
            Gunakan password baru yang kuat untuk melindungi akun PANEMU Anda.
        </p>

        @if ($errors->any())
            <x-ui.alert
                type="error"
                title="Password belum dapat diperbarui."
                :messages="$errors->all()"
                class="mt-5"
            />
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ request()->route('token') }}">

            <div>
                <label for="email" class="mb-1.5 block text-sm font-semibold text-panemu-ink">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email', request()->query('email')) }}"
                    autocomplete="email"
                    required
                    autofocus
                    class="w-full rounded-xl border bg-white px-4 py-3 text-sm text-panemu-ink shadow-sm transition focus:outline-none focus:ring-2 {{ $errors->has('email') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-panemu-outline focus:border-panemu-green focus:ring-panemu-green/20' }}"
                >
                @error('email')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-sm font-semibold text-panemu-ink">Password baru</label>
                <input
                    id="password"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                    required
                    class="w-full rounded-xl border bg-white px-4 py-3 text-sm text-panemu-ink shadow-sm transition focus:outline-none focus:ring-2 {{ $errors->has('password') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-panemu-outline focus:border-panemu-green focus:ring-panemu-green/20' }}"
                >
                @error('password')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold text-panemu-ink">Konfirmasi password baru</label>
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                    required
                    class="w-full rounded-xl border border-panemu-outline bg-white px-4 py-3 text-sm text-panemu-ink shadow-sm transition focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20"
                >
            </div>

            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                <span>Simpan password baru</span>
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">check</span>
            </button>
        </form>
    </section>
@endsection
