@extends('layouts.panel')

@php
    $sellerLabels = ['farmer' => 'Petani', 'reseller' => 'Reseller'];
    $selectedType = old('seller_type', $selectedType);
    $selectedProfile = $profiles[$selectedType] ?? null;
    $selectedName = $selectedType === 'farmer' ? $selectedProfile?->farm_name : $selectedProfile?->store_name;
    $days = old('operating_days', $selectedProfile?->operating_days ?? []);
@endphp

@section('title', $inventorySummary ? 'Profil & Status Usaha — PANEMU' : 'Pendaftaran Penjual — PANEMU')
@section('page_heading', $inventorySummary ? 'Ringkasan usaha' : 'Daftar sebagai penjual')
@section('page_subheading', $inventorySummary ? 'Pantau produk dan stok yang sedang Anda tawarkan.' : 'Lengkapi profil usaha Anda untuk ditinjau oleh admin PANEMU.')

@section('content')
    @if (session('status'))
        <x-ui.alert type="success" :messages="[session('status')]" />
    @endif
    @if ($errors->any())
        <x-ui.alert type="error" title="Pengajuan belum berhasil." :messages="$errors->all()" />
    @endif

    @if ($inventorySummary)
        <section class="space-y-5" aria-labelledby="seller-overview-heading">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="seller-overview-heading" class="font-display text-xl text-panemu-ink">Ringkasan produk dan stok</h2>
                    <p class="mt-1 text-sm text-panemu-muted">Angka berikut berasal dari produk milik akun Anda dan mencerminkan data saat ini.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('seller.management.index') }}" class="inline-flex min-h-10 items-center gap-2 self-start rounded-xl bg-panemu-green px-3.5 py-2 text-sm font-semibold text-white transition hover:bg-panemu-green-dark">
                        <x-ui.icon name="storefront" class="h-[18px] w-[18px]" />
                        Permintaan Pelanggan
                    </a>
                    <a href="{{ route('seller.products.index') }}" data-add-product-link class="inline-flex min-h-10 items-center gap-2 self-start rounded-xl border border-panemu-outline px-3.5 py-2 text-sm font-semibold text-panemu-green transition hover:border-panemu-green hover:bg-panemu-green-soft">
                        <x-ui.icon name="inventory_2" class="h-[18px] w-[18px]" />
                        Tambah produk
                    </a>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <article class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm">
                    <p class="text-sm text-panemu-muted">Total produk</p>
                    <p class="mt-2 font-display text-2xl text-panemu-ink">{{ number_format($inventorySummary['total_products'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-panemu-muted">Semua status listing</p>
                </article>
                <article class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm">
                    <p class="text-sm text-panemu-muted">Produk tersedia</p>
                    <p class="mt-2 font-display text-2xl text-panemu-green">{{ number_format($inventorySummary['active_products'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-panemu-muted">Tayang, belum kedaluwarsa, dan stok memenuhi minimum</p>
                </article>
                <article class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm">
                    <p class="text-sm text-panemu-muted">Menunggu tinjauan</p>
                    <p class="mt-2 font-display text-2xl text-amber-700">{{ number_format($inventorySummary['pending_reviews'], 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-panemu-muted">Menunggu persetujuan admin</p>
                </article>
                <article class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm">
                    <p class="text-sm text-panemu-muted">Stok produk tersedia</p>
                    <p class="mt-2 font-display text-2xl text-panemu-ink">{{ number_format($inventorySummary['total_active_stock'], 3, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-panemu-muted">Gabungan stok produk yang tersedia</p>
                </article>
            </div>

            <div class="grid gap-5 xl:grid-cols-2">
                <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="stock-chart-heading">
                    <h3 id="stock-chart-heading" class="font-display text-lg text-panemu-ink">Stok saat ini per produk</h3>
                    <p class="mt-1 text-xs text-panemu-muted">Maksimal enam produk tersedia dengan stok terbanyak.</p>

                    @if ($inventorySummary['stock_products']->isNotEmpty())
                        <div class="mt-5 space-y-4" role="img" aria-label="Grafik stok saat ini untuk produk yang tersedia">
                            @foreach ($inventorySummary['stock_products'] as $product)
                                @php
                                    $stockPercent = $inventorySummary['max_stock'] > 0
                                        ? max(4, (int) round((float) $product->stock_quantity / $inventorySummary['max_stock'] * 100))
                                        : 0;
                                @endphp
                                <div>
                                    <div class="mb-1.5 flex items-center justify-between gap-3 text-sm">
                                        <span class="min-w-0 truncate font-medium text-panemu-ink">{{ $product->name }}</span>
                                        <span class="shrink-0 text-xs font-semibold text-panemu-muted">{{ number_format((float) $product->stock_quantity, 3, ',', '.') }} {{ $product->unit_code }}</span>
                                    </div>
                                    <div class="h-2.5 overflow-hidden rounded-full bg-panemu-surface">
                                        <div class="h-full rounded-full bg-panemu-green" style="width: {{ $stockPercent }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-5 rounded-xl bg-panemu-surface p-4 text-sm text-panemu-muted">Belum ada produk tersedia untuk ditampilkan. Produk yang menunggu tinjauan belum dihitung sebagai stok yang dapat dibeli.</p>
                    @endif
                </section>

                <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="product-status-heading">
                    <h3 id="product-status-heading" class="font-display text-lg text-panemu-ink">Status produk</h3>
                    <p class="mt-1 text-xs text-panemu-muted">Jumlah listing berdasarkan status yang tersimpan.</p>

                    @if ($inventorySummary['total_products'] > 0)
                        <div class="mt-5 space-y-3" role="img" aria-label="Grafik jumlah listing berdasarkan status">
                            @foreach ($inventorySummary['status_breakdown'] as $status)
                                @php
                                    $statusPercent = (int) round($status['count'] / $inventorySummary['total_products'] * 100);
                                    $statusColor = match ($status['status']) {
                                        'published' => 'bg-panemu-green',
                                        'pending_review' => 'bg-amber-500',
                                        'rejected' => 'bg-rose-500',
                                        default => 'bg-slate-400',
                                    };
                                @endphp
                                <div>
                                    <div class="mb-1 flex items-center justify-between gap-3 text-xs">
                                        <span class="text-panemu-ink">{{ $status['label'] }}</span>
                                        <span class="font-semibold text-panemu-muted">{{ number_format($status['count'], 0, ',', '.') }}</span>
                                    </div>
                                    <div class="h-2 overflow-hidden rounded-full bg-panemu-surface">
                                        <div class="h-full rounded-full {{ $statusColor }}" style="width: {{ $statusPercent }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-5 rounded-xl bg-panemu-surface p-4 text-sm text-panemu-muted">Belum ada listing produk. Ringkasan status akan muncul setelah Anda menambahkan produk.</p>
                    @endif
                </section>
            </div>

            <section class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4" aria-labelledby="sales-data-heading">
                <x-ui.icon name="info" class="mt-0.5 h-5 w-5 shrink-0 text-amber-700" />
                <div>
                    <h3 id="sales-data-heading" class="text-sm font-semibold text-amber-900">Data penjualan dan omzet belum tersedia</h3>
                    <p class="mt-1 text-sm leading-5 text-amber-800">Sistem belum mencatat pesanan dan transaksi penjualan. Karena itu, angka produk terjual, omzet, dan grafik tren penjualan belum ditampilkan.</p>
                </div>
            </section>
        </section>
    @endif

    <div class="mx-auto w-full max-w-5xl space-y-5">
        @foreach ($profiles as $type => $profile)
            @if ($profile && in_array($profile->review_status, ['pending', 'approved', 'rejected'], true))
                <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wide text-panemu-muted">{{ $sellerLabels[$type] }}</p>
                            <h2 class="mt-1 font-display text-lg text-panemu-ink">{{ $type === 'farmer' ? $profile->farm_name : $profile->store_name }}</h2>
                        </div>
                        <span @class([
                            'rounded-full px-3 py-1 text-xs font-semibold',
                            'bg-amber-50 text-amber-800' => $profile->review_status === 'pending',
                            'bg-emerald-50 text-emerald-800' => $profile->review_status === 'approved',
                            'bg-rose-50 text-rose-800' => $profile->review_status === 'rejected',
                        ])>
                            {{ ['pending' => 'Menunggu persetujuan admin', 'approved' => 'Penjual disetujui', 'rejected' => 'Pengajuan ditolak'][$profile->review_status] }}
                        </span>
                    </div>
                    @if ($profile->review_note)
                        <p class="mt-3 rounded-xl bg-panemu-surface p-3 text-sm text-panemu-muted">Catatan admin: {{ $profile->review_note }}</p>
                    @endif
                </section>
            @endif
        @endforeach

        @if (count($availableTypes) === 0 && ! $inventorySummary)
            <section class="rounded-2xl border border-panemu-line bg-white p-6 text-center shadow-sm">
                <x-ui.icon name="verified" class="h-8 w-8 text-panemu-green" />
                <h2 class="mt-2 font-semibold text-panemu-ink">Tidak ada pengajuan baru</h2>
                <p class="mt-1 text-sm text-panemu-muted">Anda sudah memiliki pengajuan yang sedang ditinjau atau profil penjual yang disetujui.</p>
            </section>
        @elseif (count($availableTypes) > 0)
            <section class="grid min-w-0 gap-5 lg:grid-cols-[minmax(0,1.3fr)_minmax(16rem,0.7fr)]">
                @if (count($availableTypes) > 1)
                    <form method="GET" action="{{ route('seller.application.create') }}" class="lg:col-span-2">
                        <label for="seller_type_filter" class="mb-1 block text-sm font-semibold text-panemu-ink">Jenis pengajuan</label>
                        <select id="seller_type_filter" name="seller_type" onchange="this.form.submit()" class="w-full rounded-xl border border-panemu-outline bg-white px-3 py-2.5 text-sm sm:w-auto">
                            @foreach ($availableTypes as $type)
                                <option value="{{ $type }}" @selected($selectedType === $type)>{{ $sellerLabels[$type] }}</option>
                            @endforeach
                        </select>
                    </form>
                @endif
                <form method="POST" action="{{ route('seller.application.store') }}" enctype="multipart/form-data" class="min-w-0 space-y-5 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-6">
                    @csrf

                    <div>
                        <p class="text-sm font-semibold text-panemu-ink">Mengajukan sebagai {{ $sellerLabels[$selectedType] }}</p>
                        <input type="hidden" name="seller_type" value="{{ $selectedType }}">
                    </div>

                    <fieldset class="space-y-3">
                        <legend class="font-display text-lg text-panemu-ink">Identitas toko/usaha</legend>
                        @if ($selectedProfile?->profile_image_path)
                            <img src="{{ asset('storage/'.$selectedProfile->profile_image_path) }}" alt="Foto {{ $selectedName }}" class="h-36 w-full rounded-xl object-cover">
                        @endif
                        <div>
                            <label for="store_image" class="mb-1 block text-xs font-semibold text-panemu-ink">Foto/logo toko <span class="font-normal text-panemu-muted">(JPG, PNG, WebP; maks. 5 MB)</span></label>
                            <input id="store_image" name="store_image" type="file" accept="image/jpeg,image/png,image/webp" @required(!$selectedProfile?->profile_image_path) class="w-full rounded-xl border border-panemu-outline bg-white px-3 py-2.5 text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-panemu-green-soft file:px-3 file:py-2 file:text-xs file:font-semibold file:text-panemu-green">
                            @error('store_image') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="seller_name" class="mb-1 block text-xs font-semibold text-panemu-ink">Nama {{ $selectedType === 'farmer' ? 'usaha tani' : 'toko' }}</label>
                            <input id="seller_name" name="seller_name" type="text" maxlength="255" required value="{{ old('seller_name', $selectedName ?? $user->name) }}" class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm">
                            @error('seller_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="description" class="mb-1 block text-xs font-semibold text-panemu-ink">Deskripsi usaha</label>
                            <textarea id="description" name="description" rows="3" maxlength="5000" required class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm">{{ old('description', $selectedProfile?->description) }}</textarea>
                            @error('description') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </fieldset>

                    <fieldset class="space-y-3 border-t border-panemu-line pt-4">
                        <legend class="font-display text-lg text-panemu-ink">Informasi penjual</legend>
                        <div>
                            <label for="contact_email" class="mb-1 block text-xs font-semibold text-panemu-ink">Email bisnis <span class="font-normal text-panemu-muted">(opsional)</span></label>
                            <input id="contact_email" name="contact_email" type="email" maxlength="255" value="{{ old('contact_email', $selectedProfile?->contact_email ?? $user->email) }}" class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm">
                            @error('contact_email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="phone" class="mb-1 block text-xs font-semibold text-panemu-ink">WhatsApp penjual</label>
                            <input id="phone" name="phone" type="tel" inputmode="tel" maxlength="20" required value="{{ old('phone', $selectedProfile?->phone ?? $user->phone) }}" placeholder="+62 812 3456 7890" class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm">
                            @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </fieldset>

                    <fieldset class="space-y-3 border-t border-panemu-line pt-4">
                        <legend class="font-display text-lg text-panemu-ink">Lokasi toko</legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach (['province' => 'Provinsi', 'city' => 'Kabupaten/kota', 'district' => 'Kecamatan', 'village' => 'Desa/kelurahan'] as $field => $label)
                                <div>
                                    <label for="{{ $field }}" class="mb-1 block text-xs font-semibold text-panemu-ink">{{ $label }}</label>
                                    <input id="{{ $field }}" name="{{ $field }}" type="text" maxlength="100" required value="{{ old($field, $selectedProfile?->$field) }}" class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm">
                                    @error($field) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                                </div>
                            @endforeach
                        </div>
                        <div>
                            <label for="address" class="mb-1 block text-xs font-semibold text-panemu-ink">Alamat lengkap</label>
                            <textarea id="address" name="address" rows="3" maxlength="2000" required class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm">{{ old('address', $selectedProfile?->address) }}</textarea>
                            @error('address') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </fieldset>

                    <fieldset class="space-y-3 border-t border-panemu-line pt-4">
                        <legend class="font-display text-lg text-panemu-ink">Jam operasional</legend>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="opening_time" class="mb-1 block text-xs font-semibold text-panemu-ink">Buka</label>
                                <input id="opening_time" name="opening_time" type="time" required value="{{ old('opening_time', $selectedProfile?->opening_time ? substr($selectedProfile->opening_time, 0, 5) : '06:00') }}" class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm">
                                @error('opening_time') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="closing_time" class="mb-1 block text-xs font-semibold text-panemu-ink">Tutup</label>
                                <input id="closing_time" name="closing_time" type="time" required value="{{ old('closing_time', $selectedProfile?->closing_time ? substr($selectedProfile->closing_time, 0, 5) : '16:00') }}" class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm">
                                @error('closing_time') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div>
                            <p class="mb-2 text-xs font-semibold text-panemu-ink">Hari buka</p>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($operatingDays as $day => $label)
                                    <label class="inline-flex items-center gap-1.5 rounded-full border border-panemu-line px-3 py-1.5 text-xs">
                                        <input type="checkbox" name="operating_days[]" value="{{ $day }}" @checked(in_array($day, $days, true)) class="rounded border-panemu-outline text-panemu-green focus:ring-panemu-green">
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                            @error('operating_days') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            @error('operating_days.*') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </fieldset>

                    <div class="rounded-xl bg-panemu-surface p-3 text-xs leading-5 text-panemu-muted">
                        Pengajuan ini akan ditinjau admin. Anda baru dapat mengelola produk setelah disetujui.
                    </div>
                    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-5 py-3 text-sm font-semibold text-white transition hover:bg-panemu-green-dark">
                        <x-ui.icon name="send" class="h-[18px] w-[18px]" />
                        Kirim pengajuan
                    </button>
                </form>

                <aside class="h-fit rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5">
                    <h2 class="font-display text-lg text-panemu-ink">Pratinjau toko</h2>
                    <div class="mt-4 overflow-hidden rounded-xl border border-panemu-line">
                        @if ($selectedProfile?->profile_image_path)
                            <img src="{{ asset('storage/'.$selectedProfile->profile_image_path) }}" alt="" class="h-36 w-full object-cover">
                        @else
                            <div class="flex h-36 items-center justify-center bg-panemu-surface text-panemu-green">
                                <x-ui.icon name="storefront" class="h-10 w-10" />
                            </div>
                        @endif
                        <div class="p-3">
                            <p class="font-semibold text-panemu-ink">{{ old('seller_name', $selectedName ?? 'Nama toko Anda') }}</p>
                            <p class="mt-1 text-xs text-panemu-muted">{{ old('city', $selectedProfile?->city ?? 'Kabupaten/kota') }}, {{ old('province', $selectedProfile?->province ?? 'Provinsi') }}</p>
                            <p class="mt-2 line-clamp-3 text-xs leading-5 text-panemu-muted">{{ old('description', $selectedProfile?->description ?? 'Deskripsi singkat usaha Anda akan tampil di sini.') }}</p>
                        </div>
                    </div>
                </aside>
            </section>
        @endif
    </div>
@endsection
