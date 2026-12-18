@extends('layouts.panel')

@section('title', 'Detail & Riwayat Penawaran — PANEMU')
@section('page_heading', 'Detail & Riwayat Penawaran')
@section('page_subheading', $conversation->product->name.' · '.$conversation->product->sellerName())

@section('content')
    @php
        $product = $conversation->product;
        $productImage = $product->images->first();
        $statusLabels = [
            'pending' => 'Menunggu Respons',
            'accepted' => 'Diterima',
            'rejected' => 'Ditolak',
            'countered' => 'Dibalas dengan Counteroffer',
            'cancelled' => 'Dibatalkan',
            'expired' => 'Kedaluwarsa',
        ];
        $eventLabels = [
            'submitted' => 'Penawaran Diajukan',
            'accepted' => 'Penawaran Diterima',
            'rejected' => 'Penawaran Ditolak',
            'countered' => 'Harga Balasan Diajukan',
            'cancelled' => 'Penawaran Dibatalkan',
            'expired' => 'Penawaran Kedaluwarsa',
        ];
        $sellerLocation = collect([$product->sellerCity(), $product->sellerProvince()])
            ->filter()
            ->implode(', ');
    @endphp

    <div class="mx-auto max-w-6xl space-y-5">
        <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div class="min-w-0">
                <nav aria-label="Breadcrumb" class="mb-2 flex flex-wrap items-center gap-1.5 text-xs text-panemu-muted">
                    <a href="{{ route('home') }}" class="hover:text-panemu-green">Beranda</a>
                    <span aria-hidden="true">›</span>
                    <a href="{{ route('conversations.index') }}" class="hover:text-panemu-green">Pesan</a>
                    <span aria-hidden="true">›</span>
                    <a href="{{ route('conversations.show', $conversation) }}" class="hover:text-panemu-green">Percakapan</a>
                    <span aria-hidden="true">›</span>
                    <a href="{{ route('conversations.offers.show', [$conversation, $offer]) }}" class="hover:text-panemu-green">Penawaran</a>
                    <span aria-hidden="true">›</span>
                    <span class="text-panemu-ink">Detail &amp; Riwayat</span>
                </nav>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full border border-panemu-line bg-white px-2.5 py-1 text-xs font-semibold text-panemu-ink">#OFF-{{ str_pad((string) $referenceOfferId, 3, '0', STR_PAD_LEFT) }}</span>
                    <span @class([
                        'rounded-full px-3 py-1 text-xs font-semibold',
                        'bg-amber-100 text-amber-800' => $overallStatus === 'pending',
                        'bg-emerald-100 text-emerald-800' => $overallStatus === 'accepted',
                        'bg-rose-100 text-rose-800' => $overallStatus === 'rejected',
                        'bg-panemu-surface text-panemu-muted' => in_array($overallStatus, ['countered', 'cancelled', 'expired'], true),
                    ])>{{ $statusLabels[$overallStatus] ?? $overallStatus }}</span>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('conversations.show', $conversation) }}" class="rounded-xl border border-panemu-line bg-white px-3.5 py-2 text-sm font-semibold text-panemu-ink hover:bg-panemu-surface">Kembali ke Percakapan</a>
                <a href="{{ route('conversations.offers.show', [$conversation, $offer]) }}" class="rounded-xl bg-panemu-green px-3.5 py-2 text-sm font-semibold text-white hover:bg-panemu-green-dark">Buka Halaman Penawaran</a>
            </div>
        </header>

        <section class="space-y-4 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-6">
            <div class="flex flex-col justify-between gap-4 border-b border-panemu-line pb-4 sm:flex-row sm:items-center">
                <div class="flex min-w-0 items-center gap-3">
                    @if ($productImage)
                        <img src="{{ \Illuminate\Support\Facades\Storage::url($productImage->path) }}" alt="{{ $productImage->alt_text ?: $product->name }}" class="h-16 w-16 shrink-0 rounded-xl border border-panemu-line object-cover">
                    @else
                        <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-xl bg-panemu-green-soft text-panemu-green" aria-label="Foto produk belum tersedia">
                            <x-ui.icon name="eco" class="h-7 w-7" />
                        </span>
                    @endif
                    <div class="min-w-0">
                        <h2 class="truncate font-semibold text-panemu-ink">{{ $product->name }}</h2>
                        <p class="mt-1 text-xs text-panemu-muted">Penjual: {{ $product->sellerName() }} · Pembeli: {{ $conversation->buyer->name }}</p>
                        <p class="mt-1 text-xs text-panemu-muted">{{ $sellerLocation !== '' ? $sellerLocation : 'Lokasi belum dicantumkan' }}</p>
                        <p class="mt-1 text-xs text-panemu-muted">
                            Stok: {{ rtrim(rtrim(number_format((float) $product->stock_quantity, 3, ',', '.'), '0'), ',') }} {{ $unitCode }}
                            · MOQ: {{ rtrim(rtrim(number_format((float) $product->minimum_purchase_quantity, 3, ',', '.'), '0'), ',') }} {{ $unitCode }}
                        </p>
                    </div>
                </div>
                <div class="text-sm text-panemu-muted">
                    <p>Penjual: <strong class="text-panemu-ink">{{ $conversation->seller->name }}</strong></p>
                    <p class="mt-1">Pembeli: <strong class="text-panemu-ink">{{ $conversation->buyer->name }}</strong></p>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-3">
                <div class="rounded-xl border border-panemu-line bg-panemu-surface p-3.5">
                    <span class="block text-xs text-panemu-muted">Harga asli penjual</span>
                    <strong class="mt-1 block text-sm text-panemu-ink">Rp {{ number_format($referencePriceIdr, 0, ',', '.') }}/{{ $unitCode }}</strong>
                    @unless ($referencePriceCaptured)
                        <span class="mt-1 block text-[11px] text-amber-700">Harga pada waktu penawaran lama tidak tersimpan; ditampilkan harga katalog saat ini.</span>
                    @endunless
                </div>
                <div class="rounded-xl border border-panemu-line bg-panemu-surface p-3.5">
                    <span class="block text-xs text-panemu-muted">{{ $latestOffer?->status === 'accepted' ? 'Jumlah akhir disepakati' : 'Jumlah penawaran terakhir' }}</span>
                    <strong class="mt-1 block text-sm text-panemu-ink">{{ $latestOffer ? rtrim(rtrim(number_format((float) $latestOffer->quantity, 3, ',', '.'), '0'), ',').' '.$unitCode : '-' }}</strong>
                </div>
                <div @class([
                    'rounded-xl border p-3.5',
                    'border-panemu-green bg-panemu-green-soft' => $latestOffer?->status === 'accepted',
                    'border-panemu-line bg-panemu-surface' => $latestOffer?->status !== 'accepted',
                ])>
                    <span class="block text-xs text-panemu-muted">{{ $latestOffer?->status === 'accepted' ? 'Harga akhir disepakati' : 'Harga penawaran terakhir' }}</span>
                    @if ($latestOffer)
                        <strong class="mt-1 block text-sm text-panemu-green">Rp {{ number_format($latestOffer->price_idr, 0, ',', '.') }}/{{ $unitCode }}</strong>
                        <span class="mt-1 block text-xs text-panemu-muted">Total: <x-ui.rupiah :value="$latestOfferTotal" /></span>
                    @else
                        <strong class="mt-1 block text-sm text-panemu-muted">Belum ada penawaran</strong>
                    @endif
                </div>
            </div>
        </section>

        <section class="space-y-4 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-6">
            <header class="flex flex-col justify-between gap-3 border-b border-panemu-line pb-4 sm:flex-row sm:items-center">
                <div>
                    <h2 class="font-display text-xl text-panemu-ink">Linimasa Lengkap Negosiasi</h2>
                    <p class="mt-1 text-sm text-panemu-muted">Pengajuan, counteroffer, keputusan, harga, jumlah, dan waktu yang tercatat untuk percakapan ini.</p>
                </div>
                <span class="inline-flex items-center gap-1.5 self-start rounded-full bg-panemu-surface px-3 py-1 text-xs font-semibold text-panemu-muted sm:self-center">
                    <x-ui.icon name="lock" class="h-4 w-4" />
                    Riwayat tersimpan dan tidak dapat diedit
                </span>
            </header>

            @if ($events->isEmpty())
                <p class="rounded-xl bg-panemu-surface px-4 py-10 text-center text-sm text-panemu-muted">Belum ada riwayat penawaran.</p>
            @else
                <ol class="space-y-3">
                    @foreach ($events as $event)
                        @php
                            $isLatest = $loop->first;
                            $actorRole = $event->actor_user_id === $conversation->buyer_id
                                ? 'Pembeli'
                                : ($event->actor_user_id === $conversation->seller_id
                                    ? 'Penjual'
                                    : ($event->actor_name === 'Sistem PANEMU' ? 'Sistem' : 'Peserta'));
                        @endphp
                        <li @class([
                            'rounded-xl border p-4',
                            'border-panemu-green bg-panemu-green-soft/50' => $isLatest,
                            'border-panemu-line bg-white' => !$isLatest,
                        ])>
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <h3 class="font-semibold text-panemu-ink">{{ $eventLabels[$event->event_type] ?? 'Aktivitas Penawaran' }}</h3>
                                    <p class="mt-1 text-xs text-panemu-muted">
                                        {{ $event->actor_name }} ({{ $actorRole }})
                                        · Penawaran #{{ str_pad((string) $event->conversation_offer_id, 3, '0', STR_PAD_LEFT) }}
                                    </p>
                                </div>
                                <time class="text-xs text-panemu-muted" datetime="{{ $event->occurred_at->toIso8601String() }}">{{ $event->occurred_at->format('d M Y, H:i') }}</time>
                            </div>
                            <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm">
                                <span><strong>Harga:</strong> Rp {{ number_format($event->price_idr, 0, ',', '.') }}/{{ $unitCode }}</span>
                                <span><strong>Jumlah:</strong> {{ rtrim(rtrim(number_format((float) $event->quantity, 3, ',', '.'), '0'), ',') }} {{ $unitCode }}</span>
                                <span><strong>Total:</strong> <x-ui.rupiah :value="$event->total_idr" /></span>
                            </div>
                            @if ($event->note)
                                <p class="mt-2 whitespace-pre-line text-sm text-panemu-muted">Catatan: {{ $event->note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @endif

            <p class="rounded-xl bg-panemu-surface p-3 text-xs leading-5 text-panemu-muted">Kesepakatan yang diterima hanya mencatat harga di percakapan. Ini tidak mengubah harga katalog dan tidak membuat pesanan atau pembayaran.</p>
        </section>
    </div>
@endsection
