@extends('layouts.panel')

@section('title', 'Negosiasi Penawaran Harga — PANEMU')
@section('page_heading', 'Negosiasi Penawaran Harga')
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
        $statusLabel = $statusLabels[$offer->status] ?? $offer->status;
        $initialEvent = $offer->histories->firstWhere('event_type', 'submitted');
        $partner = $user->id === $conversation->buyer_id ? $conversation->seller : $conversation->buyer;
        $viewerRole = $user->id === $conversation->buyer_id ? 'Pembeli' : 'Penjual';
        $sellerLocation = collect([$product->sellerCity(), $product->sellerProvince()])
            ->filter()
            ->implode(', ');
    @endphp

    @if (session('status'))
        <x-ui.alert type="success" :messages="[session('status')]" />
    @endif
    @if ($errors->any())
        <x-ui.alert type="error" title="Penawaran belum berhasil diproses." :messages="$errors->all()" />
    @endif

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
                    <span class="text-panemu-ink">Penawaran Harga</span>
                </nav>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full border border-panemu-line bg-white px-2.5 py-1 text-xs font-semibold text-panemu-ink">
                        #OFF-{{ str_pad((string) $referenceOfferId, 3, '0', STR_PAD_LEFT) }}
                    </span>
                    <span @class([
                        'rounded-full px-3 py-1 text-xs font-semibold',
                        'bg-amber-100 text-amber-800' => $offer->status === 'pending',
                        'bg-emerald-100 text-emerald-800' => $offer->status === 'accepted',
                        'bg-rose-100 text-rose-800' => $offer->status === 'rejected',
                        'bg-panemu-surface text-panemu-muted' => in_array($offer->status, ['countered', 'cancelled', 'expired'], true),
                    ])>{{ $statusLabel }}</span>
                </div>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('conversations.show', $conversation) }}" class="rounded-xl border border-panemu-line bg-white px-3.5 py-2 text-sm font-semibold text-panemu-ink hover:bg-panemu-surface">Kembali ke Percakapan</a>
                <a href="{{ route('conversations.offers.history', [$conversation, $offer]) }}" class="rounded-xl border border-panemu-green px-3.5 py-2 text-sm font-semibold text-panemu-green hover:bg-panemu-green-soft">Lihat Riwayat Penawaran</a>
            </div>
        </header>

        <section class="grid items-start gap-5 lg:grid-cols-[minmax(0,1.7fr)_minmax(18rem,0.8fr)]">
            <div class="min-w-0 space-y-5">
                <article class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5">
                    <h2 class="border-b border-panemu-line pb-3 font-semibold text-panemu-ink">Informasi Produk</h2>
                    <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-center">
                        @if ($productImage)
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($productImage->path) }}" alt="{{ $productImage->alt_text ?: $product->name }}" class="h-20 w-20 shrink-0 rounded-xl border border-panemu-line object-cover">
                        @else
                            <span class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl bg-panemu-green-soft text-panemu-green" aria-label="Foto produk belum tersedia">
                                <x-ui.icon name="eco" class="h-8 w-8" />
                            </span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <h3 class="font-semibold text-panemu-ink">{{ $product->name }}</h3>
                            <p class="mt-1 text-sm text-panemu-muted">
                                Lokasi: {{ $sellerLocation !== '' ? $sellerLocation : 'Belum dicantumkan' }}
                                · Stok tersedia: {{ rtrim(rtrim(number_format((float) $product->stock_quantity, 3, ',', '.'), '0'), ',') }} {{ $unitCode }}
                            </p>
                            <p class="mt-1 text-sm text-panemu-muted">
                                Harga katalog:
                                <strong class="text-panemu-ink">Rp {{ number_format($referencePriceIdr, 0, ',', '.') }}/{{ $unitCode }}</strong>
                                · MOQ: <strong class="text-panemu-ink">{{ rtrim(rtrim(number_format((float) $minimumQuantity, 3, ',', '.'), '0'), ',') }} {{ $unitCode }}</strong>
                            </p>
                            @unless ($referencePriceCaptured)
                                <p class="mt-1 text-xs text-amber-700">Harga katalog saat penawaran lama dibuat tidak tersimpan; harga di atas adalah harga katalog saat ini.</p>
                            @endunless
                        </div>
                        <a href="{{ route('marketplace.products.show', $product) }}" class="shrink-0 rounded-xl border border-panemu-line px-3 py-2 text-xs font-semibold text-panemu-ink hover:bg-panemu-surface">Lihat Produk</a>
                    </div>
                </article>

                <article class="space-y-5 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-6">
                    <header class="flex flex-wrap items-start justify-between gap-3 border-b border-panemu-line pb-4">
                        <div>
                            <h2 class="font-display text-xl text-panemu-ink">Rincian Penawaran Saat Ini</h2>
                            <p class="mt-1 text-sm text-panemu-muted">Anda melihat halaman sebagai {{ $viewerRole }}. Penawaran ini diajukan oleh {{ $isSender ? 'Anda' : $offer->sender->name }}.</p>
                        </div>
                        <span class="rounded-full bg-panemu-surface px-3 py-1 text-xs font-semibold text-panemu-ink">{{ $statusLabel }}</span>
                    </header>

                    @if ($offer->status === 'pending' && $offer->expires_at->isFuture())
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-sm text-amber-900">
                            <p class="font-semibold">Batas waktu penawaran</p>
                            <p class="mt-1">Berlaku sampai {{ $offer->expires_at->format('d M Y, H:i') }}. Penawaran yang tidak ditanggapi dalam 24 jam akan kedaluwarsa.</p>
                        </div>
                    @endif

                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div class="rounded-xl border border-panemu-line bg-panemu-surface p-3">
                            <span class="block text-xs text-panemu-muted">Harga awal penjual</span>
                            <strong class="mt-1 block text-sm text-panemu-ink">Rp {{ number_format($referencePriceIdr, 0, ',', '.') }}/{{ $unitCode }}</strong>
                        </div>
                        <div class="rounded-xl border border-panemu-line bg-panemu-surface p-3">
                            <span class="block text-xs text-panemu-muted">Jumlah diminta</span>
                            <strong class="mt-1 block text-sm text-panemu-ink">{{ rtrim(rtrim(number_format((float) $offer->quantity, 3, ',', '.'), '0'), ',') }} {{ $unitCode }}</strong>
                        </div>
                        <div class="rounded-xl border border-panemu-line bg-panemu-surface p-3">
                            <span class="block text-xs text-panemu-muted">MOQ</span>
                            <strong class="mt-1 block text-sm text-panemu-ink">{{ rtrim(rtrim(number_format((float) $minimumQuantity, 3, ',', '.'), '0'), ',') }} {{ $unitCode }}</strong>
                        </div>
                        <div class="rounded-xl border border-panemu-green bg-panemu-green-soft p-3">
                            <span class="block text-xs text-panemu-green-ink">Harga penawaran</span>
                            <strong class="mt-1 block text-sm text-panemu-green">Rp {{ number_format($offer->price_idr, 0, ',', '.') }}/{{ $unitCode }}</strong>
                        </div>
                    </div>

                    <div class="flex flex-col justify-between gap-2 rounded-xl border border-panemu-line bg-panemu-surface p-4 sm:flex-row sm:items-center">
                        <div>
                            <span class="block text-xs text-panemu-muted">Total nilai (harga per satuan × jumlah)</span>
                            <strong class="mt-1 block text-2xl text-panemu-green"><x-ui.rupiah :value="$offerTotal" /></strong>
                        </div>
                        <span class="text-xs text-panemu-muted">
                            {{ rtrim(rtrim(number_format((float) $offer->quantity, 3, ',', '.'), '0'), ',') }} {{ $unitCode }} × Rp {{ number_format($offer->price_idr, 0, ',', '.') }}/{{ $unitCode }}
                        </span>
                    </div>

                    @if ($initialEvent?->note)
                        <p class="rounded-xl bg-panemu-surface p-3 text-sm text-panemu-muted"><strong class="text-panemu-ink">Catatan penawaran:</strong> {{ $initialEvent->note }}</p>
                    @endif

                    @if ($canCancel)
                        <div class="border-t border-panemu-line pt-4">
                            <p class="mb-3 text-sm font-semibold text-panemu-ink">Tindakan Anda sebagai pengirim</p>
                            <form method="POST" action="{{ route('conversations.offers.respond', [$conversation, $offer]) }}">
                                @csrf
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="return_to" value="offer">
                                <button type="submit" class="rounded-xl border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-700 hover:bg-rose-50">Batalkan Penawaran</button>
                            </form>
                        </div>
                    @elseif ($canRespond)
                        <div class="space-y-4 border-t border-panemu-line pt-4">
                            <p class="text-sm font-semibold text-panemu-ink">Tindakan Anda sebagai {{ $viewerRole }}</p>
                            <div class="flex flex-wrap gap-2">
                                @if ($canAccept)
                                    <form method="POST" action="{{ route('conversations.offers.respond', [$conversation, $offer]) }}">
                                        @csrf
                                        <input type="hidden" name="action" value="accept">
                                        <input type="hidden" name="return_to" value="offer">
                                        <button type="submit" class="rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white hover:bg-panemu-green-dark">
                                            {{ $user->id === $conversation->buyer_id ? 'Terima Harga Balasan' : 'Terima Penawaran' }}
                                        </button>
                                    </form>
                                @else
                                    <p class="basis-full rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Penawaran tidak dapat diterima karena stok atau status produk sudah berubah. Anda tetap dapat menolak penawaran.</p>
                                @endif
                                <form method="POST" action="{{ route('conversations.offers.respond', [$conversation, $offer]) }}" class="flex flex-wrap items-end gap-2">
                                    @csrf
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="return_to" value="offer">
                                    <label class="sr-only" for="offer-reject-note">Alasan penolakan</label>
                                    <input id="offer-reject-note" name="note" type="text" maxlength="1000" placeholder="Alasan penolakan (opsional)" class="min-w-48 rounded-xl border border-panemu-outline px-3 py-2.5 text-sm">
                                    <button type="submit" class="rounded-xl border border-rose-200 px-4 py-2.5 text-sm font-semibold text-rose-700 hover:bg-rose-50">
                                        {{ $user->id === $conversation->buyer_id ? 'Tolak Harga Balasan' : 'Tolak Penawaran' }}
                                    </button>
                                </form>
                            </div>

                            @if ($canCounter)
                                <form method="POST" action="{{ route('conversations.offers.respond', [$conversation, $offer]) }}" class="grid gap-3 rounded-xl border border-panemu-line bg-panemu-surface p-4 sm:grid-cols-2">
                                    @csrf
                                    <input type="hidden" name="action" value="counter">
                                    <input type="hidden" name="return_to" value="offer">
                                    <h3 class="sm:col-span-2 font-semibold text-panemu-ink">{{ $user->id === $conversation->buyer_id ? 'Ajukan Penawaran Baru' : 'Ajukan Harga Balasan' }}</h3>
                                    <div>
                                        <label for="counter-price" class="mb-1 block text-xs font-semibold text-panemu-ink">Harga per satuan (Rp)</label>
                                        <input id="counter-price" name="price_idr" type="number" data-number-format="integer" min="1" step="1" required value="{{ old('price_idr', $offer->price_idr) }}" class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm">
                                    </div>
                                    <div>
                                        <label for="counter-quantity" class="mb-1 block text-xs font-semibold text-panemu-ink">Jumlah ({{ $unitCode }})</label>
                                        <input id="counter-quantity" name="quantity" type="number" data-number-format="decimal" min="{{ $minimumQuantity }}" max="{{ $product->stock_quantity }}" step="0.001" required value="{{ old('quantity', $offer->quantity) }}" class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label for="counter-note" class="mb-1 block text-xs font-semibold text-panemu-ink">Catatan (opsional)</label>
                                        <textarea id="counter-note" name="note" rows="2" maxlength="1000" class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm">{{ old('note') }}</textarea>
                                    </div>
                                    <button type="submit" class="rounded-xl border border-panemu-green px-4 py-2.5 text-sm font-semibold text-panemu-green hover:bg-panemu-green-soft sm:col-span-2">Kirim Counteroffer</button>
                                </form>
                            @endif
                        </div>
                    @elseif ($offer->status === 'accepted')
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm leading-6 text-emerald-900">
                            <strong>Kesepakatan harga tercatat.</strong> Kesepakatan tidak mengubah harga katalog dan tidak berarti pembayaran berhasil.
                            @if ($user->id === $conversation->buyer_id && $offer->agreed_product_id && $offer->agreed_seller_user_id && $offer->agreed_unit_code && $offer->responded_at?->copy()->addHours(24)->isFuture())
                                <form method="POST" action="{{ route('conversations.offers.checkout', [$conversation, $offer]) }}" class="mt-3">
                                    @csrf
                                    <button type="submit" class="rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white hover:bg-panemu-green-dark">Lanjut ke Pembayaran</button>
                                </form>
                                <p class="mt-2 text-xs">Checkout meminta konfirmasi ongkir penjual sebelum pembayaran tersedia.</p>
                            @elseif ($user->id === $conversation->buyer_id)
                                <p class="mt-2 text-xs">Kesepakatan ini kedaluwarsa atau belum memiliki snapshot yang diperlukan. Buat kesepakatan baru untuk memulai checkout.</p>
                            @endif
                        </div>
                    @else
                        <div class="rounded-xl border border-panemu-line bg-panemu-surface p-4 text-sm text-panemu-muted">
                            Penawaran ini sudah ditutup dan tidak lagi menerima respons.
                        </div>
                    @endif
                </article>
            </div>

            <aside class="space-y-4">
                <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm">
                    <h2 class="border-b border-panemu-line pb-3 font-semibold text-panemu-ink">Informasi Penjual</h2>
                    <p class="mt-3 font-semibold text-panemu-ink">{{ $product->sellerName() }}</p>
                    <p class="mt-1 text-sm text-panemu-muted">{{ $conversation->seller->name }}</p>
                    <p class="mt-2 text-xs text-panemu-muted">{{ $sellerLocation !== '' ? $sellerLocation : 'Lokasi belum dicantumkan' }}</p>
                </section>
                <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm">
                    <h2 class="border-b border-panemu-line pb-3 font-semibold text-panemu-ink">Informasi Pembeli</h2>
                    <p class="mt-3 font-semibold text-panemu-ink">{{ $conversation->buyer->name }}</p>
                    <p class="mt-1 text-sm text-panemu-muted">Pembeli PANEMU</p>
                </section>
                <section class="rounded-2xl border border-panemu-line bg-panemu-surface p-4 text-xs leading-5 text-panemu-muted">
                    <p class="font-semibold text-panemu-ink">Jejak audit harga</p>
                    <p class="mt-1">Perubahan harga, jumlah, tindakan, dan waktu tersimpan pada riwayat penawaran.</p>
                    <a href="{{ route('conversations.offers.history', [$conversation, $offer]) }}" class="mt-3 inline-flex font-semibold text-panemu-green hover:underline">Buka riwayat lengkap</a>
                </section>
            </aside>
        </section>
    </div>
@endsection
