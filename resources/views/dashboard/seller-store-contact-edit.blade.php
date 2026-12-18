@extends('layouts.panel')

@section('title', 'Ubah Kontak Toko — PANEMU')
@section('page_heading', 'Verifikasi kontak toko')
@section('page_subheading', 'Kontak baru baru akan disimpan setelah kode OTP berhasil diverifikasi.')

@section('content')
    @if ($errors->any())
        <x-ui.alert type="error" title="Permintaan belum berhasil." :messages="$errors->all()" />
    @endif

    <section class="mx-auto w-full max-w-xl rounded-2xl border border-panemu-border bg-white p-5 shadow-sm sm:p-8">
        <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-panemu-green-soft text-panemu-green">
            <x-ui.icon :name="$channel === 'email' ? 'mail' : 'chat'" class="h-6 w-6" />
        </span>
        <h2 class="mt-4 text-lg font-bold text-panemu-ink">Ubah {{ $channel === 'email' ? 'email' : 'nomor WhatsApp' }} bisnis</h2>
        <p class="mt-2 text-sm leading-6 text-panemu-muted">
            Kontak saat ini: <strong class="break-all text-panemu-ink">{{ $currentDestination ?: 'Belum diatur' }}</strong>.
            Kontak lama tetap aktif sampai kontak baru terverifikasi.
        </p>

        <form method="POST" action="{{ route('seller.store-profile.contact.request') }}" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="seller_type" value="{{ $sellerType }}">
            <input type="hidden" name="channel" value="{{ $channel }}">

            <div>
                <label for="destination" class="block text-sm font-semibold text-panemu-ink">Kontak baru</label>
                <input
                    id="destination"
                    name="destination"
                    type="{{ $channel === 'email' ? 'email' : 'tel' }}"
                    inputmode="{{ $channel === 'email' ? 'email' : 'tel' }}"
                    autocomplete="{{ $channel === 'email' ? 'email' : 'tel' }}"
                    maxlength="{{ $channel === 'email' ? 255 : 20 }}"
                    value="{{ old('destination') }}"
                    placeholder="{{ $channel === 'email' ? 'nama@contoh.com' : '+62 812 3456 7890' }}"
                    required
                    autofocus
                    class="mt-1.5 min-h-11 w-full rounded-xl border border-panemu-border px-3.5 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20"
                >
                @error('destination') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                @error('channel') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <a href="{{ route('seller.store-profile.edit', ['seller_type' => $sellerType]) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-panemu-border px-4 py-2.5 text-sm font-semibold text-panemu-ink hover:bg-gray-50">Kembali</a>
                <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white hover:bg-panemu-green/90">
                    Kirim kode OTP
                </button>
            </div>
        </form>
    </section>
@endsection
