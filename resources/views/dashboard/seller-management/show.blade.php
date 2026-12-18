@extends('layouts.panel')

@section('title', 'Detail Permintaan — PANEMU')
@section('page_heading', 'Detail Permintaan')
@section('page_subheading', $purchaseRequest->reference().' · Dikirim '.$purchaseRequest->created_at->format('d M Y, H:i'))

@section('content')
    @if (session('status'))
        <x-ui.alert type="success" :messages="[session('status')]" />
    @endif
    @if ($errors->any())
        <x-ui.alert type="error" title="Perubahan status belum berhasil." :messages="$errors->all()" />
    @endif

    @php
        $badgeClass = match ($purchaseRequest->status) {
            'pending' => 'bg-amber-50 text-amber-800',
            'accepted' => 'bg-blue-50 text-blue-800',
            'rejected', 'cancelled' => 'bg-rose-50 text-rose-800',
            'completed' => 'bg-emerald-50 text-emerald-800',
        };
    @endphp

    <div class="mx-auto max-w-5xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('seller.management.index') }}" class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-panemu-line bg-white px-3.5 py-2 text-sm font-semibold text-panemu-green hover:border-panemu-green">
                <x-ui.icon name="arrow_back" class="h-4 w-4" />
                Kembali ke daftar
            </a>
            <span class="inline-flex rounded-full px-3 py-1.5 text-sm font-semibold {{ $badgeClass }}">{{ $statusLabels[$purchaseRequest->status] }}</span>
        </div>

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1.5fr)_minmax(17rem,0.8fr)]">
            <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="items-heading">
                <div class="flex items-start justify-between gap-3 border-b border-panemu-line pb-4">
                    <div>
                        <h2 id="items-heading" class="font-display text-lg text-panemu-ink">Produk yang diminta</h2>
                        <p class="mt-1 text-sm text-panemu-muted">Snapshot nama, jumlah, dan harga saat permintaan dikirim.</p>
                    </div>
                    <x-ui.icon name="inventory_2" class="h-6 w-6 shrink-0 text-panemu-green" />
                </div>

                <div class="divide-y divide-panemu-line">
                    @foreach ($purchaseRequest->items as $item)
                        <article class="flex flex-col gap-3 py-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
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

            <div class="space-y-5">
                <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="buyer-heading">
                    <h2 id="buyer-heading" class="font-display text-lg text-panemu-ink">Informasi pembeli</h2>
                    <p class="mt-3 text-sm font-semibold text-panemu-ink">{{ $purchaseRequest->buyer->name }}</p>
                    <p class="mt-1 text-xs leading-5 text-panemu-muted">Informasi kontak pribadi tidak ditampilkan di halaman ini. Gunakan percakapan PANEMU untuk komunikasi lebih lanjut.</p>
                    <a href="{{ route('conversations.index') }}" class="mt-4 inline-flex min-h-10 items-center gap-2 rounded-xl border border-panemu-green px-3.5 py-2 text-sm font-semibold text-panemu-green hover:bg-panemu-green-soft">
                        <x-ui.icon name="chat" class="h-[18px] w-[18px]" />
                        Buka Chat PANEMU
                    </a>
                </section>

                <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="actions-heading">
                    <h2 id="actions-heading" class="font-display text-lg text-panemu-ink">Tindakan</h2>
                    @if ($purchaseRequest->status === 'pending')
                        <p class="mt-1 text-xs leading-5 text-panemu-muted">Penerimaan mencatat permintaan sebagai diproses. Pastikan ketersediaan secara terpisah karena stok tidak direservasi.</p>
                        <div class="mt-4 grid gap-2">
                            <form method="POST" action="{{ route('seller.management.status', $purchaseRequest) }}">
                                @csrf
                                <input type="hidden" name="action" value="accept">
                                <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white hover:bg-panemu-green-dark">Terima permintaan</button>
                            </form>
                            <form method="POST" action="{{ route('seller.management.status', $purchaseRequest) }}" class="space-y-2">
                                @csrf
                                <input type="hidden" name="action" value="reject">
                                <label for="reject-reason" class="block text-xs font-semibold text-panemu-muted">Alasan penolakan <span class="text-rose-600">*</span></label>
                                <textarea id="reject-reason" name="reason" rows="3" maxlength="1000" required placeholder="Jelaskan alasan penolakan kepada pembeli." class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">{{ old('reason') }}</textarea>
                                <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-rose-300 px-4 py-2.5 text-sm font-semibold text-rose-700 hover:bg-rose-50">Tolak permintaan</button>
                            </form>
                        </div>
                    @elseif ($purchaseRequest->status === 'accepted')
                        <p class="mt-1 text-xs leading-5 text-panemu-muted">Tandai selesai hanya setelah pemenuhan permintaan benar-benar diselesaikan.</p>
                        <form method="POST" action="{{ route('seller.management.status', $purchaseRequest) }}" class="mt-4">
                            @csrf
                            <input type="hidden" name="action" value="complete">
                            <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white hover:bg-panemu-green-dark">Tandai selesai</button>
                        </form>
                    @else
                        <p class="mt-2 rounded-xl bg-panemu-surface p-3 text-sm text-panemu-muted">Tidak ada tindakan yang tersedia untuk status ini.</p>
                    @endif
                </section>
            </div>
        </div>

        <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="history-heading">
            <h2 id="history-heading" class="font-display text-lg text-panemu-ink">Riwayat status</h2>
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
                            <p class="mt-1 text-xs text-panemu-muted">Oleh {{ $history->actor?->name ?? 'Akun PANEMU' }}</p>
                            @if ($history->note)
                                <p class="mt-2 whitespace-pre-line rounded-lg bg-panemu-surface p-3 text-sm text-panemu-ink">{{ $history->note }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>

        <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-5 text-amber-900">
            Ini adalah catatan permintaan pembelian, bukan bukti pembayaran atau pesanan berbayar. PANEMU belum memproses pembayaran, escrow, pengiriman, maupun reservasi stok untuk permintaan ini.
        </p>
    </div>
@endsection
