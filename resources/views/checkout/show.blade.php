@extends('layouts.panel')

@section('title', 'Detail Checkout — PANEMU')
@section('page_heading', 'Detail Checkout')
@section('page_subheading', $checkout->checkout_number)

@section('content')
    @php
        use App\Support\PaymentStatusPresenter;

        $isBuyer = $checkout->buyer_id === $user->id;
        $statusLabels = [
            'awaiting_shipping_confirmation' => 'Menunggu konfirmasi ongkir',
            'pending_payment' => 'Menunggu pembayaran',
            'paid' => 'Pembayaran berhasil diverifikasi',
            'closed_unpaid' => 'Checkout ditutup tanpa pembayaran',
            'expired' => 'Kedaluwarsa',
            'cancelled' => 'Dibatalkan',
            'reconciliation_required' => 'Perlu rekonsiliasi pembayaran',
        ];
        $paymentState = PaymentStatusPresenter::state($checkout);
        $isPaid = PaymentStatusPresenter::isPaid($checkout);
    @endphp

    <div class="mx-auto max-w-5xl space-y-5">
        @if (session('status'))
            <x-ui.alert type="success" :messages="[session('status')]" />
        @endif
        @if ($errors->any())
            <x-ui.alert type="error" title="Checkout belum berhasil diproses." :messages="$errors->all()" />
        @endif

        <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-panemu-muted">{{ $checkout->checkout_number }}</p>
                    <h2 class="mt-1 font-display text-xl text-panemu-ink">{{ $statusLabels[$checkout->status] ?? ucfirst($checkout->status) }}</h2>
                    <p class="mt-1 text-sm text-panemu-muted">Dibuat {{ $checkout->created_at->format('d M Y, H:i') }} · {{ $checkout->source_type === 'negotiation' ? 'Dari kesepakatan negosiasi' : 'Dari keranjang' }}</p>
                </div>
                @if ($checkout->status === 'awaiting_shipping_confirmation')
                    <p class="rounded-xl bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800">Konfirmasi ongkir sebelum {{ $checkout->shipping_deadline_at->format('d M Y, H:i') }}</p>
                @elseif ($checkout->status === 'pending_payment')
                    <p class="rounded-xl bg-amber-50 px-3 py-2 text-sm font-semibold text-amber-800">Batas pembayaran {{ $checkout->expires_at->format('d M Y, H:i') }}</p>
                @endif
            </div>
            @if ($checkout->failure_reason)
                <p class="mt-4 rounded-xl bg-rose-50 p-3 text-sm text-rose-800">{{ $checkout->failure_reason }}</p>
            @endif
            @if ($isBuyer)
                <div class="mt-5 border-t border-panemu-line pt-4">
                    <h3 class="text-sm font-semibold text-panemu-ink">Alamat pengiriman tersimpan pada checkout</h3>
                    <p class="mt-1 whitespace-pre-line text-sm text-panemu-muted">{{ $checkout->shipping_address_snapshot }}</p>
                </div>
            @endif
        </section>

        @foreach ($checkout->orders as $order)
            <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-6">
                <header class="flex flex-wrap items-start justify-between gap-3 border-b border-panemu-line pb-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-panemu-muted">Seller order</p>
                        <h3 class="mt-1 font-semibold text-panemu-ink">{{ $order->seller_name_snapshot }}</h3>
                        @if ($isBuyer)
                            <p class="mt-1 text-sm text-panemu-muted">Seller: {{ $order->seller->name }}</p>
                        @endif
                    </div>
                    <span class="rounded-full bg-panemu-green-soft px-3 py-1 text-xs font-semibold text-panemu-green-ink">{{ str_replace('_', ' ', ucfirst($order->status)) }}</span>
                </header>

                <div class="divide-y divide-panemu-line">
                    @foreach ($order->items as $item)
                        <article class="flex flex-wrap items-start justify-between gap-3 py-4">
                            <div>
                                <h4 class="font-semibold text-panemu-ink">{{ $item->product_name_snapshot }}</h4>
                                <p class="mt-1 text-sm text-panemu-muted">{{ $item->quantity }} {{ $item->unit_code_snapshot }} × Rp {{ number_format($item->unit_price_idr, 0, ',', '.') }}</p>
                            </div>
                            <p class="font-semibold tabular-nums text-panemu-ink">Rp {{ number_format($item->line_total_idr, 0, ',', '.') }}</p>
                        </article>
                    @endforeach
                </div>

                <div class="space-y-2 border-t border-panemu-line pt-4 text-sm">
                    <div class="flex justify-between gap-3"><span class="text-panemu-muted">Subtotal produk</span><strong>Rp {{ number_format($order->product_subtotal_idr, 0, ',', '.') }}</strong></div>
                    @if ($order->shipping_confirmed_at)
                        <div class="flex justify-between gap-3"><span class="text-panemu-muted">Ongkir · {{ $order->shipping_method }}</span><strong>Rp {{ number_format($order->shipping_fee_idr, 0, ',', '.') }}</strong></div>
                        <p class="text-xs text-panemu-muted">Estimasi: {{ $order->estimated_delivery }}</p>
                    @endif
                    @if ($order->shipping_confirmation_note)
                        <p class="text-xs text-panemu-muted">Catatan ongkir: {{ $order->shipping_confirmation_note }}</p>
                    @endif
                    @if ($order->shipping_confirmed_at === null && $checkout->status === 'awaiting_shipping_confirmation' && ! $isBuyer)
                        <form method="POST" action="{{ route('checkouts.shipping.confirm', [$checkout, $order]) }}" class="mt-4 grid gap-3 border-t border-panemu-line pt-4 sm:grid-cols-2">
                            @csrf
                            <div>
                                <label for="shipping-method-{{ $order->id }}" class="mb-1 block text-xs font-semibold text-panemu-ink">Metode pengiriman</label>
                                <input id="shipping-method-{{ $order->id }}" name="shipping_method" maxlength="80" required class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm" placeholder="Contoh: Kurir toko atau pickup">
                            </div>
                            <div>
                                <label for="shipping-fee-{{ $order->id }}" class="mb-1 block text-xs font-semibold text-panemu-ink">Ongkir final (Rp)</label>
                                <input id="shipping-fee-{{ $order->id }}" name="shipping_fee_idr" type="number" min="0" step="1" required class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="shipping-estimate-{{ $order->id }}" class="mb-1 block text-xs font-semibold text-panemu-ink">Estimasi pengiriman/pickup</label>
                                <input id="shipping-estimate-{{ $order->id }}" name="estimated_delivery" maxlength="120" required class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm" placeholder="Contoh: 2–3 hari kerja">
                            </div>
                            <div class="sm:col-span-2">
                                <label for="shipping-note-{{ $order->id }}" class="mb-1 block text-xs font-semibold text-panemu-ink">Catatan untuk pembeli (opsional)</label>
                                <textarea id="shipping-note-{{ $order->id }}" name="shipping_confirmation_note" rows="2" maxlength="1000" class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm"></textarea>
                            </div>
                            <button type="submit" class="rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white hover:bg-panemu-green-dark sm:col-span-2">Konfirmasi ongkir</button>
                        </form>
                    @elseif ($order->shipping_confirmed_at === null && $checkout->status === 'awaiting_shipping_confirmation' && $isBuyer)
                        <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Menunggu penjual mengonfirmasi ongkir. Belum ada stok yang direservasi dan pembayaran belum tersedia.</p>
                    @endif
                </div>
            </section>
        @endforeach

        <section class="rounded-2xl border border-panemu-green/20 bg-white p-4 shadow-sm sm:p-6">
            <h2 class="font-display text-lg text-panemu-ink">Ringkasan checkout</h2>
            <div class="mt-4 space-y-2 border-t border-panemu-line pt-4 text-sm">
                <div class="flex justify-between gap-3"><span class="text-panemu-muted">Subtotal produk</span><strong>Rp {{ number_format($checkout->product_subtotal_idr, 0, ',', '.') }}</strong></div>
                <div class="flex justify-between gap-3"><span class="text-panemu-muted">Total ongkir terkonfirmasi</span><strong>Rp {{ number_format($checkout->shipping_total_idr, 0, ',', '.') }}</strong></div>
                <div class="flex justify-between gap-3 border-t border-panemu-line pt-3 text-base"><span class="font-semibold text-panemu-ink">Total</span><strong class="text-panemu-green">Rp {{ number_format($checkout->total_amount_idr, 0, ',', '.') }}</strong></div>
            </div>

            @if ($checkout->status === 'pending_payment' && $isBuyer)
                <a href="{{ route('checkouts.payment', $checkout) }}" class="mt-5 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-panemu-green-dark">
                    <x-ui.icon name="shopping_basket" class="h-4 w-4" />
                    Selesaikan pembayaran
                </a>
                <a href="{{ route('checkouts.status', $checkout) }}" class="mt-2 inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-panemu-outline px-4 py-2.5 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                    Lihat status pembayaran
                </a>
                <p class="mt-2 text-center text-xs text-panemu-muted">Status pembayaran hanya ditetapkan setelah notifikasi Midtrans diverifikasi oleh server PANEMU.</p>
            @elseif ($isPaid)
                <p class="mt-4 rounded-xl bg-emerald-50 p-3 text-sm font-semibold text-emerald-800">Pembayaran berhasil diverifikasi. Seller order diproses secara terpisah.</p>
                @if ($isBuyer)
                    <a href="{{ route('checkouts.receipt', $checkout) }}" class="mt-3 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-panemu-green-dark">
                        <x-ui.icon name="receipt_long" class="h-4 w-4" />
                        Lihat bukti transaksi
                    </a>
                @endif
            @elseif ($checkout->status === 'reconciliation_required')
                <p class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900">Pembayaran perlu diperiksa oleh PANEMU sebelum seller order dapat diproses.</p>
                @if ($isBuyer)
                    <a href="{{ route('checkouts.status', $checkout) }}" class="mt-3 inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-panemu-outline px-4 py-2.5 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                        Lihat status pembayaran
                    </a>
                @endif
            @elseif (in_array($checkout->status, ['expired', 'closed_unpaid', 'cancelled'], true) && $isBuyer)
                <a href="{{ route('checkouts.status', $checkout) }}" class="mt-4 inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-panemu-outline px-4 py-2.5 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                    Lihat status pembayaran
                </a>
            @endif
        </section>

        <a href="{{ $isBuyer ? route('checkouts.index') : route('seller.orders.index') }}" class="inline-flex text-sm font-semibold text-panemu-green hover:underline">
            {{ $isBuyer ? 'Kembali ke checkout saya' : 'Kembali ke pesanan penjualan' }}
        </a>
    </div>
@endsection
