@extends('layouts.auth')

@section('title', 'Lupa Password — PANEMU')
@section('meta_description', 'Minta tautan untuk mengatur ulang password akun PANEMU.')

@section('content')
    <section class="w-full max-w-lg rounded-2xl border border-panemu-line bg-white p-6 shadow-sm sm:p-8" aria-labelledby="forgot-password-heading">
        <a href="{{ route('login') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-panemu-green transition hover:underline">
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
            Kembali ke halaman masuk
        </a>

        <div class="mt-7 flex h-12 w-12 items-center justify-center rounded-xl bg-panemu-green-soft text-panemu-green-ink">
            <span class="material-symbols-outlined text-[24px]" aria-hidden="true">lock_reset</span>
        </div>
        <h1 id="forgot-password-heading" class="mt-4 font-display text-2xl leading-tight text-panemu-ink sm:text-3xl">
            Lupa password?
        </h1>
        <p class="mt-2 text-sm leading-6 text-panemu-muted">
            Masukkan email akun Anda. Kami akan mengirimkan tautan untuk membuat password baru.
        </p>

        @if (session('status'))
            <x-ui.alert type="success" class="mt-5">
                Jika email tersebut terdaftar, tautan untuk mengatur ulang password telah dikirim. Silakan periksa kotak masuk atau folder spam.
            </x-ui.alert>
        @endif

        @if ($errors->any())
            <x-ui.alert
                type="error"
                title="Tautan reset belum dapat dikirim."
                :messages="$errors->all()"
                class="mt-5"
            />
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
            @csrf

            <div>
                <label for="email" class="mb-1.5 block text-sm font-semibold text-panemu-ink">Email</label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    autocomplete="email"
                    required
                    autofocus
                    placeholder="nama@email.com"
                    class="w-full rounded-xl border bg-white px-4 py-3 text-sm text-panemu-ink shadow-sm transition placeholder:text-slate-400 focus:outline-none focus:ring-2 {{ $errors->has('email') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-panemu-outline focus:border-panemu-green focus:ring-panemu-green/20' }}"
                >
                @error('email')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                <span>Kirim tautan reset</span>
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">mail</span>
            </button>
        </form>
    </section>
@endsection
