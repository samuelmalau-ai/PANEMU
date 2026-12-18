@extends('layouts.panel')

@section('title', 'Verifikasi Kontak Toko — PANEMU')
@section('page_heading', 'Verifikasi kontak toko')
@section('page_subheading', 'Masukkan kode OTP untuk mengaktifkan kontak toko yang baru.')

@section('content')
    @if (session('status'))
        <x-ui.alert type="success" :messages="[session('status')]" />
    @endif
    @if ($errors->any())
        <x-ui.alert type="error" title="Verifikasi belum berhasil." :messages="$errors->all()" />
    @endif

    <section class="mx-auto w-full max-w-xl rounded-2xl border border-panemu-border bg-white p-5 text-center shadow-sm sm:p-8">
        <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl bg-panemu-green-soft text-panemu-green" aria-hidden="true">
            <x-ui.icon :name="$channel === 'email' ? 'mail' : 'chat'" class="h-7 w-7" />
        </span>
        <h2 class="mt-4 text-xl font-bold text-panemu-ink">Periksa kontak bisnis baru Anda</h2>
        <p class="mt-2 text-sm leading-6 text-panemu-muted">
            Kode enam digit dikirim melalui {{ $channel === 'email' ? 'email' : 'WhatsApp' }} ke
            <strong class="text-panemu-ink">{{ $maskedDestination }}</strong>. Kode berlaku selama 5 menit.
            Kontak toko lama tetap aktif sampai verifikasi berhasil.
        </p>

        <form method="POST" action="{{ route('seller.store-profile.contact.verify') }}" class="mt-6 space-y-4 text-left">
            @csrf
            <div>
                <label for="code" class="mb-1.5 block text-sm font-semibold text-panemu-ink">Kode OTP</label>
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus class="w-full rounded-xl border border-panemu-border px-4 py-3 text-center font-mono text-2xl tracking-[0.4em] focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                @error('code') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="w-full rounded-xl bg-panemu-green px-5 py-3 text-sm font-semibold text-white transition hover:bg-panemu-green/90">Verifikasi dan simpan kontak toko</button>
        </form>

        <form method="POST" action="{{ route('seller.store-profile.contact.resend') }}" class="mt-3">
            @csrf
            <button type="submit" class="text-sm font-semibold text-panemu-green hover:underline">Kirim ulang kode</button>
        </form>

        <a href="{{ route('seller.store-profile.edit', ['seller_type' => $sellerType]) }}" class="mt-5 inline-flex text-sm font-semibold text-panemu-muted hover:text-panemu-green">Kembali ke Profil Toko</a>
    </section>
@endsection
