@extends('layouts.panel')

@php
    $roleLabels = ['buyer' => 'Pembeli', 'farmer' => 'Petani', 'reseller' => 'Reseller', 'admin' => 'Administrator'];
    $roleSlugs = $roles->pluck('slug')->all();
@endphp

@section('title', 'Profil Saya — PANEMU')
@section('page_heading', 'Profil saya')
@section('page_subheading', 'Kelola informasi akun dan kontak Anda.')

@section('content')
    @if (session('status'))
        <x-ui.alert type="success" :messages="[session('status')]" />
    @endif
    @if ($errors->any())
        <x-ui.alert type="error" title="Profil belum berhasil diperbarui." :messages="$errors->all()" />
    @endif

    <section class="mx-auto w-full max-w-3xl rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-7" aria-labelledby="account-roles-heading">
        <div>
            <h2 id="account-roles-heading" class="font-display text-xl text-panemu-ink">Role akun</h2>
            <p class="mt-1 text-sm leading-5 text-panemu-muted">Role yang sudah aktif tetap tersimpan saat Anda menambahkan role lain.</p>
        </div>

        <div class="mt-4 flex flex-wrap gap-2">
            @forelse ($roles as $role)
                <span class="rounded-full bg-panemu-green-soft px-3 py-1.5 text-xs font-semibold text-panemu-green-ink">
                    {{ $roleLabels[$role->slug] ?? $role->name }}
                </span>
            @empty
                <p class="text-sm text-panemu-muted">Belum ada role aktif. Pengajuan penjual akan mengaktifkan role setelah disetujui admin.</p>
            @endforelse
        </div>

        <div class="mt-5 flex flex-wrap gap-3">
            @unless (in_array('buyer', $roleSlugs, true))
                <form method="POST" action="{{ route('profile.roles.buyer.store') }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                        <x-ui.icon name="shopping_basket" class="h-[18px] w-[18px]" />
                        Tambah role Pembeli
                    </button>
                </form>
            @endunless

            @unless (in_array('farmer', $roleSlugs, true) && in_array('reseller', $roleSlugs, true))
                <a href="{{ route('seller.application.create') }}" class="inline-flex items-center gap-2 rounded-xl border border-panemu-outline px-4 py-2.5 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                    <x-ui.icon name="storefront" class="h-[18px] w-[18px]" />
                    Ajukan role penjual
                </a>
            @endunless
        </div>
    </section>

    <section id="account-settings" class="mx-auto w-full max-w-3xl scroll-mt-24 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-7">
        <div class="mb-6">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-panemu-green-soft text-panemu-green">
                <x-ui.icon name="manage_accounts" class="h-5 w-5" />
            </span>
            <h2 class="mt-4 font-display text-xl text-panemu-ink">Informasi akun</h2>
            <p class="mt-1 text-sm leading-5 text-panemu-muted">Perubahan email atau nomor WhatsApp baru berlaku setelah Anda memasukkan kode OTP yang dikirim ke kontak baru tersebut.</p>
        </div>

        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <label for="profile-name" class="mb-1 block text-sm font-semibold text-panemu-ink">Nama</label>
                <input id="profile-name" name="name" type="text" maxlength="255" autocomplete="name" required value="{{ old('name', $user->name) }}" class="w-full rounded-xl border border-panemu-outline px-3.5 py-3 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="profile-email" class="mb-1 block text-sm font-semibold text-panemu-ink">Email</label>
                <input id="profile-email" name="email" type="email" maxlength="255" autocomplete="email" required value="{{ old('email', $user->email) }}" class="w-full rounded-xl border border-panemu-outline px-3.5 py-3 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                <p class="mt-1 text-xs text-panemu-muted">{{ $user->email_verified_at ? 'Email terverifikasi' : 'Email belum terverifikasi' }}</p>
                @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="profile-phone" class="mb-1 block text-sm font-semibold text-panemu-ink">Nomor WhatsApp <span class="font-normal text-panemu-muted">(opsional)</span></label>
                <input id="profile-phone" name="phone" type="tel" inputmode="tel" maxlength="20" autocomplete="tel" value="{{ old('phone', $user->phone) }}" placeholder="+62 812 3456 7890" class="w-full rounded-xl border border-panemu-outline px-3.5 py-3 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                <p class="mt-1 text-xs text-panemu-muted">{{ $user->phone_verified_at ? 'Nomor WhatsApp terverifikasi' : 'Nomor WhatsApp belum terverifikasi' }}</p>
                @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="profile-address" class="mb-1 block text-sm font-semibold text-panemu-ink">Alamat</label>
                <textarea id="profile-address" name="address" rows="3" maxlength="2000" autocomplete="street-address" class="w-full rounded-xl border border-panemu-outline px-3.5 py-3 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">{{ old('address', $profile?->address) }}</textarea>
                @error('address') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-5 py-3 text-sm font-semibold text-white transition hover:bg-panemu-green-dark sm:w-auto">
                <x-ui.icon name="save" class="h-[18px] w-[18px]" />
                Simpan profil
            </button>
        </form>
    </section>
@endsection
