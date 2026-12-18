@extends('layouts.panel')

@section('title', 'Profil Toko — PANEMU')
@section('page_heading', 'Profil Toko')
@section('page_subheading', 'Kelola identitas, kontak, lokasi, dan jam operasional toko Anda.')

@section('content')
    @php
        $days = old('operating_days', $profile->operating_days ?? []);
        $openingTime = old('opening_time', $profile->opening_time ? substr((string) $profile->opening_time, 0, 5) : '');
        $closingTime = old('closing_time', $profile->closing_time ? substr((string) $profile->closing_time, 0, 5) : '');
        $storeStatus = old('store_status', $profile->store_status ?? 'active');
        $profileImageUrl = $profile->profile_image_path
            ? \Illuminate\Support\Facades\Storage::disk('public')->url($profile->profile_image_path)
            : null;
    @endphp

    <div class="space-y-6">
        @if (session('status'))
            <x-ui.alert type="success" :messages="[session('status')]" />
        @endif

        @if ($errors->any())
            <x-ui.alert type="error" :messages="$errors->all()" />
        @endif

        @if (count($sellerTypes) > 1)
            <form method="GET" action="{{ route('seller.store-profile.edit') }}" class="flex flex-wrap items-center gap-3 rounded-xl border border-panemu-border bg-white p-4">
                <label for="seller_type" class="text-sm font-semibold text-panemu-ink">Profil penjual yang dikelola</label>
                <select id="seller_type" name="seller_type" onchange="this.form.submit()" class="min-h-10 rounded-lg border border-panemu-border bg-white px-3 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                    @foreach ($sellerTypes as $type)
                        <option value="{{ $type }}" @selected($sellerType === $type)>{{ $type === 'farmer' ? 'Petani' : 'Reseller' }}</option>
                    @endforeach
                </select>
            </form>
        @endif

        <form method="POST" action="{{ route('seller.store-profile.update') }}" enctype="multipart/form-data" class="grid grid-cols-1 items-start gap-6 xl:grid-cols-12">
            @csrf
            @method('PUT')
            <input type="hidden" name="seller_type" value="{{ $sellerType }}">

            <div class="space-y-6 xl:col-span-8">
                <section aria-labelledby="store-identity-heading" class="space-y-5 rounded-2xl border border-panemu-border bg-white p-5 shadow-sm sm:p-6">
                    <div class="border-b border-panemu-border pb-4">
                        <h2 id="store-identity-heading" class="text-lg font-bold text-panemu-ink">Identitas Toko</h2>
                        <p class="mt-1 text-sm text-panemu-muted">Informasi ini membantu pembeli mengenali usaha Anda.</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-4">
                        @if ($profileImageUrl)
                            <img src="{{ $profileImageUrl }}" alt="Foto {{ $storeName }}" class="h-20 w-20 rounded-2xl border border-panemu-border object-cover">
                        @else
                            <div class="flex h-20 w-20 items-center justify-center rounded-2xl bg-panemu-green-soft text-2xl font-bold text-panemu-green" aria-label="Belum ada foto toko">
                                {{ mb_substr($storeName, 0, 1) }}
                            </div>
                        @endif
                        <div class="min-w-0 flex-1">
                            <label for="store_image" class="block text-sm font-semibold text-panemu-ink">Foto / logo toko</label>
                            <input id="store_image" name="store_image" type="file" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full text-sm text-panemu-muted file:mr-3 file:rounded-lg file:border-0 file:bg-panemu-green-soft file:px-3 file:py-2 file:font-semibold file:text-panemu-green hover:file:bg-panemu-green/10">
                            <p class="mt-1 text-xs text-panemu-muted">JPG, PNG, atau WebP. Maksimal 2 MB.</p>
                            @error('store_image') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="store_name" class="block text-sm font-semibold text-panemu-ink">Nama Toko</label>
                        <input id="store_name" name="store_name" type="text" value="{{ old('store_name', $storeName) }}" maxlength="255" required class="mt-1.5 min-h-11 w-full rounded-xl border border-panemu-border bg-white px-3.5 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                        @error('store_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-3">
                            <label for="description" class="block text-sm font-semibold text-panemu-ink">Deskripsi Toko</label>
                            <span class="text-xs text-panemu-muted">Maksimal 5.000 karakter</span>
                        </div>
                        <textarea id="description" name="description" rows="4" maxlength="5000" class="mt-1.5 w-full rounded-xl border border-panemu-border bg-white px-3.5 py-3 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">{{ old('description', $profile->description) }}</textarea>
                        @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </section>

                <section aria-labelledby="seller-info-heading" class="space-y-5 rounded-2xl border border-panemu-border bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-panemu-border pb-4">
                        <div>
                            <h2 id="seller-info-heading" class="text-lg font-bold text-panemu-ink">Informasi Penjual</h2>
                            <p class="mt-1 text-sm text-panemu-muted">Kontak penanggung jawab serta status persetujuan penjual.</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-panemu-green-soft px-3 py-1.5 text-xs font-semibold text-panemu-green">
                            <x-ui.icon name="verified" class="h-4 w-4" />
                            {{ $sellerLabel }} disetujui
                        </span>
                    </div>

                    <div>
                        <label for="owner_name" class="block text-sm font-semibold text-panemu-ink">Nama Pemilik / Penanggung Jawab</label>
                        <input id="owner_name" type="text" value="{{ $user->name }}" readonly class="mt-1.5 min-h-11 w-full cursor-not-allowed rounded-xl border border-panemu-border bg-gray-50 px-3.5 text-sm text-panemu-muted">
                        <p class="mt-1 text-xs text-panemu-muted">Nama pemilik mengikuti profil akun PANEMU.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="rounded-xl border border-panemu-border p-3.5">
                            <p class="text-sm font-semibold text-panemu-ink">Nomor WhatsApp Bisnis</p>
                            <p class="mt-1 break-all text-sm text-panemu-muted">{{ $profile->phone ?: 'Belum diatur' }}</p>
                            @if ($profile->exists)
                                <a href="{{ route('seller.store-profile.contact.edit', ['seller_type' => $sellerType, 'channel' => 'whatsapp']) }}" class="mt-2 inline-flex text-sm font-semibold text-panemu-green hover:underline">Ubah dengan verifikasi OTP</a>
                            @else
                                <p class="mt-2 text-xs text-panemu-muted">Diambil dari WhatsApp akun yang sudah terverifikasi.</p>
                            @endif
                        </div>
                        <div class="rounded-xl border border-panemu-border p-3.5">
                            <p class="text-sm font-semibold text-panemu-ink">Email Bisnis</p>
                            <p class="mt-1 break-all text-sm text-panemu-muted">{{ $profile->contact_email ?: 'Belum diatur' }}</p>
                            @if ($profile->exists)
                                <a href="{{ route('seller.store-profile.contact.edit', ['seller_type' => $sellerType, 'channel' => 'email']) }}" class="mt-2 inline-flex text-sm font-semibold text-panemu-green hover:underline">Ubah dengan verifikasi OTP</a>
                            @else
                                <p class="mt-2 text-xs text-panemu-muted">Email hanya digunakan jika akun sudah terverifikasi.</p>
                            @endif
                        </div>
                    </div>
                    @unless ($profile->exists)
                        <p class="text-xs text-panemu-muted">
                            Untuk membuat profil toko, verifikasi nomor WhatsApp terlebih dahulu di
                            <a href="{{ route('profile.show', ['section' => 'settings']) }}#account-settings" class="font-semibold text-panemu-green hover:underline">Profil Saya</a>.
                        </p>
                    @endunless
                </section>

                <section aria-labelledby="store-location-heading" class="space-y-5 rounded-2xl border border-panemu-border bg-white p-5 shadow-sm sm:p-6">
                    <div class="border-b border-panemu-border pb-4">
                        <h2 id="store-location-heading" class="text-lg font-bold text-panemu-ink">Informasi Lokasi Toko</h2>
                        <p class="mt-1 text-sm text-panemu-muted">Alamat asal pengiriman yang tersimpan di profil penjual.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="province" class="block text-sm font-semibold text-panemu-ink">Provinsi</label>
                            <input id="province" name="province" type="text" value="{{ old('province', $profile->province) }}" maxlength="100" required class="mt-1.5 min-h-11 w-full rounded-xl border border-panemu-border bg-white px-3.5 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                            @error('province') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="city" class="block text-sm font-semibold text-panemu-ink">Kabupaten / Kota</label>
                            <input id="city" name="city" type="text" value="{{ old('city', $profile->city) }}" maxlength="100" required class="mt-1.5 min-h-11 w-full rounded-xl border border-panemu-border bg-white px-3.5 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                            @error('city') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="district" class="block text-sm font-semibold text-panemu-ink">Kecamatan</label>
                            <input id="district" name="district" type="text" value="{{ old('district', $profile->district) }}" maxlength="100" class="mt-1.5 min-h-11 w-full rounded-xl border border-panemu-border bg-white px-3.5 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                            @error('district') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="village" class="block text-sm font-semibold text-panemu-ink">Kelurahan / Desa</label>
                            <input id="village" name="village" type="text" value="{{ old('village', $profile->village) }}" maxlength="100" class="mt-1.5 min-h-11 w-full rounded-xl border border-panemu-border bg-white px-3.5 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                            @error('village') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <label for="address" class="block text-sm font-semibold text-panemu-ink">Alamat Lengkap</label>
                            <textarea id="address" name="address" rows="3" maxlength="2000" class="mt-1.5 w-full rounded-xl border border-panemu-border bg-white px-3.5 py-3 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">{{ old('address', $profile->address) }}</textarea>
                            @error('address') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </section>

                <section aria-labelledby="store-hours-heading" class="space-y-5 rounded-2xl border border-panemu-border bg-white p-5 shadow-sm sm:p-6">
                    <div class="border-b border-panemu-border pb-4">
                        <h2 id="store-hours-heading" class="text-lg font-bold text-panemu-ink">Informasi Operasional</h2>
                        <p class="mt-1 text-sm text-panemu-muted">Atur jam buka dan hari aktif berjualan.</p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="opening_time" class="block text-sm font-semibold text-panemu-ink">Jam Buka</label>
                            <input id="opening_time" name="opening_time" type="time" value="{{ $openingTime }}" required class="mt-1.5 min-h-11 w-full rounded-xl border border-panemu-border bg-white px-3.5 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                            @error('opening_time') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="closing_time" class="block text-sm font-semibold text-panemu-ink">Jam Tutup</label>
                            <input id="closing_time" name="closing_time" type="time" value="{{ $closingTime }}" required class="mt-1.5 min-h-11 w-full rounded-xl border border-panemu-border bg-white px-3.5 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                            @error('closing_time') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <fieldset>
                        <legend class="text-sm font-semibold text-panemu-ink">Status Toko</legend>
                        <div class="mt-3 grid grid-cols-2 gap-3">
                            <label class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl border border-panemu-border px-3 py-2 text-sm text-panemu-ink has-[:checked]:border-panemu-green has-[:checked]:bg-panemu-green-soft has-[:checked]:font-semibold has-[:checked]:text-panemu-green">
                                <input type="radio" name="store_status" value="active" @checked($storeStatus === 'active') class="border-panemu-border text-panemu-green focus:ring-panemu-green">
                                <span>Aktif</span>
                            </label>
                            <label class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-xl border border-panemu-border px-3 py-2 text-sm text-panemu-ink has-[:checked]:border-amber-500 has-[:checked]:bg-amber-50 has-[:checked]:font-semibold has-[:checked]:text-amber-800">
                                <input type="radio" name="store_status" value="holiday" @checked($storeStatus === 'holiday') class="border-panemu-border text-amber-600 focus:ring-amber-500">
                                <span>Libur</span>
                            </label>
                        </div>
                        @error('store_status') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </fieldset>

                    <div>
                        <label for="holiday_note" class="block text-sm font-semibold text-panemu-ink">Catatan Libur Toko <span class="font-normal text-panemu-muted">(opsional)</span></label>
                        <textarea id="holiday_note" name="holiday_note" rows="2" maxlength="1000" class="mt-1.5 w-full rounded-xl border border-panemu-border bg-white px-3.5 py-3 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">{{ old('holiday_note', $profile->holiday_note) }}</textarea>
                        <p class="mt-1 text-xs text-panemu-muted">Catatan ini disimpan untuk ditampilkan saat toko berstatus libur.</p>
                        @error('holiday_note') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <fieldset>
                        <legend class="text-sm font-semibold text-panemu-ink">Hari Aktif Berjualan</legend>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach ($operatingDays as $code => $label)
                                <label class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-xl border border-panemu-border px-3 py-2 text-sm text-panemu-ink has-[:checked]:border-panemu-green has-[:checked]:bg-panemu-green-soft has-[:checked]:font-semibold has-[:checked]:text-panemu-green">
                                    <input type="checkbox" name="operating_days[]" value="{{ $code }}" @checked(in_array($code, $days, true)) class="rounded border-panemu-border text-panemu-green focus:ring-panemu-green">
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        @error('operating_days') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        @error('operating_days.*') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </fieldset>
                </section>
            </div>

            <aside class="space-y-5 xl:sticky xl:top-24 xl:col-span-4">
                <section aria-labelledby="store-preview-heading" class="overflow-hidden rounded-2xl border border-panemu-border bg-white shadow-sm">
                    <div class="flex items-center justify-between gap-3 border-b border-panemu-border px-5 py-4">
                        <div>
                            <h2 id="store-preview-heading" class="font-bold text-panemu-ink">Pratinjau Profil</h2>
                            <p class="mt-1 text-xs text-panemu-muted">Data tersimpan pada profil penjual Anda.</p>
                        </div>
                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-panemu-muted">{{ $sellerLabel }}</span>
                    </div>
                    <div class="space-y-4 p-5">
                        @if ($profileImageUrl)
                            <img src="{{ $profileImageUrl }}" alt="Foto {{ $storeName }}" class="h-36 w-full rounded-xl border border-panemu-border object-cover">
                        @else
                            <div class="flex h-36 items-center justify-center rounded-xl bg-gradient-to-br from-panemu-green-soft to-gray-100 text-sm font-medium text-panemu-muted">Belum ada foto toko</div>
                        @endif

                        <div class="flex items-center gap-3">
                            @if ($profileImageUrl)
                                <img src="{{ $profileImageUrl }}" alt="" class="h-14 w-14 rounded-xl border border-panemu-border object-cover">
                            @else
                                <div class="flex h-14 w-14 items-center justify-center rounded-xl bg-panemu-green-soft text-lg font-bold text-panemu-green">{{ mb_substr($storeName, 0, 1) }}</div>
                            @endif
                            <div class="min-w-0">
                                <h3 class="truncate font-bold text-panemu-ink">{{ $storeName }}</h3>
                                <p class="text-sm text-panemu-muted">{{ $sellerLabel }} disetujui · {{ $storeStatus === 'holiday' ? 'Sedang libur' : 'Aktif' }}</p>
                            </div>
                        </div>

                        @if ($profile->description)
                            <p class="whitespace-pre-line text-sm leading-6 text-panemu-muted">{{ $profile->description }}</p>
                        @else
                            <p class="text-sm italic text-panemu-muted">Deskripsi toko belum diisi.</p>
                        @endif

                        <div class="space-y-2 border-t border-panemu-border pt-4 text-sm text-panemu-muted">
                            <p class="flex items-start gap-2">
                                <x-ui.icon name="location_on" class="mt-0.5 h-4 w-4 shrink-0 text-panemu-green" />
                                <span>{{ collect([$profile->city, $profile->province])->filter()->implode(', ') ?: 'Lokasi belum diisi' }}</span>
                            </p>
                            <p class="flex items-start gap-2">
                                <span>
                                    {{ $profile->operating_days ? collect($profile->operating_days)->map(fn ($day) => $operatingDays[$day] ?? null)->filter()->implode(', ') : 'Hari operasional belum diatur' }}
                                    @if ($storeStatus === 'active' && $openingTime && $closingTime)
                                        · {{ $openingTime }}–{{ $closingTime }}
                                    @endif
                                </span>
                            </p>
                            @if ($storeStatus === 'holiday' && filled(old('holiday_note', $profile->holiday_note)))
                                <p class="rounded-lg bg-amber-50 p-3 text-amber-900">{{ old('holiday_note', $profile->holiday_note) }}</p>
                            @endif
                        </div>
                    </div>
                </section>

                <div class="space-y-3 rounded-2xl border border-panemu-border bg-white p-4 shadow-sm">
                    <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-panemu-green/90 focus:outline-none focus:ring-2 focus:ring-panemu-green focus:ring-offset-2">
                        <x-ui.icon name="save" class="h-4 w-4" />
                        Simpan Perubahan
                    </button>
                    <a href="{{ route('seller.store-profile.edit', ['seller_type' => $sellerType]) }}" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-panemu-border px-4 py-2.5 text-sm font-semibold text-panemu-ink transition hover:bg-gray-50">
                        Batalkan
                    </a>
                </div>
            </aside>
        </form>
    </div>
@endsection
