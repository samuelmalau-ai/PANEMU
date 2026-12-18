@extends('layouts.checkout-preview')

@section('title', 'Preview Instruksi Pembayaran — PANEMU')

@section('content')
    @php
        $stateTone = match ($state) {
            'success' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
            'failed', 'expired' => 'border-rose-200 bg-rose-50 text-rose-900',
            'verifying' => 'border-sky-200 bg-sky-50 text-sky-900',
            default => 'border-amber-200 bg-amber-50 text-amber-950',
        };
        $stateIcon = match ($state) {
            'success' => 'check_circle',
            'failed' => 'error',
            'expired' => 'timer_off',
            'verifying' => 'sync',
            default => 'schedule',
        };
        $methodBadge = match ($methodType) {
            'va' => $bank,
            'ewallet' => match ($wallet) {
                'GoPay' => 'GP',
                'ShopeePay' => 'SPay',
                default => $wallet,
            },
            default => 'QRIS',
        };
        $methodBadgeClass = match ($methodType) {
            'va' => 'border-panemu-line bg-white text-panemu-secondary',
            'ewallet' => 'border-panemu-green/20 bg-panemu-green-soft text-panemu-green',
            default => 'border-panemu-green/30 bg-panemu-green-soft text-panemu-green',
        };
    @endphp

    <main id="konten-utama" class="mx-auto w-full max-w-7xl space-y-5 px-4 py-6 sm:px-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wide text-panemu-green">Preview desain • state: {{ $states[$state] }}</p>
                <h1 class="mt-1 font-display text-2xl text-panemu-ink sm:text-3xl">Instruksi Pembayaran</h1>
                <p class="mt-1 text-sm text-panemu-muted">Metode preview: <strong class="text-panemu-ink">{{ $methodLabel }}</strong></p>
            </div>
            <a href="{{ route('design-preview.payment') }}" class="inline-flex min-h-10 items-center gap-2 text-sm font-semibold text-panemu-green hover:underline">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">swap_horiz</span>
                Kembali ke pilihan metode
            </a>
        </div>

        <section class="rounded-2xl border px-4 py-4 sm:px-5 {{ $stateTone }}" aria-live="polite">
            <div class="flex items-start gap-3">
                <span class="material-symbols-outlined mt-0.5 text-2xl" aria-hidden="true">{{ $stateIcon }}</span>
                <div>
                    <h2 class="font-display text-lg">Status preview: {{ $states[$state] }}</h2>
                    @if ($state === 'success')
                        <p class="mt-1 text-sm">Ini hanya contoh tampilan status berhasil untuk desain. Tidak ada pembayaran yang diterima atau diverifikasi.</p>
                    @elseif ($state === 'failed')
                        <p class="mt-1 text-sm">Contoh tampilan kegagalan. Tidak ada permintaan pembayaran nyata yang dikirim.</p>
                    @elseif ($state === 'expired')
                        <p class="mt-1 text-sm">Contoh tampilan kedaluwarsa. PANEMU belum memiliki tenggat transaksi aktif.</p>
                    @elseif ($state === 'verifying')
                        <p class="mt-1 text-sm">Contoh tampilan verifikasi. Status ini tidak membaca payment gateway dan tidak mengubah pesanan.</p>
                    @else
                        <p class="mt-1 text-sm">Contoh tampilan menunggu pembayaran. Gateway belum terhubung, sehingga tidak ada instruksi pembayaran yang valid.</p>
                    @endif
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-panemu-line bg-white p-3 shadow-sm sm:p-4" aria-labelledby="state-preview-heading">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <h2 id="state-preview-heading" class="text-sm font-semibold text-panemu-muted">Lihat state lain (hanya preview)</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach ($states as $stateKey => $stateLabel)
                        <a
                            href="{{ route('design-preview.payment.instruction', ['method' => $method, 'state' => $stateKey]) }}"
                            @class([
                                'rounded-lg border px-3 py-2 text-xs font-semibold transition',
                                'border-panemu-green bg-panemu-green text-white' => $state === $stateKey,
                                'border-panemu-line bg-white text-panemu-muted hover:border-panemu-green hover:text-panemu-green' => $state !== $stateKey,
                            ])
                            @if ($state === $stateKey) aria-current="page" @endif
                        >{{ $stateLabel }}</a>
                    @endforeach
                </div>
            </div>
        </section>

        <div class="grid items-start gap-5 lg:grid-cols-12">
            <div class="space-y-4 lg:col-span-8">
                <nav class="flex flex-wrap gap-2" aria-label="Metode pembayaran demo">
                    @foreach (['qris' => 'QRIS', 'va:'.$bank => 'Virtual Account', 'ewallet:'.$wallet => 'E-Wallet'] as $methodKey => $label)
                        <a href="{{ route('design-preview.payment.instruction', ['method' => $methodKey, 'state' => $state]) }}"
                            @class([
                                'rounded-lg border px-3.5 py-2 text-sm font-semibold transition',
                                'border-panemu-green bg-panemu-green text-white' => $method === $methodKey,
                                'border-panemu-line bg-white text-panemu-muted hover:border-panemu-green hover:text-panemu-green' => $method !== $methodKey,
                            ])
                            @if ($method === $methodKey) aria-current="page" @endif
                        >{{ $label }}</a>
                    @endforeach
                </nav>

                <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-6" aria-labelledby="instruction-heading">
                    <div class="flex flex-col gap-3 border-b border-panemu-line pb-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex min-w-0 items-center gap-3">
                            @if ($methodType === 'ewallet' && $wallet === 'GoPay')
                                <img src="{{ asset('images/gopay-logo.svg') }}" alt="Logo GoPay" aria-label="Emblem GoPay" class="h-10 w-10 shrink-0 object-contain">
                            @else
                                <span class="flex h-10 w-14 shrink-0 items-center justify-center rounded-lg border px-1 text-center text-xs font-extrabold leading-tight {{ $methodBadgeClass }}" aria-label="Emblem {{ $methodLabel }}">
                                    {{ $methodBadge }}
                                </span>
                            @endif
                            <div>
                                <h2 id="instruction-heading" class="font-display text-lg text-panemu-ink">{{ $methodLabel }}</h2>
                                <p class="text-xs text-panemu-muted">Mockup instruksi • tidak dapat digunakan untuk membayar</p>
                            </div>
                        </div>
                        <div class="text-xs text-panemu-muted sm:text-right">
                            <span class="block">Batas waktu pembayaran</span>
                            <strong class="text-panemu-ink">Belum tersedia</strong>
                        </div>
                    </div>

                    @if ($state === 'pending')
                        @if ($methodType === 'qris')
                            <div class="mx-auto mt-5 flex min-h-64 max-w-xs flex-col items-center justify-center rounded-2xl border-2 border-dashed border-panemu-green/50 bg-panemu-surface p-6 text-center">
                                <span class="material-symbols-outlined text-6xl text-panemu-green" aria-hidden="true">qr_code_2</span>
                                <strong class="mt-3 rounded-full bg-amber-100 px-3 py-1 text-xs text-amber-950">QR PLACEHOLDER • DEMO</strong>
                                <p class="mt-2 text-xs text-panemu-muted">Bukan kode QR pembayaran dan tidak dapat dipindai.</p>
                            </div>
                        @elseif ($methodType === 'va')
                            <div class="mt-5 rounded-xl border border-panemu-green/30 bg-panemu-green-soft/50 p-4 sm:p-5">
                                <span class="text-xs font-semibold text-panemu-muted">Nomor virtual account contoh</span>
                                <p class="mt-2 break-all font-display text-xl text-panemu-ink sm:text-2xl">DEMO — NOMOR TIDAK AKTIF</p>
                                <p class="mt-2 text-xs text-panemu-muted">{{ $bank }} dipilih hanya untuk menampilkan variasi desain.</p>
                            </div>
                        @else
                            <div class="mt-5 rounded-xl border border-panemu-line bg-panemu-surface p-5">
                                <h3 class="font-semibold text-panemu-ink">Instruksi {{ $wallet }} (DEMO)</h3>
                                <p class="mt-2 text-sm leading-6 text-panemu-muted">Integrasi aplikasi e-wallet belum tersedia. Halaman ini tidak mengarahkan ke aplikasi atau memulai pembayaran.</p>
                            </div>
                        @endif

                        <div class="mt-4 flex flex-col gap-3 rounded-xl border border-panemu-line bg-panemu-surface p-4 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <span class="text-xs text-panemu-muted">Total contoh</span>
                                <p class="font-display text-xl font-bold tabular-nums text-panemu-green">Rp {{ number_format($total, 0, ',', '.') }}</p>
                            </div>
                            <span class="inline-flex w-fit items-center gap-1.5 rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-950">
                                <span class="material-symbols-outlined text-base" aria-hidden="true">info</span>
                                Bukan tagihan
                            </span>
                        </div>
                    @else
                        <div class="mt-5 rounded-xl border border-panemu-line bg-panemu-surface p-5">
                            <p class="text-sm text-panemu-muted">Instruksi pembayaran tidak ditampilkan untuk state ini. Pilih state menunggu untuk melihat layout instruksi placeholder.</p>
                        </div>
                    @endif

                    <div class="mt-5 flex flex-col gap-3 border-t border-panemu-line pt-4 sm:flex-row">
                        @if ($state === 'pending')
                            <a href="{{ route('design-preview.payment.instruction', ['method' => $method, 'state' => 'verifying']) }}" class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl border border-panemu-green px-4 py-2.5 text-sm font-semibold text-panemu-green transition hover:bg-panemu-green-soft">
                                Lihat state verifikasi (DEMO)
                                <span class="material-symbols-outlined text-lg" aria-hidden="true">sync</span>
                            </a>
                        @elseif (in_array($state, ['failed', 'expired'], true))
                            <a href="{{ route('design-preview.payment.instruction', ['method' => $method, 'state' => 'pending']) }}" class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl border border-panemu-green px-4 py-2.5 text-sm font-semibold text-panemu-green transition hover:bg-panemu-green-soft">
                                Kembali ke state menunggu (DEMO)
                            </a>
                        @endif
                    </div>
                </section>
            </div>

            <aside class="h-fit rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5 lg:sticky lg:top-24 lg:col-span-4" aria-labelledby="instruction-summary-heading">
                <div class="flex items-start justify-between gap-2 border-b border-panemu-line pb-3">
                    <div>
                        <h2 id="instruction-summary-heading" class="font-display text-xl">Ringkasan Pesanan</h2>
                        <p class="mt-1 text-xs text-panemu-muted">Referensi: DEMO-0001</p>
                    </div>
                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-900">DEMO</span>
                </div>
                <div class="mt-3 space-y-2 border-b border-panemu-line pb-3 text-xs">
                    @foreach ($items as $item)
                        <div class="flex justify-between gap-3">
                            <span class="text-panemu-muted">{{ $item['name'] }} ({{ $item['quantity'] }})</span>
                            <span class="shrink-0 font-medium tabular-nums">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-3 space-y-2 text-xs">
                    <div class="flex justify-between gap-3"><span class="text-panemu-muted">Subtotal (DEMO)</span><span class="tabular-nums">Rp {{ number_format($subtotal, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-panemu-muted">Ongkir (DEMO)</span><span class="tabular-nums">Rp {{ number_format($shippingTotal, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between gap-3 text-panemu-green"><span>Diskon (DEMO)</span><span class="tabular-nums">− Rp {{ number_format($discount, 0, ',', '.') }}</span></div>
                </div>
                <div class="mt-4 flex items-baseline justify-between gap-3 border-t border-panemu-line pt-4">
                    <span class="text-sm font-semibold">Total (DEMO)</span>
                    <span class="font-display text-lg font-bold tabular-nums text-panemu-green">Rp {{ number_format($total, 0, ',', '.') }}</span>
                </div>
                <p class="mt-3 text-xs leading-5 text-panemu-muted">Alamat, produk, jumlah, harga, biaya, dan referensi pesanan di panel ini adalah data pratinjau.</p>
            </aside>
        </div>
    </main>
@endsection
