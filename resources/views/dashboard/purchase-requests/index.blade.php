@extends('layouts.panel')

@section('title', 'Permintaan Pembelian Saya — PANEMU')
@section('page_heading', 'Permintaan Pembelian Saya')
@section('page_subheading', 'Pantau tanggapan seller atas permintaan yang Anda kirim.')

@section('content')
    @if (session('status'))
        <x-ui.alert type="success" :messages="[session('status')]" />
    @endif
    @if ($errors->any())
        <x-ui.alert type="error" title="Permintaan belum berhasil diproses." :messages="$errors->all()" />
    @endif

    <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="buyer-requests-heading">
        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-panemu-line pb-4">
            <div>
                <h2 id="buyer-requests-heading" class="font-display text-lg text-panemu-ink">Riwayat permintaan</h2>
                <p class="mt-1 text-sm text-panemu-muted">Permintaan pembelian tidak mencatat pembayaran atau reservasi stok.</p>
            </div>
            <a href="{{ route('cart.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-panemu-green px-3.5 py-2 text-sm font-semibold text-panemu-green hover:bg-panemu-green-soft">Kembali ke keranjang</a>
        </div>

        <form method="GET" action="{{ route('purchase-requests.index') }}" class="flex flex-wrap items-end gap-3 py-4">
            <div>
                <label for="status" class="mb-1 block text-xs font-semibold text-panemu-muted">Filter status</label>
                <select id="status" name="status" class="min-w-52 rounded-xl border border-panemu-outline bg-white px-3 py-2.5 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                    <option value="">Semua status</option>
                    @foreach ($statusLabels as $status => $label)
                        <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-panemu-green px-4 py-2 text-sm font-semibold text-white hover:bg-panemu-green-dark">Terapkan</button>
            @if ($selectedStatus)
                <a href="{{ route('purchase-requests.index') }}" class="inline-flex min-h-10 items-center text-sm font-semibold text-panemu-green hover:underline">Hapus filter</a>
            @endif
        </form>

        @if ($requests->isEmpty())
            <div class="rounded-xl bg-panemu-surface px-5 py-12 text-center">
                <x-ui.icon name="shopping_cart" class="mx-auto h-10 w-10 text-panemu-green" />
                <h3 class="mt-3 font-display text-lg text-panemu-ink">Belum ada permintaan pembelian</h3>
                <p class="mt-1 text-sm text-panemu-muted">Produk yang Anda kirim dari keranjang akan muncul di sini.</p>
                <a href="{{ route('home') }}#produk" class="mt-4 inline-flex min-h-10 items-center rounded-xl bg-panemu-green px-4 py-2 text-sm font-semibold text-white hover:bg-panemu-green-dark">Jelajahi produk</a>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($requests as $purchaseRequest)
                    @php
                        $badgeClass = match ($purchaseRequest->status) {
                            'pending' => 'bg-amber-50 text-amber-800',
                            'accepted' => 'bg-blue-50 text-blue-800',
                            'rejected', 'cancelled' => 'bg-rose-50 text-rose-800',
                            'completed' => 'bg-emerald-50 text-emerald-800',
                        };
                    @endphp
                    <article class="rounded-xl border border-panemu-line p-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold text-panemu-green">{{ $purchaseRequest->reference() }}</p>
                                <h3 class="mt-1 font-semibold text-panemu-ink">{{ $purchaseRequest->items->first()?->product_name ?? 'Produk dihapus' }}</h3>
                                @if ($purchaseRequest->items->count() > 1)
                                    <p class="mt-1 text-xs text-panemu-muted">dan {{ $purchaseRequest->items->count() - 1 }} produk lainnya</p>
                                @endif
                            </div>
                            <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $badgeClass }}">{{ $statusLabels[$purchaseRequest->status] }}</span>
                        </div>
                        <div class="mt-3 flex flex-wrap items-end justify-between gap-3 border-t border-panemu-line pt-3">
                            <div class="text-xs text-panemu-muted">
                                <p>Seller: {{ $purchaseRequest->seller->name }}</p>
                                <p class="mt-1">{{ $purchaseRequest->created_at->format('d M Y, H:i') }} · Nilai indikatif Rp {{ number_format($purchaseRequest->total_amount_idr, 0, ',', '.') }}</p>
                            </div>
                            <a href="{{ route('purchase-requests.show', $purchaseRequest) }}" class="inline-flex min-h-9 items-center rounded-lg px-3 py-2 text-sm font-semibold text-panemu-green hover:bg-panemu-green-soft">Lihat detail</a>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-4">{{ $requests->links() }}</div>
        @endif
    </section>
@endsection
