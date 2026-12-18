@extends('layouts.panel')

@php
    $sellerName = $sellerType === 'farmer' ? $profile?->farm_name : $profile?->store_name;
@endphp

@section('title', 'Tambah Produk — PANEMU')
@section('page_heading', 'Tambah Produk')
@section('page_subheading', 'Lengkapi informasi produk agar pembeli dapat memahami harga, stok, dan asal penjual.')

@section('content')
    @if ($errors->any())
        <x-ui.alert type="error" title="Produk belum berhasil dikirim." :messages="$errors->all()" />
    @endif

    @if (count($sellerTypes) > 1)
        <form method="GET" action="{{ route('seller.products.create') }}" class="flex flex-col gap-2 rounded-2xl border border-panemu-line bg-white p-4 sm:flex-row sm:items-center">
            <label for="seller_type_filter" class="text-sm font-semibold text-panemu-ink">Kelola sebagai</label>
            <select id="seller_type_filter" name="seller_type" onchange="this.form.submit()" class="w-full rounded-xl border border-panemu-outline bg-white px-3 py-2 text-sm sm:w-auto">
                @foreach ($sellerTypes as $type)
                    <option value="{{ $type }}" @selected($sellerType === $type)>{{ $type === 'farmer' ? 'Petani' : 'Reseller' }}</option>
                @endforeach
            </select>
        </form>
    @endif

    <div class="grid min-w-0 items-start gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(17rem,0.9fr)] lg:gap-6">
        <form id="product-form" method="POST" action="{{ route('seller.products.store') }}" enctype="multipart/form-data" class="min-w-0 space-y-5">
            @csrf
            <input type="hidden" name="seller_type" value="{{ $sellerType }}">

            <section class="space-y-4 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-6" aria-labelledby="product-photos-heading">
                <div class="flex items-start justify-between gap-3 border-b border-panemu-line pb-3">
                    <div>
                        <h2 id="product-photos-heading" class="font-display text-lg text-panemu-ink">1. Foto hasil panen <span class="text-panemu-accent">*</span></h2>
                        <p class="mt-1 text-sm text-panemu-muted">Unggah 1–6 foto asli. Foto pertama akan menjadi foto utama.</p>
                    </div>
                    <span id="image-count" class="shrink-0 rounded-full bg-panemu-green-soft px-2.5 py-1 text-xs font-semibold text-panemu-green">0 / 6 foto</span>
                </div>
                <p class="flex items-start gap-2 rounded-xl border border-panemu-line bg-panemu-surface p-3 text-xs leading-5 text-panemu-muted">
                    <x-ui.icon name="info" class="mt-0.5 h-4 w-4 shrink-0 text-panemu-green" />
                    <span>Format JPG, PNG, atau WebP, maksimal 5 MB per foto. Gunakan foto produk yang jelas dan sesuai dengan hasil panen yang ditawarkan.</span>
                </p>
                <label for="product-images" class="flex min-h-32 cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-panemu-outline bg-panemu-surface p-5 text-center transition hover:border-panemu-green hover:bg-panemu-green-soft/40 focus-within:ring-2 focus-within:ring-panemu-green">
                    <x-ui.icon name="add" class="h-7 w-7 text-panemu-green" />
                    <span class="mt-2 text-sm font-semibold text-panemu-green">Pilih foto hasil panen</span>
                    <span class="mt-1 text-xs text-panemu-muted">Pilih satu atau beberapa file dari perangkat</span>
                    <input id="product-images" name="images[]" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple required class="sr-only">
                </label>
                @error('images') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                @error('images.*') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                <div id="image-preview" class="grid grid-cols-2 gap-3 sm:grid-cols-3" aria-live="polite"></div>
            </section>

            <section class="space-y-4 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-6" aria-labelledby="product-info-heading">
                <div class="border-b border-panemu-line pb-3">
                    <h2 id="product-info-heading" class="font-display text-lg text-panemu-ink">2. Informasi dasar produk</h2>
                    <p class="mt-1 text-sm text-panemu-muted">Gunakan nama dan deskripsi yang jelas untuk menjelaskan produk yang dijual.</p>
                </div>

                <div>
                    <label for="name" class="mb-1 block text-sm font-semibold text-panemu-ink">Nama produk <span class="text-panemu-accent">*</span></label>
                    <input id="name" name="name" type="text" maxlength="255" required value="{{ old('name') }}" placeholder="Contoh: Tomat segar dari kebun" class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-3 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                    @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="category_id" class="mb-1 block text-sm font-semibold text-panemu-ink">Kategori <span class="text-panemu-accent">*</span></label>
                    <select id="category_id" name="category_id" required class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-3 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                        <option value="">Pilih kategori produk</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="description" class="mb-1 block text-sm font-semibold text-panemu-ink">Deskripsi produk <span class="text-panemu-accent">*</span></label>
                    <textarea id="description" name="description" rows="4" maxlength="5000" required placeholder="Jelaskan kondisi, cara pengemasan, atau informasi lain yang relevan untuk pembeli." class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-3 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">{{ old('description') }}</textarea>
                    @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </section>

            <section class="space-y-4 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-6" aria-labelledby="inventory-heading">
                <div class="border-b border-panemu-line pb-3">
                    <h2 id="inventory-heading" class="font-display text-lg text-panemu-ink">3. Harga, satuan, dan stok</h2>
                    <p class="mt-1 text-sm text-panemu-muted">Harga berlaku per satuan. Jumlah minimum tidak boleh melebihi stok tersedia.</p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="unit_code" class="mb-1 block text-sm font-semibold text-panemu-ink">Satuan <span class="text-panemu-accent">*</span></label>
                        <select id="unit_code" name="unit_code" required class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-3 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                            @foreach ($unitCodes as $unitCode)
                                <option value="{{ $unitCode }}" @selected(old('unit_code', 'kg') === $unitCode)>{{ $unitCode }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="price_idr" class="mb-1 block text-sm font-semibold text-panemu-ink">Harga per satuan (Rp) <span class="text-panemu-accent">*</span></label>
                        <input id="price_idr" name="price_idr" type="number" data-number-format="integer" min="1" step="1" required value="{{ old('price_idr') }}" placeholder="Contoh: 15000" class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-3 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                        @error('price_idr') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="stock_quantity" class="mb-1 block text-sm font-semibold text-panemu-ink">Stok tersedia <span class="text-panemu-accent">*</span></label>
                        <input id="stock_quantity" name="stock_quantity" type="number" data-number-format="decimal" min="0.001" step="0.001" required value="{{ old('stock_quantity') }}" placeholder="Contoh: 100" class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-3 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                        @error('stock_quantity') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="minimum_purchase_quantity" class="mb-1 block text-sm font-semibold text-panemu-ink">Minimum pembelian <span class="text-panemu-accent">*</span></label>
                        <input id="minimum_purchase_quantity" name="minimum_purchase_quantity" type="number" data-number-format="decimal" min="0.001" step="0.001" required value="{{ old('minimum_purchase_quantity', '1') }}" class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-3 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                        @error('minimum_purchase_quantity') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="wholesale_price_idr" class="mb-1 block text-sm font-semibold text-panemu-ink">Harga grosir (opsional)</label>
                        <input id="wholesale_price_idr" name="wholesale_price_idr" type="number" data-number-format="integer" min="1" step="1" value="{{ old('wholesale_price_idr') }}" placeholder="Kosongkan jika tidak tersedia" class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-3 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                        @error('wholesale_price_idr') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="wholesale_minimum_quantity" class="mb-1 block text-sm font-semibold text-panemu-ink">Minimum pembelian grosir</label>
                        <input id="wholesale_minimum_quantity" name="wholesale_minimum_quantity" type="number" data-number-format="decimal" min="0.001" step="0.001" value="{{ old('wholesale_minimum_quantity') }}" placeholder="Contoh: 10" class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-3 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                        <p class="mt-1 text-xs text-panemu-muted">Isi bersama harga grosir. Jumlah harus di atas minimum pembelian dan tidak melebihi stok.</p>
                        @error('wholesale_minimum_quantity') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </section>

            <section class="space-y-4 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-6" aria-labelledby="seller-info-heading">
                <div class="border-b border-panemu-line pb-3">
                    <h2 id="seller-info-heading" class="font-display text-lg text-panemu-ink">4. Profil dan lokasi penjual</h2>
                    <p class="mt-1 text-sm text-panemu-muted">Informasi ini membantu pembeli mengenali penjual dan lokasi produk.</p>
                </div>

                <div>
                    <label for="seller_name" class="mb-1 block text-sm font-semibold text-panemu-ink">{{ $sellerType === 'farmer' ? 'Nama usaha tani' : 'Nama toko reseller' }} <span class="text-panemu-accent">*</span></label>
                    <input id="seller_name" name="seller_name" type="text" maxlength="255" required value="{{ old('seller_name', $sellerName ?? $user->name) }}" class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-3 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                    @error('seller_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="phone" class="mb-1 block text-sm font-semibold text-panemu-ink">Nomor telepon penjual <span class="text-panemu-accent">*</span></label>
                    <input id="phone" name="phone" type="tel" inputmode="tel" maxlength="20" required value="{{ old('phone', $profile?->phone ?? $user->phone) }}" placeholder="+62 812 3456 7890" class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-3 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                    @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="province" class="mb-1 block text-sm font-semibold text-panemu-ink">Provinsi <span class="text-panemu-accent">*</span></label>
                        <input id="province" name="province" type="text" maxlength="100" required value="{{ old('province', $profile?->province) }}" class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-3 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                        @error('province') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="city" class="mb-1 block text-sm font-semibold text-panemu-ink">Kabupaten/kota <span class="text-panemu-accent">*</span></label>
                        <input id="city" name="city" type="text" maxlength="100" required value="{{ old('city', $profile?->city) }}" class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-3 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                        @error('city') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="district" class="mb-1 block text-sm font-semibold text-panemu-ink">Kecamatan <span class="font-normal text-panemu-muted">(opsional)</span></label>
                        <input id="district" name="district" type="text" maxlength="100" value="{{ old('district', $profile?->district) }}" class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-3 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                    </div>
                    <div>
                        <label for="village" class="mb-1 block text-sm font-semibold text-panemu-ink">Desa/kelurahan <span class="font-normal text-panemu-muted">(opsional)</span></label>
                        <input id="village" name="village" type="text" maxlength="100" value="{{ old('village', $profile?->village) }}" class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-3 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                    </div>
                </div>

                <div>
                    <label for="address" class="mb-1 block text-sm font-semibold text-panemu-ink">Alamat <span class="font-normal text-panemu-muted">(opsional)</span></label>
                    <textarea id="address" name="address" rows="2" maxlength="2000" class="w-full rounded-xl border border-panemu-outline bg-panemu-surface px-3.5 py-3 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">{{ old('address', $profile?->address) }}</textarea>
                </div>
            </section>

            @if ($categories->isEmpty())
                <p class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">Kategori produk belum tersedia. Hubungi administrator sebelum menambahkan produk.</p>
            @endif

            <button type="submit" @disabled($categories->isEmpty()) class="flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 lg:hidden">
                <x-ui.icon name="send" class="h-[18px] w-[18px]" />
                Kirim produk untuk ditinjau
            </button>
        </form>

        <aside class="space-y-5 lg:sticky lg:top-28">
            <section class="space-y-4 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="publication-policy-heading">
                <div class="flex items-center gap-3 border-b border-panemu-line pb-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-panemu-green-soft text-panemu-green">
                        <x-ui.icon name="verified" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 id="publication-policy-heading" class="font-display text-base text-panemu-ink">Kebijakan tayang</h2>
                        <p class="text-xs text-panemu-muted">Menjaga informasi produk tetap terkini</p>
                    </div>
                </div>

                <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-sm leading-5 text-amber-900">
                    Produk baru akan ditinjau admin terlebih dahulu. Produk belum tampil di marketplace sebelum disetujui.
                </div>

                <div class="rounded-xl bg-panemu-surface p-3.5 text-sm">
                    <p class="font-semibold text-panemu-ink">Masa tayang 7 hari</p>
                    <p class="mt-1 text-xs leading-5 text-panemu-muted">Masa tayang dimulai saat produk diterbitkan atau dipublikasikan ulang, bukan saat formulir dikirim.</p>
                </div>

                <p class="flex items-start gap-2 text-xs leading-5 text-panemu-muted">
                    <x-ui.icon name="info" class="mt-0.5 h-4 w-4 shrink-0 text-panemu-green" />
                    Pastikan informasi harga, stok, dan foto sesuai dengan produk yang tersedia.
                </p>

                @if ($categories->isEmpty())
                    <p class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">Produk belum dapat dikirim karena kategori belum tersedia.</p>
                @else
                    <button type="submit" form="product-form" class="hidden min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2 lg:flex">
                        <x-ui.icon name="send" class="h-[18px] w-[18px]" />
                        Kirim produk untuk ditinjau
                    </button>
                @endif
            </section>
        </aside>
    </div>

    @push('scripts')
        <script>
            const productImageInput = document.getElementById('product-images');
            const productImagePreview = document.getElementById('image-preview');
            const productImageCount = document.getElementById('image-count');
            let productImagePreviewUrls = [];

            if (productImageInput && productImagePreview && productImageCount) {
                productImageInput.addEventListener('change', () => {
                    productImagePreviewUrls.forEach((url) => URL.revokeObjectURL(url));
                    productImagePreviewUrls = [];
                    productImagePreview.replaceChildren();
                    const files = Array.from(productImageInput.files || []);
                    productImageCount.textContent = `${files.length} / 6 foto`;

                    files.slice(0, 6).forEach((file, index) => {
                        const card = document.createElement('div');
                        card.className = 'relative overflow-hidden rounded-xl border border-panemu-line bg-panemu-surface';

                        const image = document.createElement('img');
                        const previewUrl = URL.createObjectURL(file);
                        productImagePreviewUrls.push(previewUrl);
                        image.src = previewUrl;
                        image.alt = `Pratinjau foto ${index + 1}`;
                        image.className = 'h-28 w-full object-cover';

                        const caption = document.createElement('p');
                        caption.className = 'truncate px-2.5 py-2 text-xs text-panemu-muted';
                        caption.textContent = file.name;

                        card.append(image, caption);

                        if (index === 0) {
                            const badge = document.createElement('span');
                            badge.className = 'absolute left-2 top-2 rounded-full bg-panemu-green px-2 py-1 text-[10px] font-semibold text-white';
                            badge.textContent = 'Foto utama';
                            card.append(badge);
                        }

                        productImagePreview.append(card);
                    });
                });
            }
        </script>
    @endpush
@endsection
