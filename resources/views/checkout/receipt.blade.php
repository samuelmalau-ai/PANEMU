@extends('layouts.panel')

@section('title', 'Bukti Transaksi — PANEMU')
@section('meta_description', 'Bukti transaksi pembayaran PANEMU.')
@section('page_heading', 'Pembayaran Berhasil!')
@section('page_subheading', 'Terima kasih telah bertransaksi melalui PANEMU.')

@push('styles')
    <style>
        @media print {
            /* Cetak hanya isi bukti transaksi. */
            body { background: #fff !important; }
            #panel-sidebar,
            #panel-backdrop,
            #panel-open-btn,
            body > div > div > main > header,
            x-navigation\:marketplace-header,
            [data-panel-header],
            [data-print-hide] { display: none !important; }

            main { padding: 0 !important; margin: 0 !important; max-width: none !important; }
            .receipt-shell { border: 0 !important; box-shadow: none !important; }
            .receipt-paper { border: 1px solid #CBD5E1 !important; box-shadow: none !important; border-radius: 0 !important; }
            .receipt-section { break-inside: avoid; page-break-inside: avoid; }
            .receipt-break { page-break-before: always; }
            a { text-decoration: none !important; color: inherit !important; }
            @page { size: A4; margin: 14mm; }
        }
    </style>
@endpush

@section('content')
    @php
        use App\Support\PaymentStatusPresenter;
        use App\Support\IndonesianDate;

        $sellerOrders = $checkout->orders;
        $quantityTotal = $sellerOrders->flatMap->items->sum(fn ($item) => (float) $item->quantity);
    @endphp

    <div class="mx-auto w-full max-w-4xl space-y-4 receipt-shell">
        <div class="flex flex-wrap items-center justify-between gap-3" data-print-hide>
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.12em] text-panemu-green">Transaksi lunas</p>
                <p class="mt-1 text-sm text-panemu-muted">Bukti ini dibuat otomatis oleh PANEMU dan dapat dicetak atau disimpan sebagai PDF.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2"
                >
                    <x-ui.icon name="print" class="h-4 w-4" />
                    Cetak Bukti Transaksi
                </button>
                <a href="{{ route('checkouts.show', $checkout) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-panemu-outline bg-white px-4 py-2.5 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                    Lihat Detail Pesanan
                </a>
                <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-panemu-outline bg-white px-4 py-2.5 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                    Kembali ke Beranda
                </a>
            </div>
        </div>

        <article class="receipt-paper overflow-hidden rounded-2xl border border-panemu-line bg-white shadow-sm">
            <header class="border-b-4 border-panemu-green bg-panemu-green-soft/40 px-5 py-5 sm:px-8">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <x-ui.brand-logo :href="route('home')" :show-tagline="false" size="md" />
                        <p class="mt-2 text-xs text-panemu-muted">Marketplace hasil pertanian — petani, pembeli, dan reseller.</p>
                    </div>
                    <div class="text-left sm:text-right">
                        <p class="font-display text-lg text-panemu-green">Pembayaran Berhasil!</p>
                        <p class="mt-0.5 text-xs text-panemu-muted">Terima kasih telah bertransaksi melalui PANEMU.</p>
                        <span class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold uppercase tracking-wide text-emerald-800">
                            <x-ui.icon name="check_circle" class="h-3.5 w-3.5" />
                            Lunas
                        </span>
                    </div>
                </div>
            </header>

            <section class="receipt-section grid gap-4 border-b border-panemu-line px-5 py-5 text-sm sm:grid-cols-2 sm:px-8">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-panemu-muted">Nomor transaksi</p>
                    <p class="mt-1 font-display text-base text-panemu-ink">{{ $checkout->checkout_number }}</p>
                    @if ($payment?->provider_transaction_id)
                        <p class="mt-2 text-xs text-panemu-muted">ID transaksi Midtrans: <span class="font-medium text-panemu-ink">{{ $payment->provider_transaction_id }}</span></p>
                    @endif
                </div>
                <dl class="space-y-1.5 sm:text-right">
                    <div class="flex justify-between gap-3 sm:justify-end">
                        <dt class="text-panemu-muted">Tanggal pembayaran</dt>
                        <dd class="font-semibold text-panemu-ink">{{ IndonesianDate::dateTimeWithDay($paidAt) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 sm:justify-end">
                        <dt class="text-panemu-muted">Metode pembayaran</dt>
                        <dd class="font-semibold text-panemu-ink">{{ PaymentStatusPresenter::paymentMethodLabel($payment) }}</dd>
                    </div>
                    <div class="flex justify-between gap-3 sm:justify-end">
                        <dt class="text-panemu-muted">Status pembayaran</dt>
                        <dd class="font-bold uppercase tracking-wide text-emerald-700">Lunas</dd>
                    </div>
                </dl>
            </section>

            <section class="receipt-section grid gap-4 border-b border-panemu-line px-5 py-5 text-sm sm:grid-cols-2 sm:px-8">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-panemu-muted">Pembeli</p>
                    <p class="mt-1 font-semibold text-panemu-ink">{{ $checkout->buyer->name }}</p>
                    @if ($checkout->buyer->email)
                        <p class="mt-0.5 break-words text-panemu-muted">{{ $checkout->buyer->email }}</p>
                    @endif
                </div>
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-panemu-muted">Alamat pengiriman</p>
                    <p class="mt-1 whitespace-pre-line text-panemu-muted">{{ $checkout->shipping_address_snapshot }}</p>
                </div>
            </section>

            <section class="receipt-section px-5 py-5 sm:px-8">
                <h2 class="font-display text-base text-panemu-ink">Rincian pesanan</h2>
                <p class="mt-0.5 text-xs text-panemu-muted">Satu pembayaran untuk {{ $sellerOrders->count() }} penjual. Status tiap pesanan ditampilkan terpisah dari status pembayaran.</p>

                @foreach ($sellerOrders as $index => $order)
                    <div @class(['receipt-section mt-4 rounded-xl border border-panemu-line', 'receipt-break' => $index > 0 && $index % 3 === 0])>
                        <div class="flex flex-wrap items-start justify-between gap-2 border-b border-panemu-line bg-panemu-surface px-4 py-3">
                            <div class="min-w-0">
                                <p class="text-[11px] font-bold uppercase tracking-wide text-panemu-muted">Penjual {{ $index + 1 }}</p>
                                <p class="font-semibold text-panemu-ink">{{ $order->seller_name_snapshot }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-[11px] text-panemu-muted">Status pesanan</p>
                                <p class="text-xs font-semibold text-panemu-ink">{{ PaymentStatusPresenter::orderStatusLabel($order->status) }}</p>
                            </div>
                        </div>

                        <div class="divide-y divide-panemu-line px-4">
                            @foreach ($order->items as $item)
                                <div class="flex items-start justify-between gap-3 py-3 text-sm">
                                    <div class="min-w-0">
                                        <p class="font-medium text-panemu-ink">{{ $item->product_name_snapshot }}</p>
                                        <p class="mt-0.5 text-xs text-panemu-muted">
                                            {{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }} {{ $item->unit_code_snapshot }}
                                            × Rp {{ number_format($item->unit_price_idr, 0, ',', '.') }}
                                        </p>
                                    </div>
                                    <p class="shrink-0 font-semibold tabular-nums text-panemu-ink">Rp {{ number_format($item->line_total_idr, 0, ',', '.') }}</p>
                                </div>
                            @endforeach
                        </div>

                        <dl class="space-y-1.5 border-t border-panemu-line px-4 py-3 text-sm">
                            <div class="flex justify-between gap-3">
                                <dt class="text-panemu-muted">Subtotal produk</dt>
                                <dd class="tabular-nums text-panemu-ink">Rp {{ number_format($order->product_subtotal_idr, 0, ',', '.') }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-panemu-muted">Ongkos kirim{{ $order->shipping_method ? ' · '.$order->shipping_method : '' }}</dt>
                                <dd class="tabular-nums text-panemu-ink">Rp {{ number_format((int) $order->shipping_fee_idr, 0, ',', '.') }}</dd>
                            </div>
                            @if ($order->estimated_delivery)
                                <div class="flex justify-between gap-3 text-xs">
                                    <dt class="text-panemu-muted">Estimasi pengiriman</dt>
                                    <dd class="text-panemu-muted">{{ $order->estimated_delivery }}</dd>
                                </div>
                            @endif
                            <div class="flex justify-between gap-3 border-t border-panemu-line pt-1.5 font-semibold">
                                <dt class="text-panemu-ink">Subtotal penjual ini</dt>
                                <dd class="tabular-nums text-panemu-ink">Rp {{ number_format($order->total_amount_idr, 0, ',', '.') }}</dd>
                            </div>
                        </dl>
                    </div>
                @endforeach
            </section>

            <section class="receipt-section border-t-2 border-panemu-green bg-panemu-surface px-5 py-5 sm:px-8">
                <dl class="ml-auto w-full max-w-sm space-y-2 text-sm">
                    <div class="flex justify-between gap-3">
                        <dt class="text-panemu-muted">Subtotal produk ({{ $sellerOrders->flatMap->items->count() }} item)</dt>
                        <dd class="tabular-nums text-panemu-ink">Rp {{ number_format($checkout->product_subtotal_idr, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-panemu-muted">Total ongkos kirim</dt>
                        <dd class="tabular-nums text-panemu-ink">Rp {{ number_format($checkout->shipping_total_idr, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex items-baseline justify-between gap-3 border-t border-panemu-outline pt-2">
                        <dt class="font-display text-base text-panemu-ink">Total pembayaran</dt>
                        <dd class="font-display text-xl font-bold tabular-nums text-panemu-green">Rp {{ number_format($checkout->total_amount_idr, 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </section>

            <footer class="receipt-section border-t border-panemu-line px-5 py-4 text-xs leading-5 text-panemu-muted sm:px-8">
                <p>Bukti ini mencatat pembayaran yang telah diverifikasi melalui notifikasi Midtrans, bukan bukti pengiriman atau penerimaan barang. Status pesanan masing-masing penjual dapat berbeda.</p>
                <p class="mt-1">Dokumen dibuat oleh sistem PANEMU pada {{ IndonesianDate::dateTime(now()) }}. Simpan bukti ini untuk keperluan layanan purna jual.</p>
            </footer>
        </article>

        <p class="text-center text-xs text-panemu-muted" data-print-hide>
            Gunakan “Cetak Bukti Transaksi” lalu pilih “Simpan sebagai PDF” pada dialog print browser.
        </p>
    </div>
@endsection