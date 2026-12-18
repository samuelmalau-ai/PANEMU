@extends('layouts.panel')

@php
    $sellerName = $sellerType === 'farmer' ? $profile->farm_name : $profile->store_name;
    $sellerLocation = trim(($profile->city ?? '').', '.($profile->province ?? ''), ', ');
    $isPublished = $product->moderation_status === 'approved' && $product->status === 'published';
    $isRejected = $product->moderation_status === 'rejected';
    $isPendingReview = $product->moderation_status === 'pending_review';
    $isExpired = $isPublished && $product->expires_at !== null && $product->expires_at->lte(now());
    $isBlockedStatus = in_array($product->status, ['suspended', 'archived'], true);
    $stockHasMinimum = (float) $product->stock_quantity > 0
        && (float) $product->stock_quantity >= (float) $product->minimum_purchase_quantity;

    $statusMeta = match (true) {
        $isExpired => [
            'label' => 'Kedaluwarsa',
            'badgeClass' => 'bg-panemu-accent-soft text-panemu-accent',
            'remainingText' => '0 Hari (Berakhir)',
            'remainingClass' => 'text-panemu-accent',
        ],
        $isBlockedStatus && $product->status === 'suspended' => [
            'label' => 'Ditangguhkan',
            'badgeClass' => 'bg-rose-50 text-rose-800',
            'remainingText' => 'Ditangguhkan admin',
            'remainingClass' => 'text-rose-700',
        ],
        $isBlockedStatus && $product->status === 'archived' => [
            'label' => 'Diarsipkan',
            'badgeClass' => 'bg-slate-100 text-panemu-muted',
            'remainingText' => 'Diarsipkan',
            'remainingClass' => 'text-panemu-muted',
        ],
        $isRejected => [
            'label' => 'Perlu diperbaiki',
            'badgeClass' => 'bg-rose-50 text-rose-800',
            'remainingText' => 'Perlu diperbaiki',
            'remainingClass' => 'text-rose-700',
        ],
        $isPendingReview => [
            'label' => 'Menunggu persetujuan',
            'badgeClass' => 'bg-amber-50 text-amber-800',
            'remainingText' => 'Menunggu tinjauan admin',
            'remainingClass' => 'text-amber-700',
        ],
        $isPublished => [
            'label' => 'Tayang',
            'badgeClass' => 'bg-panemu-green-soft text-panemu-green-ink',
            'remainingText' => $product->expires_at
                ? ($product->expires_at->diffInDays(now(), true) >= 1
                    ? 'Sisa '.(int) floor(now()->diffInDays($product->expires_at, true)).' Hari'
                    : 'Sisa '.max(1, (int) ceil(now()->diffInHours($product->expires_at, true))).' Jam')
                : 'Aktif',
            'remainingClass' => 'text-panemu-green',
        ],
        default => [
            'label' => 'Draft',
            'badgeClass' => 'bg-slate-100 text-panemu-ink',
            'remainingText' => 'Belum diajukan',
            'remainingClass' => 'text-panemu-muted',
        ],
    };

    $formatDecimalInput = static function ($value): string {
        $raw = (string) $value;
        if (! str_contains($raw, '.')) {
            return $raw;
        }
        $trimmed = rtrim(rtrim($raw, '0'), '.');

        return $trimmed === '' ? '0' : $trimmed;
    };

    $initialPrimaryId = (string) old('primary_image_id', $product->images->first()?->id ?? '');
    $oldRemovedIds = array_map('intval', (array) old('remove_image_ids', []));
    $selectedCategoryId = old('category_id', $product->category_id);
    $selectedUnitCode = old('unit_code', $product->unit_code);
    $stockValue = old('stock_quantity', $formatDecimalInput($product->stock_quantity));
    $moqValue = old('minimum_purchase_quantity', $formatDecimalInput($product->minimum_purchase_quantity));
    $wholesalePriceValue = old('wholesale_price_idr', $product->wholesale_price_idr);
    $wholesaleMinimumValue = old('wholesale_minimum_quantity', $formatDecimalInput($product->wholesale_minimum_quantity));
@endphp

