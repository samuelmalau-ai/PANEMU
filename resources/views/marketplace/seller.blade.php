@extends('layouts.marketplace')

@php
    $sellerName = $sellerType === 'farmer' ? $profile->farm_name : $profile->store_name;
    $sellerLocation = collect([$profile->city, $profile->province])->filter()->implode(', ');
@endphp

@section('title', $sellerName.' — PANEMU')
@section('meta_description', \Illuminate\Support\Str::limit($profile->description ?: 'Profil toko penjual PANEMU.', 155))

@section('content')
    <main id="konten-utama" class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        <nav aria-label="Breadcrumb" class="text-sm text-panemu-muted">
            <a href="{{ route('home') }}" class="hover:text-panemu-green hover:underline">Marketplace</a>
            <span class="px-2" aria-hidden="true">/</span>
            <span class="font-medium text-panemu-ink" aria-current="page">Profil toko</span>
        </nav>

        <section class="flex flex-col gap-5 rounded-2xl border border-panemu-line bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:p-7">
            @if ($profile->profile_image_path)
                <img src="{{ \Illuminate\Support\Facades\Storage::url($profile->profile_image_path) }}" alt="" class="h-20 w-20 shrink-0 rounded-2xl border border-panemu-line object-cover">
            @else
                <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl bg-panemu-green-soft text-panemu-green" aria-hidden="true">
                    <span class="material-symbols-outlined text-4xl">storefront</span>
                </span>
            @endif
            <div class="min-w-0 flex-1">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-panemu-green">Profil toko penjual</p>
                <h1 class="mt-1 font-display text-2xl text-panemu-ink sm:text-3xl">{{ $sellerName }}</h1>
                <p class="mt-2 flex items-center gap-1.5 text-sm text-panemu-muted">
                    <span class="material-symbols-outlined text-base text-panemu-green" aria-hidden="true">location_on</span>
                    {{ $sellerLocation !== '' ? $sellerLocation : 'Lokasi belum dicantumkan' }}
                </p>
                @if ($profile->description)
                    <p class="mt-3 whitespace-pre-line text-sm leading-6 text-panemu-muted">{{ $profile->description }}</p>
                @endif
            </div>
        </section>

        <section aria-labelledby="seller-products-heading" class="space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="seller-products-heading" class="font-display text-xl text-panemu-ink">Produk aktif</h2>
                    <p class="mt-1 text-sm text-panemu-muted">Hanya produk yang masih tayang dan stoknya memenuhi minimum pembelian.</p>
                </div>
            </div>

            @if ($products->isNotEmpty())
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($products as $product)
                        <x-marketplace.product-card :product="$product" :can-add-to-cart="$canAddToCart" />
                    @endforeach
                </div>
                <div>{{ $products->links() }}</div>
            @else
                <x-ui.empty-state
                    icon="inventory_2"
                    title="Belum ada produk aktif"
                    description="Produk penjual ini akan muncul di sini saat tersedia dan masih dalam masa tayang."
                />
            @endif
        </section>
    </main>
@endsection
