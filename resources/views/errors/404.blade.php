@extends('layouts.marketplace')

@section('title', 'Halaman Tidak Ditemukan — PANEMU')
@section('meta_description', 'Halaman yang Anda cari tidak tersedia di PANEMU.')

@section('content')
    <main id="konten-utama" class="mx-auto flex max-w-3xl flex-col items-center justify-center px-4 py-14 text-center sm:px-6">
        <div class="w-full max-w-md rounded-2xl border border-panemu-line bg-white p-8 shadow-sm">
            <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-2xl bg-panemu-green-soft text-panemu-green" aria-hidden="true">
                <span class="material-symbols-outlined text-5xl">agriculture</span>
            </div>

            <p class="mt-6 text-xs font-bold uppercase tracking-[0.16em] text-panemu-green">Kesalahan 404</p>
            <h1 class="mt-2 font-display text-2xl text-panemu-ink sm:text-3xl">Halaman Tidak Ditemukan</h1>
            <p class="mt-3 text-sm leading-6 text-panemu-muted">
                Maaf, halaman atau alamat yang Anda tuju tidak tersedia atau telah dipindahkan.
            </p>

            <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 rounded-xl bg-panemu-green px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">home</span>
                    <span>Kembali ke Beranda</span>
                </a>
                <a href="{{ route('home') }}#produk" class="inline-flex items-center gap-2 rounded-xl border border-panemu-outline bg-white px-5 py-2.5 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                    <span class="material-symbols-outlined text-[18px]" aria-hidden="true">search</span>
                    <span>Jelajahi Produk</span>
                </a>
            </div>
        </div>
    </main>
@endsection
