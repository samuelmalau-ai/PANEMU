@extends('layouts.panel')

@section('title', 'Pesanan Penjualan — PANEMU')
@section('page_heading', 'Pesanan Penjualan')
@section('page_subheading', 'Konfirmasi ongkir dan tinjau seller order milik toko Anda.')

@section('content')
    <div class="mx-auto max-w-5xl space-y-4">
        @forelse ($orders as $order)
            <a href="{{ route('checkouts.show', $order->checkout_transaction_id) }}" class="block rounded-2xl border border-panemu-line bg-white p-4 shadow-sm transition hover:border-panemu-green sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-panemu-muted">{{ $order->checkoutTransaction->checkout_number }}</p>
                        <p class="mt-1 font-semibold text-panemu-ink">Pembeli: {{ $order->checkoutTransaction->buyer->name }}</p>
                        <p class="mt-1 text-sm text-panemu-muted">{{ $order->items->count() }} item · {{ $order->created_at->format('d M Y, H:i') }}</p>
                    </div>
                    <span class="rounded-full bg-panemu-green-soft px-3 py-1 text-xs font-semibold text-panemu-green-ink">{{ str_replace('_', ' ', ucfirst($order->status)) }}</span>
                </div>
                <p class="mt-4 font-display text-xl text-panemu-ink">Subtotal Rp {{ number_format($order->product_subtotal_idr, 0, ',', '.') }}</p>
            </a>
        @empty
            <section class="rounded-2xl border border-panemu-line bg-white p-8 text-center shadow-sm">
                <h2 class="font-display text-lg text-panemu-ink">Belum ada pesanan penjualan</h2>
                <p class="mt-2 text-sm text-panemu-muted">Seller order baru muncul setelah pembeli memulai checkout.</p>
            </section>
        @endforelse

        {{ $orders->links() }}
    </div>
@endsection