@section('title', 'Edit Produk — PANEMU')
@section('page_heading', 'Edit Produk')
@section('page_subheading', 'Perbarui informasi komoditas '.$product->name.'.')

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a
            href="{{ route('seller.products.index', ['seller_type' => $sellerType]) }}"
            class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-panemu-outline bg-white px-3.5 py-2 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green"
        >
            <x-ui.icon name="arrow_back" class="h-[18px] w-[18px]" />
            <span>Kembali ke Produk Saya</span>
        </a>

        <span class="rounded-full border border-panemu-line bg-white px-3.5 py-1.5 text-xs font-semibold text-panemu-muted">
            {{ $sellerType === 'farmer' ? 'Usaha Tani' : 'Toko Reseller' }}:
            <strong class="text-panemu-ink">{{ $sellerName }}</strong>
        </span>
    </div>

    @if (session('status'))
        <x-ui.alert type="success" :messages="[session('status')]" />
    @endif

    @if ($errors->any())
        <x-ui.alert type="error" title="Perubahan belum berhasil diproses." :messages="$errors->all()" />
    @endif

    @if ($isBlockedStatus)
        <x-ui.alert
            type="warning"
            title="Produk tidak dapat diedit"
            :messages="['Produk dengan status '.strtolower($statusMeta['label']).' tidak dapat diubah atau ditayangkan ulang.']"
        />
    @endif

    <div class="grid min-w-0 items-start gap-6 lg:grid-cols-12">
        {{-- LEFT FORM COLUMN (8 cols) --}}
        <form
            id="edit-product-form"
            method="POST"
            action="{{ route('seller.products.update', $product) }}"
            enctype="multipart/form-data"
            class="min-w-0 space-y-6 lg:col-span-8"
        >
            @csrf
            @method('PUT')
            <input type="hidden" id="primary-image-id" name="primary_image_id" value="{{ $initialPrimaryId }}">

            {{-- 1. PRODUCT PHOTOS --}}
            <section class="space-y-4 rounded-2xl border border-panemu-line bg-white p-5 shadow-sm sm:p-6" aria-labelledby="edit-photos-heading">
                <div class="flex items-start justify-between gap-3 border-b border-panemu-line pb-3">
                    <div>
                        <h2 id="edit-photos-heading" class="font-display text-lg text-panemu-ink">1. Foto Produk <span class="text-panemu-accent">*</span></h2>
                        <p class="mt-1 text-sm text-panemu-muted">Ganti, hapus, tambah foto baru, atau pilih foto utama yang tampil di katalog.</p>
                    </div>
                    <span id="edit-image-count" class="shrink-0 rounded-full bg-panemu-green-soft px-2.5 py-1 text-xs font-semibold text-panemu-green tabular-nums">
                        {{ $product->images->count() }} / 6 Foto
                    </span>
                </div>

                <p class="flex items-start gap-2 rounded-xl border border-panemu-line bg-panemu-surface p-3 text-xs leading-5 text-panemu-muted">
                    <x-ui.icon name="info" class="mt-0.5 h-4 w-4 shrink-0 text-panemu-green" />
                    <span>Minimal 1 dan maksimal 6 foto. Format JPG, PNG, atau WebP (maks. 5 MB per foto).</span>
                </p>

                <div id="photo-grid" class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach ($product->images as $index => $image)
                        @php
                            $isPrimary = $initialPrimaryId !== '' ? (string) $image->id === $initialPrimaryId : $index === 0;
                            $isMarkedRemoved = in_array($image->id, $oldRemovedIds, true);
                        @endphp
                        <div
                            data-existing-photo-card="{{ $image->id }}"
                            data-photo-url="{{ \Illuminate\Support\Facades\Storage::url($image->path) }}"
                            class="relative overflow-hidden rounded-xl bg-panemu-surface {{ $isPrimary ? 'border-2 border-panemu-green' : 'border border-panemu-line' }}"
                        >
                            <img
                                src="{{ \Illuminate\Support\Facades\Storage::url($image->path) }}"
                                data-original-src="{{ \Illuminate\Support\Facades\Storage::url($image->path) }}"
                                alt="{{ $image->alt_text ?: $product->name }}"
                                class="h-28 w-full object-cover {{ $isMarkedRemoved ? 'opacity-35 grayscale' : '' }}"
                            >

                            <input
                                type="checkbox"
                                name="remove_image_ids[]"
                                value="{{ $image->id }}"
                                @checked($isMarkedRemoved)
                                class="hidden"
                                data-remove-checkbox="{{ $image->id }}"
                            >
                            <input
                                type="file"
                                name="replace_images[{{ $image->id }}]"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                class="hidden"
                                data-replace-input="{{ $image->id }}"
                                @disabled($isBlockedStatus)
                            >

                            <span
                                data-primary-badge="{{ $image->id }}"
                                class="absolute left-2 top-2 rounded-full bg-panemu-green px-2 py-0.5 text-[10px] font-semibold text-white shadow-sm {{ $isPrimary && ! $isMarkedRemoved ? '' : 'hidden' }}"
                            >
                                Foto Utama
                            </span>

                            <span
                                data-replaced-badge="{{ $image->id }}"
                                class="hidden absolute left-2 top-8 rounded-full bg-panemu-accent px-2 py-0.5 text-[10px] font-semibold text-white shadow-sm"
                            >
                                Diganti
                            </span>

                            @unless ($isBlockedStatus)
                                <button
                                    type="button"
                                    data-remove-btn="{{ $image->id }}"
                                    class="absolute right-2 top-2 flex h-6 w-6 items-center justify-center rounded-full bg-panemu-secondary/80 text-white transition hover:bg-rose-600 {{ $isMarkedRemoved ? 'hidden' : '' }}"
                                    aria-label="Hapus foto {{ $loop->iteration }}"
                                >
                                    <x-ui.icon name="close" class="h-3.5 w-3.5" />
                                </button>

                                <div data-photo-actions="{{ $image->id }}" class="absolute inset-x-2 bottom-2 flex flex-wrap items-center gap-1 {{ $isMarkedRemoved ? 'hidden' : '' }}">
                                    <button
                                        type="button"
                                        data-replace-btn="{{ $image->id }}"
                                        class="rounded-full border border-panemu-line bg-white/95 px-2 py-0.5 text-[10px] font-semibold text-panemu-ink shadow-sm transition hover:border-panemu-green hover:text-panemu-green"
                                    >
                                        Ganti
                                    </button>
                                    <button
                                        type="button"
                                        data-cancel-replace-btn="{{ $image->id }}"
                                        class="hidden rounded-full border border-amber-300 bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800 shadow-sm"
                                    >
                                        Batal
                                    </button>
                                    <button
                                        type="button"
                                        data-set-primary-btn="{{ $image->id }}"
                                        class="rounded-full border border-panemu-line bg-white/95 px-2 py-0.5 text-[10px] font-semibold text-panemu-ink shadow-sm transition hover:border-panemu-green hover:text-panemu-green {{ $isPrimary ? 'hidden' : '' }}"
                                    >
                                        Jadikan Utama
                                    </button>
                                </div>

                                <div
                                    data-removed-overlay="{{ $image->id }}"
                                    class="absolute inset-0 flex flex-col items-center justify-center gap-1.5 bg-slate-900/55 p-2 text-center {{ $isMarkedRemoved ? '' : 'hidden' }}"
                                >
                                    <span class="text-[11px] font-semibold text-white">Akan dihapus</span>
                                    <button
                                        type="button"
                                        data-undo-remove-btn="{{ $image->id }}"
                                        class="rounded-full bg-white px-2.5 py-1 text-[10px] font-semibold text-panemu-ink shadow-sm hover:bg-panemu-green-soft"
                                    >
                                        Batalkan
                                    </button>
                                </div>
                            @endunless
                        </div>
                    @endforeach

                    <div id="new-photo-previews" class="contents" aria-live="polite"></div>

                    @unless ($isBlockedStatus)
                        <label
                            for="new-images-input"
                            id="add-photo-tile"
                            class="flex h-28 cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-dashed border-panemu-outline bg-panemu-surface p-2 text-center transition hover:border-panemu-green hover:bg-panemu-green-soft/40 focus-within:ring-2 focus-within:ring-panemu-green"
                        >
                            <x-ui.icon name="add_photo_alternate" class="h-6 w-6 text-panemu-green" />
                            <span class="text-xs font-semibold text-panemu-green">Tambah Foto Baru</span>
                            <span class="text-[11px] text-panemu-muted">JPG/PNG/WebP</span>
                            <input
                                id="new-images-input"
                                name="new_images[]"
                                type="file"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                multiple
                                class="sr-only"
                            >
                        </label>
                    @endunless
                </div>

                <p id="photo-client-error" class="hidden text-xs font-medium text-red-600" role="alert"></p>
                @error('images') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                @error('new_images') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                @error('new_images.*') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                @error('replace_images.*') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
            </section>

            {{-- 2. BASIC INFORMATION --}}
            <section class="space-y-4 rounded-2xl border border-panemu-line bg-white p-5 shadow-sm sm:p-6" aria-labelledby="edit-info-heading">
                <div class="border-b border-panemu-line pb-3">
                    <h2 id="edit-info-heading" class="font-display text-lg text-panemu-ink">2. Informasi Dasar Produk</h2>
                    <p class="mt-1 text-sm text-panemu-muted">Kolom terisi otomatis sesuai data produk Anda saat ini.</p>
                </div>

                <div class="space-y-4">
                    <div>
                        <label for="edit-name" class="mb-1 block text-sm font-semibold text-panemu-ink">Nama Produk <span class="text-panemu-accent">*</span></label>
                        <input
                            id="edit-name"
                            name="name"
                            type="text"
                            maxlength="255"
                            required
                            @disabled($isBlockedStatus)
                            value="{{ old('name', $product->name) }}"
                            class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-2.5 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                        @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="edit-category" class="mb-1 block text-sm font-semibold text-panemu-ink">Kategori <span class="text-panemu-accent">*</span></label>
                        <select
                            id="edit-category"
                            name="category_id"
                            required
                            @disabled($isBlockedStatus)
                            class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-2.5 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            @if ($product->category && ! $categories->contains('id', $product->category_id))
                                <option value="{{ $product->category_id }}" disabled @selected((string) $selectedCategoryId === (string) $product->category_id)>
                                    {{ $product->category->name }} (Nonaktif — pilih kategori aktif)
                                </option>
                            @endif
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) $selectedCategoryId === (string) $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="edit-description" class="mb-1 block text-sm font-semibold text-panemu-ink">Deskripsi Produk <span class="text-panemu-accent">*</span></label>
                        <textarea
                            id="edit-description"
                            name="description"
                            rows="4"
                            maxlength="5000"
                            required
                            @disabled($isBlockedStatus)
                            class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-2.5 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20 disabled:cursor-not-allowed disabled:opacity-60"
                        >{{ old('description', $product->description) }}</textarea>
                        @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- 3. PRICING, UNIT & STOCK --}}
            <section class="space-y-4 rounded-2xl border border-panemu-line bg-white p-5 shadow-sm sm:p-6" aria-labelledby="edit-inventory-heading">
                <div class="border-b border-panemu-line pb-3">
                    <h2 id="edit-inventory-heading" class="font-display text-lg text-panemu-ink">3. Harga, Satuan &amp; Stok</h2>
                    <p class="mt-1 text-sm text-panemu-muted">Harga grosir opsional berlaku mulai jumlah minimum yang ditentukan dan harus lebih rendah dari harga satuan.</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="edit-price" class="mb-1 block text-sm font-semibold text-panemu-ink">Harga per Satuan <span class="text-panemu-accent">*</span></label>
                        <div class="relative">
                            <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-xs font-semibold text-panemu-muted">Rp</span>
                            <input
                                id="edit-price"
                                name="price_idr"
                                type="number"
                                data-number-format="integer"
                                min="1"
                                step="1"
                                required
                                @disabled($isBlockedStatus)
                                value="{{ old('price_idr', $product->price_idr) }}"
                                class="w-full rounded-xl border border-panemu-outline bg-panemu-surface py-2.5 pl-10 pr-16 text-sm font-semibold text-panemu-ink tabular-nums focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                            <span id="unit-suffix" class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-xs text-panemu-muted">/ {{ $selectedUnitCode }}</span>
                        </div>
                        @error('price_idr') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="edit-unit" class="mb-1 block text-sm font-semibold text-panemu-ink">Satuan <span class="text-panemu-accent">*</span></label>
                        <select
                            id="edit-unit"
                            name="unit_code"
                            required
                            @disabled($isBlockedStatus)
                            class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-2.5 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            @foreach ($unitCodes as $unitCode)
                                <option value="{{ $unitCode }}" @selected($selectedUnitCode === $unitCode)>
                                    {{ $unitLabels[$unitCode] ?? $unitCode }}
                                </option>
                            @endforeach
                        </select>
                        @error('unit_code') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="edit-stock" class="mb-1 block text-sm font-semibold text-panemu-ink">Stok Tersedia <span class="text-panemu-accent">*</span></label>
                        <input
                            id="edit-stock"
                            name="stock_quantity"
                            type="number"
                            data-number-format="decimal"
                            min="0"
                            step="0.001"
                            required
                            @disabled($isBlockedStatus)
                            value="{{ $stockValue }}"
                            class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-2.5 text-sm text-panemu-ink tabular-nums focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                        <p id="stock-helper-text" class="mt-1 text-xs text-panemu-muted">Isi 0 jika stok habis sementara.</p>
                        @error('stock_quantity') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="edit-moq" class="mb-1 block text-sm font-semibold text-panemu-ink">Min. Pembelian (MOQ) <span class="text-panemu-accent">*</span></label>
                        <input
                            id="edit-moq"
                            name="minimum_purchase_quantity"
                            type="number"
                            data-number-format="decimal"
                            min="0.001"
                            step="0.001"
                            required
                            @disabled($isBlockedStatus)
                            value="{{ $moqValue }}"
                            class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-2.5 text-sm text-panemu-ink tabular-nums focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                        @error('minimum_purchase_quantity') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="edit-wholesale-price" class="mb-1 block text-sm font-semibold text-panemu-ink">Harga Grosir (opsional)</label>
                        <input
                            id="edit-wholesale-price"
                            name="wholesale_price_idr"
                            type="number"
                            data-number-format="integer"
                            min="1"
                            step="1"
                            @disabled($isBlockedStatus)
                            value="{{ $wholesalePriceValue }}"
                            placeholder="Kosongkan jika tidak tersedia"
                            class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3 py-2.5 text-sm text-panemu-ink tabular-nums focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                        @error('wholesale_price_idr') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="edit-wholesale-minimum" class="mb-1 block text-sm font-semibold text-panemu-ink">Min. Pembelian Grosir</label>
                        <input
                            id="edit-wholesale-minimum"
                            name="wholesale_minimum_quantity"
                            type="number"
                            data-number-format="decimal"
                            min="0.001"
                            step="0.001"
                            @disabled($isBlockedStatus)
                            value="{{ $wholesaleMinimumValue }}"
                            placeholder="Contoh: 10"
                            class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3 py-2.5 text-sm text-panemu-ink tabular-nums focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                        <p class="mt-1 text-xs text-panemu-muted">Isi bersama harga grosir. Jumlah harus di atas MOQ biasa dan tidak melebihi stok.</p>
                        @error('wholesale_minimum_quantity') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            {{-- 4. SELLER PROFILE & LOCATION SUMMARY --}}
            <section class="space-y-4 rounded-2xl border border-panemu-line bg-white p-5 shadow-sm sm:p-6" aria-labelledby="edit-seller-heading">
                <div class="border-b border-panemu-line pb-3">
                    <h2 id="edit-seller-heading" class="font-display text-lg text-panemu-ink">4. Lokasi &amp; Informasi Penjual</h2>
                    <p class="mt-1 text-sm text-panemu-muted">Informasi lokasi mengikuti profil {{ $sellerType === 'farmer' ? 'usaha tani' : 'toko reseller' }} Anda.</p>
                </div>

                <dl class="grid gap-3 rounded-xl border border-panemu-line bg-panemu-surface p-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-semibold text-panemu-muted">{{ $sellerType === 'farmer' ? 'Nama Usaha Tani' : 'Nama Toko Reseller' }}</dt>
                        <dd class="mt-0.5 font-semibold text-panemu-ink">{{ $sellerName }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-panemu-muted">Nomor Telepon / WhatsApp</dt>
                        <dd class="mt-0.5 font-semibold text-panemu-ink tabular-nums">{{ $profile->phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-panemu-muted">Wilayah</dt>
                        <dd class="mt-0.5 text-panemu-ink">{{ $sellerLocation ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-panemu-muted">Alamat</dt>
                        <dd class="mt-0.5 text-panemu-ink">
                            {{ collect([$profile->address, $profile->village, $profile->district])->filter()->implode(', ') ?: '—' }}
                        </dd>
                    </div>
                </dl>

                <p class="flex items-start gap-2 text-xs leading-5 text-panemu-muted">
                    <x-ui.icon name="info" class="mt-0.5 h-4 w-4 shrink-0 text-panemu-green" />
                    <span>Pengaturan pengiriman (ambil di lahan/gudang atau kirim lewat kurir) dikoordinasikan langsung dengan pembeli melalui fitur chat.</span>
                </p>
            </section>
        </form>

        {{-- RIGHT STICKY STATUS, EXPIRATION & ACTIONS (4 cols) --}}
        <aside class="space-y-5 lg:sticky lg:top-24 lg:col-span-4">
            <section class="space-y-4 rounded-2xl border border-panemu-line bg-white p-5 shadow-sm" aria-labelledby="status-card-heading">
                <div class="flex items-center justify-between gap-2 border-b border-panemu-line pb-3">
                    <h2 id="status-card-heading" class="font-display text-base text-panemu-ink">Status &amp; Masa Tayang</h2>
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusMeta['badgeClass'] }}">
                        {{ $statusMeta['label'] }}
                    </span>
                </div>

                <div class="space-y-2 rounded-xl border border-panemu-line bg-panemu-surface p-3.5 text-sm tabular-nums">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-panemu-muted">Tanggal Terbit</span>
                        <strong class="text-panemu-ink">
                            {{ $product->published_at ? $product->published_at->format('d M Y') : 'Belum tayang' }}
                        </strong>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-panemu-muted">Berakhir Saat Ini</span>
                        <strong class="text-panemu-ink">
                            {{ $product->expires_at ? $product->expires_at->format('d M Y') : '—' }}
                        </strong>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-panemu-muted">Sisa Masa Aktif</span>
                        <strong class="{{ $statusMeta['remainingClass'] }}">{{ $statusMeta['remainingText'] }}</strong>
                    </div>
                </div>

                @if ($isPublished && ! $stockHasMinimum)
                    <div class="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs leading-5 text-amber-900">
                        <x-ui.icon name="warning" class="mt-0.5 h-4 w-4 shrink-0 text-amber-700" />
                        <span>Stok saat ini di bawah minimum pembelian, sehingga produk belum tampil di katalog marketplace.</span>
                    </div>
                @endif

                {{-- Policy notice --}}
                <div class="flex items-start gap-2 rounded-xl border border-panemu-accent/25 bg-panemu-accent-soft p-3.5 text-xs leading-5 text-panemu-ink">
                    <x-ui.icon name="info" class="mt-0.5 h-4 w-4 shrink-0 text-panemu-accent" />
                    @if ($isRejected)
                        <p><strong>Perlu Diperbaiki:</strong> Setelah Anda menyimpan perubahan, produk ini akan dikirim ulang ke status <strong>Menunggu persetujuan</strong> admin.</p>
                    @elseif ($isPendingReview)
                        <p><strong>Menunggu Tinjauan:</strong> Masa tayang 7 hari baru dimulai saat produk disetujui oleh admin, bukan saat formulir disimpan.</p>
                    @else
                        <p><strong>Catatan Penting:</strong> Mengubah harga, stok, foto, atau deskripsi <strong>tidak mereset</strong> masa tayang aktif 7 hari produk ini.</p>
                    @endif
                </div>

                {{-- EXPIRED REPUBLISH BLOCK (Separate non-nested form, visible only when published & expired) --}}
                @if ($isExpired)
                    <form
                        id="republish-product-form"
                        method="POST"
                        action="{{ route('seller.products.republish', $product) }}"
                        class="space-y-3 rounded-xl border border-panemu-outline bg-panemu-surface p-4"
                    >
                        @csrf
                        <div class="flex items-center gap-2 text-panemu-accent">
                            <x-ui.icon name="event_busy" class="h-[18px] w-[18px] shrink-0" />
                            <h3 class="font-display text-sm text-panemu-ink">Masa Tayang Kedaluwarsa</h3>
                        </div>
                        <p class="text-xs leading-5 text-panemu-muted">
                            Menyimpan perubahan tidak otomatis mengaktifkan produk kedaluwarsa. Konfirmasi ulang stok &amp; kualitas untuk menayangkan ulang selama 7 hari:
                        </p>

                        @unless ($stockHasMinimum)
                            <p class="rounded-lg border border-amber-200 bg-amber-50 p-2.5 text-[11px] leading-4 text-amber-900">
                                Perbarui dan simpan stok minimal {{ $moqValue }} {{ $product->unit_code }} sebelum mempublikasikan ulang produk.
                            </p>
                        @endunless

                        <label class="flex cursor-pointer items-start gap-2 text-xs text-panemu-ink">
                            <input
                                id="chk-stock"
                                name="confirm_stock"
                                type="checkbox"
                                value="1"
                                @checked(old('confirm_stock'))
                                @disabled(! $stockHasMinimum)
                                class="mt-0.5 rounded border-panemu-outline text-panemu-green focus:ring-panemu-green"
                            >
                            <span>Stok panen yang tercantum benar-benar tersedia.</span>
                        </label>
                        @error('confirm_stock') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                        <label class="flex cursor-pointer items-start gap-2 text-xs text-panemu-ink">
                            <input
                                id="chk-quality"
                                name="confirm_quality"
                                type="checkbox"
                                value="1"
                                @checked(old('confirm_quality'))
                                @disabled(! $stockHasMinimum)
                                class="mt-0.5 rounded border-panemu-outline text-panemu-green focus:ring-panemu-green"
                            >
                            <span>Kualitas komoditas masih segar &amp; layak kirim.</span>
                        </label>
                        @error('confirm_quality') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                        @error('republish') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

                        <button
                            type="submit"
                            id="btn-republish"
                            disabled
                            class="w-full rounded-xl bg-panemu-green px-4 py-2.5 text-xs font-semibold text-white opacity-50 cursor-not-allowed transition hover:bg-panemu-green-dark disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Publikasikan Ulang Produk
                        </button>
                    </form>
                @endif

                {{-- FORM ACTIONS --}}
                <div class="space-y-2.5 border-t border-panemu-line pt-3">
                    <button
                        type="button"
                        id="open-confirm-modal-btn"
                        @disabled($isBlockedStatus)
                        class="flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <x-ui.icon name="save" class="h-[18px] w-[18px]" />
                        <span>Simpan Perubahan</span>
                    </button>

                    <div class="grid grid-cols-2 gap-2.5">
                        <a
                            href="{{ route('seller.products.index', ['seller_type' => $sellerType]) }}"
                            class="flex min-h-10 items-center justify-center rounded-xl border border-panemu-outline bg-white px-3 py-2 text-center text-xs font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green"
                        >
                            Batal
                        </a>
                        <button
                            type="button"
                            id="open-preview-modal-btn"
                            class="flex min-h-10 items-center justify-center gap-1.5 rounded-xl border border-panemu-outline bg-white px-3 py-2 text-xs font-semibold text-panemu-green transition hover:border-panemu-green hover:bg-panemu-green-soft/40"
                        >
                            <x-ui.icon name="visibility" class="h-4 w-4" />
                            <span>Preview Produk</span>
                        </button>
                    </div>
                </div>
            </section>
        </aside>
    </div>

    {{-- CONFIRMATION MODAL BEFORE SAVING --}}
    <div
        id="confirm-save-modal"
        class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="confirm-modal-title"
    >
        <div class="w-full max-w-md space-y-4 rounded-2xl border border-panemu-line bg-white p-6 shadow-xl">
            <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-panemu-green-soft text-panemu-green">
                    <x-ui.icon name="save" class="h-5 w-5" />
                </span>
                <div>
                    <h3 id="confirm-modal-title" class="font-display text-base text-panemu-ink">Konfirmasi Simpan Perubahan</h3>
                    <p class="text-xs text-panemu-muted">Perubahan produk akan disimpan ke katalog Anda</p>
                </div>
            </div>
            <p class="text-sm leading-6 text-panemu-muted">
                Perubahan pada <strong id="confirm-product-name" class="text-panemu-ink">{{ $product->name }}</strong> akan diperbarui.
                @if ($isRejected)
                    Produk akan dikirim ulang ke status Menunggu persetujuan admin.
                @elseif ($isPublished)
                    Masa tayang aktif 7 hari tetap mengikuti tanggal berakhir saat ini.
                @endif
            </p>
            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button
                    type="button"
                    id="cancel-confirm-modal-btn"
                    class="rounded-xl border border-panemu-outline px-4 py-2 text-xs font-semibold text-panemu-ink transition hover:border-panemu-green"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    form="edit-product-form"
                    id="confirm-save-submit-btn"
                    class="rounded-xl bg-panemu-green px-4 py-2 text-xs font-semibold text-white transition hover:bg-panemu-green-dark"
                >
                    Ya, Simpan Perubahan
                </button>
            </div>
        </div>
    </div>

    {{-- LIVE PRODUCT CARD PREVIEW MODAL --}}
    <div
        id="preview-product-modal"
        class="hidden fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="preview-modal-title"
    >
        <div class="my-8 w-full max-w-md space-y-4 rounded-2xl border border-panemu-line bg-white p-5 shadow-xl sm:p-6">
            <div class="flex items-center justify-between gap-3 border-b border-panemu-line pb-3">
                <div>
                    <h3 id="preview-modal-title" class="font-display text-base text-panemu-ink">Pratinjau Tampilan Marketplace</h3>
                    <p class="text-xs text-panemu-muted">Gambaran kartu produk sesuai data formulir saat ini</p>
                </div>
                <button
                    type="button"
                    id="close-preview-modal-btn"
                    class="rounded-lg p-1.5 text-panemu-muted transition hover:bg-panemu-surface hover:text-panemu-ink"
                    aria-label="Tutup pratinjau"
                >
                    <x-ui.icon name="close" class="h-5 w-5" />
                </button>
            </div>

            <article class="flex flex-col overflow-hidden rounded-xl border border-panemu-line bg-white shadow-sm">
                <div class="relative aspect-[4/3] overflow-hidden bg-panemu-surface-alt">
                    <img id="preview-card-img" src="" alt="Pratinjau produk" class="hidden h-full w-full object-cover">
                    <div id="preview-card-empty" class="flex h-full flex-col items-center justify-center gap-1.5 text-panemu-green/60">
                        <x-ui.icon name="eco" class="h-9 w-9" />
                        <span class="text-xs font-medium text-panemu-muted">Belum ada foto produk</span>
                    </div>
                    <span id="preview-moq-badge" class="hidden absolute left-2.5 top-2.5 rounded bg-panemu-wholesale px-2 py-0.5 text-[10px] font-bold text-white shadow-sm"></span>
                </div>

                <div class="flex flex-1 flex-col p-3.5">
                    <p id="preview-card-category" class="text-xs font-semibold text-panemu-green"></p>
                    <h4 id="preview-card-name" class="mt-1 line-clamp-2 font-semibold leading-6 text-panemu-ink"></h4>
                    <p class="mt-2 font-display text-lg font-bold text-panemu-green tabular-nums">
                        <span id="preview-card-price"></span>
                        <span id="preview-card-unit" class="font-sans text-sm font-medium text-panemu-muted"></span>
                    </p>
                    <div class="mt-3 space-y-1.5 rounded-lg border border-panemu-line bg-panemu-surface p-2.5 text-xs tabular-nums">
                        <p class="flex justify-between gap-2">
                            <span class="text-panemu-muted">Min. pembelian:</span>
                            <span id="preview-card-moq" class="font-semibold text-panemu-ink"></span>
                        </p>
                        <p class="flex justify-between gap-2">
                            <span class="text-panemu-muted">Stok tersedia:</span>
                            <span id="preview-card-stock" class="font-semibold text-panemu-green"></span>
                        </p>
                    </div>
                    <div class="mt-3 space-y-1 border-t border-panemu-line pt-3 text-xs">
                        <p class="flex items-center gap-1 truncate font-medium text-panemu-ink">
                            <x-ui.icon name="storefront" class="h-3.5 w-3.5 shrink-0 text-panemu-green" />
                            <span class="truncate">{{ $sellerName }}</span>
                        </p>
                        <p class="flex items-center gap-1 truncate text-panemu-muted">
                            <x-ui.icon name="location_on" class="h-3.5 w-3.5 shrink-0" />
                            <span class="truncate">{{ $sellerLocation ?: 'Lokasi penjual' }}</span>
                        </p>
                    </div>
                </div>
            </article>

            <div class="rounded-xl border border-panemu-line bg-panemu-surface p-3">
                <p class="text-xs font-semibold text-panemu-ink">Deskripsi Produk</p>
                <p id="preview-card-desc" class="mt-1 whitespace-pre-line break-words text-xs leading-5 text-panemu-muted"></p>
            </div>

            <div class="flex justify-end">
                <button
                    type="button"
                    id="close-preview-footer-btn"
                    class="rounded-xl border border-panemu-outline px-4 py-2 text-xs font-semibold text-panemu-ink transition hover:border-panemu-green"
                >
                    Tutup Pratinjau
                </button>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const MAX_PHOTOS = 6;
            const MAX_FILE_BYTES = 5 * 1024 * 1024;

            const editForm = document.getElementById('edit-product-form');
            const primaryInput = document.getElementById('primary-image-id');
            const imageCountEl = document.getElementById('edit-image-count');
            const photoClientError = document.getElementById('photo-client-error');
            const newImagesInput = document.getElementById('new-images-input');
            const newPhotoPreviews = document.getElementById('new-photo-previews');
            const addPhotoTile = document.getElementById('add-photo-tile');

            const unitSelect = document.getElementById('edit-unit');
            const unitSuffix = document.getElementById('unit-suffix');
            const stockInput = document.getElementById('edit-stock');
            const moqInput = document.getElementById('edit-moq');
            const stockHelperText = document.getElementById('stock-helper-text');

            const confirmModal = document.getElementById('confirm-save-modal');
            const openConfirmBtn = document.getElementById('open-confirm-modal-btn');
            const cancelConfirmBtn = document.getElementById('cancel-confirm-modal-btn');
            const confirmProductName = document.getElementById('confirm-product-name');

            const previewModal = document.getElementById('preview-product-modal');
            const openPreviewBtn = document.getElementById('open-preview-modal-btn');
            const closePreviewBtn = document.getElementById('close-preview-modal-btn');
            const closePreviewFooterBtn = document.getElementById('close-preview-footer-btn');

            const chkStock = document.getElementById('chk-stock');
            const chkQuality = document.getElementById('chk-quality');
            const btnRepublish = document.getElementById('btn-republish');

            const newFilesTransfer = typeof DataTransfer !== 'undefined' ? new DataTransfer() : null;
            const newPreviewUrls = new Map();
            const replacePreviewUrls = new Map();

            function showPhotoError(message) {
                if (!photoClientError) return;
                if (!message) {
                    photoClientError.textContent = '';
                    photoClientError.classList.add('hidden');
                    return;
                }
                photoClientError.textContent = message;
                photoClientError.classList.remove('hidden');
            }

            function getActiveExistingCards() {
                return Array.from(document.querySelectorAll('[data-existing-photo-card]')).filter((card) => {
                    const id = card.getAttribute('data-existing-photo-card');
                    const checkbox = card.querySelector(`[data-remove-checkbox="${id}"]`);
                    return checkbox ? !checkbox.checked : true;
                });
            }

            function getNewFilesCount() {
                return newFilesTransfer ? newFilesTransfer.files.length : (newImagesInput?.files?.length || 0);
            }

            function getTotalActivePhotos() {
                return getActiveExistingCards().length + getNewFilesCount();
            }

            function syncPrimaryBadgeUI() {
                const activeCards = getActiveExistingCards();
                let currentPrimaryId = primaryInput ? primaryInput.value : '';

                const primaryStillActive = activeCards.some(
                    (card) => card.getAttribute('data-existing-photo-card') === currentPrimaryId
                );

                if (!primaryStillActive) {
                    currentPrimaryId = activeCards.length > 0
                        ? activeCards[0].getAttribute('data-existing-photo-card')
                        : '';
                    if (primaryInput) primaryInput.value = currentPrimaryId;
                }

                document.querySelectorAll('[data-existing-photo-card]').forEach((card) => {
                    const id = card.getAttribute('data-existing-photo-card');
                    const checkbox = card.querySelector(`[data-remove-checkbox="${id}"]`);
                    const isRemoved = checkbox ? checkbox.checked : false;
                    const isPrimary = !isRemoved && id === currentPrimaryId;

                    card.classList.toggle('border-2', isPrimary);
                    card.classList.toggle('border-panemu-green', isPrimary);
                    card.classList.toggle('border', !isPrimary);
                    card.classList.toggle('border-panemu-line', !isPrimary);

                    const badge = card.querySelector(`[data-primary-badge="${id}"]`);
                    const setPrimaryBtn = card.querySelector(`[data-set-primary-btn="${id}"]`);
                    if (badge) badge.classList.toggle('hidden', !isPrimary);
                    if (setPrimaryBtn) setPrimaryBtn.classList.toggle('hidden', isPrimary || isRemoved);
                });
            }

            function updatePhotoCounterUI() {
                const total = getTotalActivePhotos();
                if (imageCountEl) {
                    imageCountEl.textContent = `${total} / ${MAX_PHOTOS} Foto`;
                }
                if (addPhotoTile) {
                    addPhotoTile.classList.toggle('hidden', total >= MAX_PHOTOS);
                }
                syncPrimaryBadgeUI();
            }

            function renderNewPhotoPreviews() {
                if (!newPhotoPreviews || !newImagesInput) return;

                newPreviewUrls.forEach((url) => URL.revokeObjectURL(url));
                newPreviewUrls.clear();
                newPhotoPreviews.replaceChildren();

                const files = Array.from(newImagesInput.files || []);
                const noExistingActive = getActiveExistingCards().length === 0;

                files.forEach((file, index) => {
                    const card = document.createElement('div');
                    card.className = 'relative overflow-hidden rounded-xl border border-panemu-line bg-panemu-surface';

                    const img = document.createElement('img');
                    const url = URL.createObjectURL(file);
                    newPreviewUrls.set(index, url);
                    img.src = url;
                    img.alt = `Foto baru ${index + 1}`;
                    img.className = 'h-28 w-full object-cover';

                    const badge = document.createElement('span');
                    badge.className = 'absolute left-2 top-2 rounded-full bg-panemu-green px-2 py-0.5 text-[10px] font-semibold text-white';
                    badge.textContent = noExistingActive && index === 0 ? 'Foto Utama' : 'Foto Baru';

                    const removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.className = 'absolute right-2 top-2 flex h-6 w-6 items-center justify-center rounded-full bg-panemu-secondary/80 text-white transition hover:bg-rose-600';
                    removeBtn.setAttribute('aria-label', `Hapus foto baru ${file.name}`);
                    removeBtn.textContent = '×';
                    removeBtn.addEventListener('click', () => {
                        if (!newFilesTransfer) return;
                        const updated = new DataTransfer();
                        Array.from(newFilesTransfer.files).forEach((f, i) => {
                            if (i !== index) updated.items.add(f);
                        });
                        newFilesTransfer.items.clear();
                        Array.from(updated.files).forEach((f) => newFilesTransfer.items.add(f));
                        newImagesInput.files = newFilesTransfer.files;
                        showPhotoError('');
                        renderNewPhotoPreviews();
                        updatePhotoCounterUI();
                    });

                    const caption = document.createElement('p');
                    caption.className = 'truncate bg-white/95 px-2 py-1 text-[10px] text-panemu-muted';
                    caption.textContent = file.name;

                    card.append(img, badge, removeBtn, caption);
                    newPhotoPreviews.append(card);
                });
            }

            document.querySelectorAll('[data-existing-photo-card]').forEach((card) => {
                const id = card.getAttribute('data-existing-photo-card');
                const img = card.querySelector('img');
                const checkbox = card.querySelector(`[data-remove-checkbox="${id}"]`);
                const removeBtn = card.querySelector(`[data-remove-btn="${id}"]`);
                const undoRemoveBtn = card.querySelector(`[data-undo-remove-btn="${id}"]`);
                const overlay = card.querySelector(`[data-removed-overlay="${id}"]`);
                const actions = card.querySelector(`[data-photo-actions="${id}"]`);
                const replaceBtn = card.querySelector(`[data-replace-btn="${id}"]`);
                const cancelReplaceBtn = card.querySelector(`[data-cancel-replace-btn="${id}"]`);
                const replaceInput = card.querySelector(`[data-replace-input="${id}"]`);
                const replacedBadge = card.querySelector(`[data-replaced-badge="${id}"]`);
                const setPrimaryBtn = card.querySelector(`[data-set-primary-btn="${id}"]`);

                if (setPrimaryBtn) {
                    setPrimaryBtn.addEventListener('click', () => {
                        if (primaryInput) primaryInput.value = id;
                        showPhotoError('');
                        syncPrimaryBadgeUI();
                    });
                }

                if (removeBtn && checkbox) {
                    removeBtn.addEventListener('click', () => {
                        if (getTotalActivePhotos() <= 1) {
                            showPhotoError('Produk harus memiliki minimal 1 foto. Tambahkan foto baru terlebih dahulu sebelum menghapus foto ini.');
                            return;
                        }
                        showPhotoError('');
                        checkbox.checked = true;
                        if (img) img.classList.add('opacity-35', 'grayscale');
                        if (overlay) overlay.classList.remove('hidden');
                        if (actions) actions.classList.add('hidden');
                        removeBtn.classList.add('hidden');
                        updatePhotoCounterUI();
                    });
                }

                if (undoRemoveBtn && checkbox) {
                    undoRemoveBtn.addEventListener('click', () => {
                        if (getTotalActivePhotos() >= MAX_PHOTOS) {
                            showPhotoError(`Jumlah foto sudah mencapai batas maksimal ${MAX_PHOTOS} foto.`);
                            return;
                        }
                        showPhotoError('');
                        checkbox.checked = false;
                        if (img) img.classList.remove('opacity-35', 'grayscale');
                        if (overlay) overlay.classList.add('hidden');
                        if (actions) actions.classList.remove('hidden');
                        if (removeBtn) removeBtn.classList.remove('hidden');
                        updatePhotoCounterUI();
                    });
                }

                if (replaceBtn && replaceInput) {
                    replaceBtn.addEventListener('click', () => replaceInput.click());

                    replaceInput.addEventListener('change', () => {
                        const file = replaceInput.files && replaceInput.files[0];
                        if (!file) return;

                        if (file.size > MAX_FILE_BYTES) {
                            replaceInput.value = '';
                            showPhotoError(`Ukuran file "${file.name}" melebihi batas 5 MB.`);
                            return;
                        }

                        showPhotoError('');
                        if (replacePreviewUrls.has(id)) {
                            URL.revokeObjectURL(replacePreviewUrls.get(id));
                        }
                        const previewUrl = URL.createObjectURL(file);
                        replacePreviewUrls.set(id, previewUrl);
                        if (img) img.src = previewUrl;
                        card.setAttribute('data-photo-url', previewUrl);
                        if (replacedBadge) replacedBadge.classList.remove('hidden');
                        if (cancelReplaceBtn) cancelReplaceBtn.classList.remove('hidden');
                    });
                }

                if (cancelReplaceBtn && replaceInput) {
                    cancelReplaceBtn.addEventListener('click', () => {
                        replaceInput.value = '';
                        if (replacePreviewUrls.has(id)) {
                            URL.revokeObjectURL(replacePreviewUrls.get(id));
                            replacePreviewUrls.delete(id);
                        }
                        if (img) {
                            const orig = img.getAttribute('data-original-src') || '';
                            img.src = orig;
                            card.setAttribute('data-photo-url', orig);
                        }
                        if (replacedBadge) replacedBadge.classList.add('hidden');
                        cancelReplaceBtn.classList.add('hidden');
                    });
                }
            });

            if (newImagesInput) {
                newImagesInput.addEventListener('change', () => {
                    const picked = Array.from(newImagesInput.files || []);
                    if (picked.length === 0) return;

                    let errorMsg = '';
                    if (newFilesTransfer) {
                        for (const file of picked) {
                            if (getTotalActivePhotos() >= MAX_PHOTOS) {
                                errorMsg = `Maksimal ${MAX_PHOTOS} foto per produk.`;
                                break;
                            }
                            if (file.size > MAX_FILE_BYTES) {
                                errorMsg = `File "${file.name}" melebihi ukuran maksimal 5 MB.`;
                                continue;
                            }
                            newFilesTransfer.items.add(file);
                        }
                        newImagesInput.files = newFilesTransfer.files;
                    }

                    showPhotoError(errorMsg);
                    renderNewPhotoPreviews();
                    updatePhotoCounterUI();
                });
            }

            function updateUnitAndStockHelper() {
                const unit = unitSelect ? unitSelect.value : 'kg';
                if (unitSuffix) unitSuffix.textContent = `/ ${unit}`;

                if (!stockHelperText || !stockInput || !moqInput) return;
                const stock = parseFloat(stockInput.value);
                const moq = parseFloat(moqInput.value);

                if (Number.isNaN(stock)) {
                    stockHelperText.textContent = 'Masukkan jumlah stok tersedia.';
                    stockHelperText.className = 'mt-1 text-xs text-panemu-muted';
                    return;
                }

                if (stock === 0) {
                    stockHelperText.textContent = 'Stok 0 — produk tidak tampil di marketplace hingga stok diisi kembali.';
                    stockHelperText.className = 'mt-1 text-xs text-panemu-accent';
                } else if (!Number.isNaN(moq) && moq > stock) {
                    stockHelperText.textContent = 'Minimum pembelian tidak boleh melebihi stok tersedia.';
                    stockHelperText.className = 'mt-1 text-xs text-red-600';
                } else {
                    stockHelperText.textContent = `Stok aman (${stock} ${unit}).`;
                    stockHelperText.className = 'mt-1 text-xs text-panemu-green';
                }
            }

            if (unitSelect) unitSelect.addEventListener('change', updateUnitAndStockHelper);
            if (stockInput) stockInput.addEventListener('input', updateUnitAndStockHelper);
            if (moqInput) moqInput.addEventListener('input', updateUnitAndStockHelper);

            function updateRepublishState() {
                if (!chkStock || !chkQuality || !btnRepublish) return;
                const ready = !chkStock.disabled && chkStock.checked && chkQuality.checked;
                btnRepublish.disabled = !ready;
                btnRepublish.classList.toggle('opacity-50', !ready);
                btnRepublish.classList.toggle('cursor-not-allowed', !ready);
            }

            if (chkStock) chkStock.addEventListener('change', updateRepublishState);
            if (chkQuality) chkQuality.addEventListener('change', updateRepublishState);

            function openConfirmModal() {
                if (!editForm || !confirmModal) return;
                if (getTotalActivePhotos() < 1) {
                    showPhotoError('Produk harus memiliki minimal 1 foto.');
                    document.getElementById('edit-photos-heading')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }
                if (!editForm.reportValidity()) {
                    return;
                }
                const stock = parseFloat(stockInput?.value || '0');
                const moq = parseFloat(moqInput?.value || '0');
                if (stock > 0 && moq > stock) {
                    moqInput?.focus();
                    updateUnitAndStockHelper();
                    return;
                }
                const nameInput = document.getElementById('edit-name');
                if (confirmProductName && nameInput) {
                    confirmProductName.textContent = nameInput.value.trim() || 'produk ini';
                }
                confirmModal.classList.remove('hidden');
            }

            function closeConfirmModal() {
                if (confirmModal) confirmModal.classList.add('hidden');
            }

            function formatNumberId(value) {
                const num = Number(value);
                if (!Number.isFinite(num)) return '0';
                return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 3 }).format(num);
            }

            function resolvePrimaryPreviewUrl() {
                const activeCards = getActiveExistingCards();
                const primaryId = primaryInput ? primaryInput.value : '';
                const matched = activeCards.find(
                    (card) => card.getAttribute('data-existing-photo-card') === primaryId
                ) || activeCards[0];

                if (matched) {
                    return matched.getAttribute('data-photo-url') || '';
                }
                if (newPreviewUrls.size > 0) {
                    return newPreviewUrls.get(0) || '';
                }
                return '';
            }

            function openPreviewModal() {
                if (!previewModal) return;

                const nameVal = document.getElementById('edit-name')?.value.trim() || 'Nama Produk';
                const catEl = document.getElementById('edit-category');
                const catVal = catEl && catEl.selectedIndex >= 0
                    ? catEl.options[catEl.selectedIndex].text.replace(/\s*\(Nonaktif.*\)$/, '')
                    : 'Kategori';
                const descVal = document.getElementById('edit-description')?.value.trim() || 'Belum ada deskripsi produk.';
                const priceVal = document.getElementById('edit-price')?.value || '0';
                const unitVal = unitSelect?.value || 'kg';
                const stockVal = stockInput?.value || '0';
                const moqVal = moqInput?.value || '1';

                const previewImg = document.getElementById('preview-card-img');
                const previewEmpty = document.getElementById('preview-card-empty');
                const primaryUrl = resolvePrimaryPreviewUrl();
                if (previewImg && previewEmpty) {
                    if (primaryUrl) {
                        previewImg.src = primaryUrl;
                        previewImg.classList.remove('hidden');
                        previewEmpty.classList.add('hidden');
                    } else {
                        previewImg.classList.add('hidden');
                        previewEmpty.classList.remove('hidden');
                    }
                }

                const moqBadge = document.getElementById('preview-moq-badge');
                if (moqBadge) {
                    if (parseFloat(moqVal) > 1) {
                        moqBadge.textContent = `Min. ${formatNumberId(moqVal)} ${unitVal}`;
                        moqBadge.classList.remove('hidden');
                    } else {
                        moqBadge.classList.add('hidden');
                    }
                }

                document.getElementById('preview-card-category').textContent = catVal;
                document.getElementById('preview-card-name').textContent = nameVal;
                document.getElementById('preview-card-price').textContent = `Rp ${formatNumberId(priceVal)}`;
                document.getElementById('preview-card-unit').textContent = `/${unitVal}`;
                document.getElementById('preview-card-moq').textContent = `${formatNumberId(moqVal)} ${unitVal}`;
                document.getElementById('preview-card-stock').textContent = `${formatNumberId(stockVal)} ${unitVal}`;
                document.getElementById('preview-card-desc').textContent = descVal;

                previewModal.classList.remove('hidden');
            }

            function closePreviewModal() {
                if (previewModal) previewModal.classList.add('hidden');
            }

            if (openConfirmBtn) openConfirmBtn.addEventListener('click', openConfirmModal);
            if (cancelConfirmBtn) cancelConfirmBtn.addEventListener('click', closeConfirmModal);
            if (confirmModal) {
                confirmModal.addEventListener('click', (e) => {
                    if (e.target === confirmModal) closeConfirmModal();
                });
            }

            if (openPreviewBtn) openPreviewBtn.addEventListener('click', openPreviewModal);
            if (closePreviewBtn) closePreviewBtn.addEventListener('click', closePreviewModal);
            if (closePreviewFooterBtn) closePreviewFooterBtn.addEventListener('click', closePreviewModal);
            if (previewModal) {
                previewModal.addEventListener('click', (e) => {
                    if (e.target === previewModal) closePreviewModal();
                });
            }

            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeConfirmModal();
                    closePreviewModal();
                }
            });

            updatePhotoCounterUI();
            updateUnitAndStockHelper();
            updateRepublishState();
        })();
    </script>
@endpush
