@extends('layouts.marketplace')

@section('title', 'Produk Tidak Tersedia — PANEMU')

@section('content')
    <main id="konten-utama" class="mx-auto flex min-h-[50vh] max-w-3xl items-center px-4 py-10 sm:px-6 lg:px-8">
        <section class="w-full rounded-2xl border border-panemu-line bg-white p-6 text-center shadow-sm sm:p-10" aria-labelledby="unavailable-heading">
            <span class="material-symbols-outlined text-5xl text-panemu-accent" aria-hidden="true">event_busy</span>
            <h1 id="unavailable-heading" class="mt-3 font-display text-2xl text-panemu-ink">Produk ini sudah kedaluwarsa</h1>
            <p class="mt-2 text-sm leading-6 text-panemu-muted">Masa tayang produk telah berakhir sehingga produk ini tidak dapat dibeli. Silakan kembali ke marketplace untuk melihat produk aktif lainnya.</p>
            <a href="{{ route('home') }}" class="mt-6 inline-flex items-center justify-center gap-2 rounded-xl bg-panemu-green px-5 py-3 text-sm font-semibold text-white transition hover:bg-panemu-green-dark">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">storefront</span>
                Kembali ke marketplace
            </a>
        </section>
    </main>
@endsection
