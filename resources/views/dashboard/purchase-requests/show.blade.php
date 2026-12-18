@extends('layouts.panel')

@section('title', 'Detail Permintaan Pembelian — PANEMU')
@section('page_heading', 'Detail Permintaan Pembelian')
@section('page_subheading', $purchaseRequest->reference().' · Dikirim '.$purchaseRequest->created_at->format('d M Y, H:i'))

@section('content')
    @if (session('status'))
        <x-ui.alert type="success" :messages="[session('status')]" />
    @endif
    @if ($errors->any())
        <x-ui.alert type="error" title="Permintaan belum berhasil diproses." :messages="$errors->all()" />
    @endif

    @php
        $badgeClass = match ($purchaseRequest->status) {
            'pending' => 'bg-amber-50 text-amber-800',
            'accepted' => 'bg-blue-50 text-blue-800',
            'rejected', 'cancelled' => 'bg-rose-50 text-rose-800',
            'completed' => 'bg-emerald-50 text-emerald-800',
        };
    @endphp

    <div class="mx-auto max-w-4xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('purchase-requests.index') }}" class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-panemu-line bg-white px-3.5 py-2 text-sm font-semibold text-panemu-green hover:border-panemu-green">
                <x-ui.icon name="arrow_back" class="h-4 w-4" />
                Kembali ke permintaan saya
            </a>
            <span class="inline-flex rounded-full px-3 py-1.5 text-sm font-semibold {{ $badgeClass }}">{{ $statusLabels[$purchaseRequest->status] }}</span>
        </div>

        <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="requested-products-heading">
            <div class="border-b border-panemu-line pb-4">
                <h2 id="requested-products-heading" class="font-display text-lg text-panemu-ink">Produk yang diminta</h2>
                <p class="mt-1 text-sm text-panemu-muted">Rincian harga dan jumlah disimpan sebagai snapshot saat permintaan dikirim.</p>
            </div>
            <div class="divide-y divide-panemu-line">
                @foreach ($purchaseRequest->items as $item)
                    <article class="flex flex-col gap-3 py-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <h3 class="font-semibold text-panemu-ink">{{ $item->product_name }}</h3>
                            <p class="mt-1 text-sm text-panemu-muted">Jumlah: {{ number_format((float) $item->quantity, 3, ',', '.') }} {{ $item->unit_code }}</p>
                            <p class="mt-1 text-xs text-panemu-muted">Harga snapshot: Rp {{ number_format($item->unit_price_idr, 0, ',', '.') }}/{{ $item->unit_code }}</p>
                        </div>
                        <p class="shrink-0 text-sm font-bold text-panemu-ink">Rp {{ number_format($item->line_total_idr, 0, ',', '.') }}</p>
                    </article>
                @endforeach
            </div>
            <div class="flex items-center justify-between border-t border-panemu-line pt-4 text-sm">
                <span class="font-semibold text-panemu-ink">Total indikatif</span>
                <span class="font-display text-lg text-panemu-green">Rp {{ number_format($purchaseRequest->total_amount_idr, 0, ',', '.') }}</span>
            </div>
        </section>

        <div class="grid gap-5 lg:grid-cols-2">
            <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="seller-info-heading">
                <h2 id="seller-info-heading" class="font-display text-lg text-panemu-ink">Seller</h2>
                <p class="mt-3 text-sm font-semibold text-panemu-ink">{{ $purchaseRequest->seller->name }}</p>
                <p class="mt-1 text-xs leading-5 text-panemu-muted">Informasi kontak pribadi tidak ditampilkan. Lanjutkan komunikasi melalui kanal PANEMU.</p>
                <a href="{{ route('conversations.index') }}" class="mt-4 inline-flex min-h-10 items-center gap-2 rounded-xl border border-panemu-green px-3.5 py-2 text-sm font-semibold text-panemu-green hover:bg-panemu-green-soft">
                    <x-ui.icon name="chat" class="h-[18px] w-[18px]" />
                    Buka Chat PANEMU
                </a>
            </section>

            @if ($canCancel)
                <section class="rounded-2xl border border-rose-200 bg-white p-4 shadow-sm sm:p-5" aria-labelledby="cancel-heading">
                    <h2 id="cancel-heading" class="font-display text-lg text-panemu-ink">Batalkan permintaan</h2>
                    <p class="mt-1 text-xs leading-5 text-panemu-muted">Pembatalan hanya tersedia sebelum seller merespons.</p>
                    <form method="POST" action="{{ route('purchase-requests.cancel', $purchaseRequest) }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label for="cancel-note" class="mb-1 block text-xs font-semibold text-panemu-muted">Catatan (opsional)</label>
                            <textarea id="cancel-note" name="note" rows="2" maxlength="1000" class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">{{ old('note') }}</textarea>
                        </div>
                        <button type="submit" class="inline-flex min-h-10 w-full items-center justify-center rounded-xl border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50" onclick="return confirm('Batalkan permintaan pembelian ini?')">Batalkan permintaan</button>
                    </form>
                </section>
            @endif
        </div>

        <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="buyer-history-heading">
            <h2 id="buyer-history-heading" class="font-display text-lg text-panemu-ink">Riwayat status</h2>
            <ol class="mt-4 space-y-4">
                @foreach ($purchaseRequest->statusHistory as $history)
                    <li class="relative flex gap-3">
                        <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-panemu-green" aria-hidden="true"></span>
                        <div class="min-w-0 flex-1 border-b border-panemu-line pb-4 last:border-0 last:pb-0">
                            <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                                <p class="text-sm font-semibold text-panemu-ink">
                                    {{ $history->from_status ? $statusLabels[$history->from_status] : 'Permintaan dibuat' }}
                                    @if ($history->from_status)
                                        <span class="font-normal text-panemu-muted">→</span>
                                    @endif
                                    {{ $statusLabels[$history->to_status] }}
                                </p>
                                <time class="text-xs text-panemu-muted" datetime="{{ $history->created_at->toIso8601String() }}">{{ $history->created_at->format('d M Y, H:i') }}</time>
                            </div>
                            @if ($history->note)
                                <p class="mt-2 whitespace-pre-line rounded-lg bg-panemu-surface p-3 text-sm text-panemu-ink">{{ $history->note }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-5 text-amber-900">
            Catatan ini bukan pembayaran atau transaksi berbayar. PANEMU belum memproses pembayaran, escrow, pengiriman, maupun reservasi stok.
        </p>
    </div>
@endsection
