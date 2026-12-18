@extends('layouts.panel')

@section('title', 'Dashboard Pengguna — PANEMU')
@section('page_heading', 'Dashboard pengguna')
@section('page_subheading', 'Dashboard bersama Buyer dan Seller. Fitur yang tersedia mengikuti role dan status persetujuan akun.')

@section('content')
    @if (session('status'))
        <x-ui.alert type="success" :messages="[session('status')]" />
    @endif

    @if ($canBuy)
    <section class="grid min-w-0 gap-4 sm:gap-6 lg:grid-cols-[minmax(0,1.5fr)_minmax(18rem,0.8fr)]">
        <div class="min-w-0 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-7">
            <div class="mb-5 flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-panemu-green-soft text-panemu-green">
                    <x-ui.icon name="auto_awesome" class="h-6 w-6" />
                </span>
                <div>
                    <h2 class="font-display text-xl text-panemu-ink">Asisten Belanja</h2>
                    <p class="mt-1 text-sm leading-6 text-panemu-muted">
                        Ceritakan produk yang dicari. Sistem menyusun kandidat dari katalog aktif dan memprioritaskan kota/provinsi yang sama.
                    </p>
                </div>
            </div>

            @if (! $geminiConfigured)
                <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                    Gemini belum aktif. Atur <code class="font-mono">GEMINI_API_KEY</code> di file <code class="font-mono">.env</code> untuk menggunakan asisten.
                </div>
            @endif

            @if ($errors->any())
                <x-ui.alert type="error" title="Permintaan belum berhasil." :messages="$errors->all()" class="mb-4" />
            @endif

            <div class="mb-5 max-h-[34rem] min-w-0 space-y-4 overflow-y-auto rounded-xl bg-panemu-surface p-3 sm:p-4" aria-live="polite">
                @forelse ($chat as $message)
                    @if ($message['role'] === 'user')
                        <div class="ml-auto max-w-[90%] break-words rounded-2xl rounded-br-sm bg-panemu-green px-4 py-3 text-sm leading-6 text-white">
                            {{ $message['text'] }}
                        </div>
                    @else
                        <div class="mr-auto max-w-full min-w-0 break-words rounded-2xl rounded-bl-sm border border-panemu-line bg-white p-3 text-sm leading-6 text-panemu-ink sm:p-4">
                            <p class="whitespace-pre-line">{{ $message['text'] }}</p>
                            @if (! empty($message['products']))
                                <div class="mt-3 space-y-2">
                                    @foreach ($message['products'] as $product)
                                        <article class="rounded-xl border border-panemu-line p-3">
                                            <div class="flex min-w-0 flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-2">
                                                <div>
                                                    <h3 class="font-semibold text-panemu-ink">{{ $product['name'] }}</h3>
                                                    <p class="text-xs text-panemu-muted">{{ $product['category'] }} · {{ $product['seller'] }}</p>
                                                    <p class="mt-1 text-xs text-panemu-muted">{{ $product['city'] }}, {{ $product['province'] }} · {{ $product['location_match'] }}</p>
                                                </div>
                                                <span class="shrink-0 text-sm font-bold text-panemu-green">Rp {{ number_format((int) $product['price_idr'], 0, ',', '.') }}/{{ $product['unit_code'] }}</span>
                                            </div>
                                            <p class="mt-1 text-xs text-panemu-muted">Stok {{ $product['stock_quantity'] }} {{ $product['unit_code'] }} · Min. {{ $product['minimum_purchase_quantity'] }} {{ $product['unit_code'] }}</p>
                                            <a href="{{ route('home', ['q' => $product['name']]) }}" class="mt-2 inline-flex text-xs font-semibold text-panemu-green hover:underline">
                                                Lihat di marketplace
                                            </a>
                                        </article>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif
                @empty
                    <p class="py-8 text-center text-sm text-panemu-muted">
                        Contoh: “Saya ingin membeli tomat, tampilkan penjual terdekat.”
                    </p>
                @endforelse
            </div>

            <p class="mb-3 text-xs leading-5 text-panemu-muted">
                Pesan percakapan dan informasi katalog produk yang relevan dikirim ke Gemini untuk membuat jawaban. Jangan masukkan email, nomor telepon, alamat lengkap, atau data pribadi.
            </p>
            <form method="POST" action="{{ route('dashboard.assistant') }}" class="flex flex-col gap-2 sm:flex-row">
                @csrf
                <label for="assistant-prompt" class="sr-only">Tulis kebutuhan produk</label>
                <input
                    id="assistant-prompt"
                    name="prompt"
                    type="text"
                    maxlength="500"
                    required
                    value="{{ old('prompt') }}"
                    placeholder="Contoh: Saya mencari tomat untuk usaha katering..."
                    class="min-w-0 flex-1 rounded-xl border border-panemu-outline bg-white px-4 py-3 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20"
                >
                <button type="submit" @disabled(! $geminiConfigured) class="inline-flex items-center justify-center gap-2 rounded-xl bg-panemu-green px-5 py-3 text-sm font-semibold text-white transition hover:bg-panemu-green-dark disabled:cursor-not-allowed disabled:opacity-50">
                    <x-ui.icon name="send" class="h-[18px] w-[18px]" />
                    Tanya AI
                </button>
            </form>
        </div>

        <aside class="min-w-0 space-y-4">
            <section class="rounded-2xl border border-panemu-line bg-white p-5 shadow-sm">
                <h2 class="font-display text-lg text-panemu-ink">Lokasi rekomendasi</h2>
                <p class="mt-1 text-sm leading-5 text-panemu-muted">
                    Lokasi kota dan provinsi digunakan untuk mengurutkan kandidat. PANEMU belum menghitung jarak kilometer.
                </p>
                <form method="POST" action="{{ route('dashboard.location.update') }}" class="mt-4 space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="preferred_province" class="mb-1 block text-xs font-semibold text-panemu-ink">Provinsi</label>
                        <input id="preferred_province" name="preferred_province" type="text" list="preferred-provinces" autocomplete="address-level1" maxlength="100" required value="{{ old('preferred_province', $user->preferred_province) }}" class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                        <datalist id="preferred-provinces">
                            @foreach (array_keys($locationsByProvince) as $province)
                                <option value="{{ $province }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <label for="preferred_city" class="mb-1 block text-xs font-semibold text-panemu-ink">Kabupaten/kota</label>
                        <input id="preferred_city" name="preferred_city" type="text" list="preferred-cities" autocomplete="address-level2" maxlength="100" required value="{{ old('preferred_city', $user->preferred_city) }}" class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                        <datalist id="preferred-cities">
                            @foreach ($locationsByProvince[$user->preferred_province] ?? [] as $city)
                                <option value="{{ $city }}"></option>
                            @endforeach
                        </datalist>
                        <p class="mt-1 text-[11px] leading-4 text-panemu-muted">Saran kabupaten/kota mengikuti provinsi dan lokasi penjual yang sudah terdaftar.</p>
                    </div>
                    <button type="submit" class="w-full rounded-xl border border-panemu-green px-4 py-2.5 text-sm font-semibold text-panemu-green transition hover:bg-panemu-green-soft">
                        Simpan lokasi
                    </button>
                </form>
            </section>

            <section class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs leading-5 text-amber-950">
                <p class="font-semibold">Catatan rekomendasi</p>
                <p class="mt-1">Urutan lokasi hanya berdasarkan kecocokan kota/provinsi dari profil dan data penjual, bukan jarak tempuh. Kualitas panen tidak diklaim karena belum ada data mutu yang diverifikasi.</p>
            </section>
        </aside>
    </section>
    @else
        <section class="rounded-2xl border border-panemu-line bg-white p-5 shadow-sm sm:p-7" aria-labelledby="user-dashboard-status">
            <div class="flex items-start gap-3">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-panemu-green-soft text-panemu-green">
                    <x-ui.icon name="dashboard" class="h-6 w-6" />
                </span>
                <div>
                    <h2 id="user-dashboard-status" class="font-display text-xl text-panemu-ink">Ringkasan akun PANEMU</h2>
                    <p class="mt-1 max-w-2xl text-sm leading-6 text-panemu-muted">
                        Dashboard ini digunakan bersama. Fitur penjualan hanya terbuka setelah role Seller disetujui Admin.
                    </p>
                </div>
            </div>

            @if ($canSell)
                <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                    <p class="font-semibold text-emerald-900">Role Seller Anda sudah disetujui.</p>
                    <p class="mt-1 text-sm leading-6 text-emerald-800">Gunakan fitur penjualan pada navigasi dashboard untuk mengelola produk dan permintaan pembelian.</p>
                </div>
                <a href="{{ route('seller.application.create') }}" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-xl bg-panemu-green px-4 py-2 text-sm font-semibold text-white transition hover:bg-panemu-green-dark">
                    Buka ringkasan usaha
                </a>
            @elseif ($hasPendingSellerApplication)
                <div class="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4">
                    <p class="font-semibold text-amber-950">Pengajuan Seller sedang ditinjau.</p>
                    <p class="mt-1 text-sm leading-6 text-amber-900">Fitur penjualan tetap terkunci sampai Admin menyetujui pengajuan.</p>
                </div>
                <a href="{{ route('seller.application.create') }}" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-xl border border-panemu-green px-4 py-2 text-sm font-semibold text-panemu-green transition hover:bg-panemu-green-soft">
                    Lihat status pengajuan
                </a>
            @elseif ($hasRejectedSellerApplication)
                <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 p-4">
                    <p class="font-semibold text-rose-900">Pengajuan Seller belum disetujui.</p>
                    <p class="mt-1 text-sm leading-6 text-rose-800">Lihat catatan Admin pada halaman pengajuan sebelum mengajukan kembali.</p>
                </div>
                <a href="{{ route('seller.application.create') }}" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-xl border border-panemu-green px-4 py-2 text-sm font-semibold text-panemu-green transition hover:bg-panemu-green-soft">
                    Lihat pengajuan
                </a>
            @elseif ($hasSellerApplication)
                <p class="mt-5 rounded-xl bg-panemu-surface p-4 text-sm leading-6 text-panemu-muted">
                    Profil pengajuan Seller tersedia. Buka halaman pengajuan untuk melihat status dan langkah berikutnya.
                </p>
                <a href="{{ route('seller.application.create') }}" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-xl border border-panemu-green px-4 py-2 text-sm font-semibold text-panemu-green transition hover:bg-panemu-green-soft">
                    Buka pengajuan Seller
                </a>
            @else
                <p class="mt-5 rounded-xl bg-panemu-surface p-4 text-sm leading-6 text-panemu-muted">
                    Pilih atau ajukan role akun untuk membuka fitur yang sesuai. Pengajuan Seller memerlukan persetujuan Admin.
                </p>
                <a href="{{ route('profile.show', ['section' => 'roles']) }}#account-roles-heading" class="mt-5 inline-flex min-h-11 items-center justify-center rounded-xl border border-panemu-green px-4 py-2 text-sm font-semibold text-panemu-green transition hover:bg-panemu-green-soft">
                    Kelola role akun
                </a>
            @endif
        </section>
    @endif
@endsection

@push('scripts')
    @if ($canBuy)
    <script>
        const preferredProvince = document.getElementById('preferred_province');
        const preferredCity = document.getElementById('preferred_city');
        const preferredCities = document.getElementById('preferred-cities');
        const sellerLocations = @json($locationsByProvince);
        let lastProvince = preferredProvince.value.trim();

        function updateCitySuggestions() {
            const province = preferredProvince.value.trim();

            if (province !== lastProvince) {
                preferredCity.value = '';
                lastProvince = province;
            }

            preferredCities.replaceChildren();
            (sellerLocations[province] || []).forEach((city) => {
                const option = document.createElement('option');
                option.value = city;
                preferredCities.append(option);
            });
        }

        preferredProvince.addEventListener('input', updateCitySuggestions);
    </script>
    @endif
@endpush
