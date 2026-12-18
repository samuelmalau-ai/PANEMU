@extends('layouts.panel')

@section('title', 'Percakapan — PANEMU')
@section('page_heading', 'Chat')
@section('page_subheading', $conversation->product->name.' · '.$conversation->product->sellerName())

@section('content')
    @if (session('status'))
        <x-ui.alert type="success" :messages="[session('status')]" />
    @endif
    @if ($errors->any())
        <x-ui.alert type="error" title="Pesan atau tawaran belum berhasil diproses." :messages="$errors->all()" />
    @endif

    <section class="mx-auto grid min-w-0 max-w-5xl gap-4 lg:grid-cols-[minmax(0,1.3fr)_minmax(18rem,0.7fr)]">
        <div class="min-w-0 space-y-4">
            <a href="{{ route('conversations.index') }}" class="inline-flex items-center gap-1 text-sm font-semibold text-panemu-green hover:underline">
                <x-ui.icon name="arrow_back" class="h-[18px] w-[18px]" />
                Semua chat
            </a>

            <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5">
                <div class="mb-4 flex min-w-0 items-start justify-between gap-3 border-b border-panemu-line pb-3">
                    <div class="min-w-0">
                        <h2 class="truncate font-semibold text-panemu-ink">{{ $conversation->product->name }}</h2>
                        <p class="mt-1 truncate text-xs text-panemu-muted">
                            {{ $conversation->buyer->name }} ↔ {{ $conversation->seller->name }}
                        </p>
                    </div>
                    <span class="shrink-0 rounded-full bg-panemu-green-soft px-2.5 py-1 text-[10px] font-semibold text-panemu-green">Chat produk</span>
                </div>

                <div class="max-h-[34rem] min-h-48 space-y-3 overflow-y-auto" aria-live="polite">
                    @forelse ($entries as $entry)
                        @php
                            $record = $entry['record'];
                            $isMine = $record->sender_user_id === $user->id;
                        @endphp
                        @if ($entry['type'] === 'message')
                            <article @class([
                                'ml-auto max-w-[90%] rounded-2xl p-3 text-sm leading-5',
                                'rounded-br-sm bg-panemu-green text-white' => $isMine,
                                'mr-auto rounded-bl-sm bg-panemu-surface text-panemu-ink' => !$isMine,
                            ])>
                                <p class="mb-1 text-[10px] font-semibold {{ $isMine ? 'text-white/75' : 'text-panemu-muted' }}">
                                    {{ $isMine ? 'Anda' : $record->sender->name }} · {{ $record->created_at->format('d M Y H:i') }}
                                </p>
                                <p class="break-words whitespace-pre-line">{{ $record->body }}</p>
                            </article>
                        @else
                            @php
                                $offerStatus = [
                                    'pending' => 'Menunggu tanggapan',
                                    'accepted' => 'Disepakati',
                                    'rejected' => 'Ditolak',
                                    'countered' => 'Dibalas dengan counteroffer',
                                    'cancelled' => 'Dibatalkan',
                                    'expired' => 'Kedaluwarsa',
                                ][$record->status] ?? $record->status;
                            @endphp
                            <article class="mx-auto w-full max-w-md rounded-xl border {{ $record->status === 'accepted' ? 'border-emerald-200 bg-emerald-50' : 'border-panemu-line bg-white' }} p-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-semibold text-panemu-ink">{{ $isMine ? 'Tawaran Anda' : 'Tawaran dari '.$record->sender->name }}</p>
                                        <p class="mt-1 text-[11px] text-panemu-muted">{{ $record->created_at->format('d M Y H:i') }}</p>
                                    </div>
                                    <span class="rounded-full bg-panemu-surface px-2 py-1 text-[10px] font-semibold text-panemu-ink">{{ $offerStatus }}</span>
                                </div>
                                <p class="mt-3 text-sm font-bold text-panemu-green">Rp {{ number_format($record->price_idr, 0, ',', '.') }}/{{ $unitCode }}</p>
                                <p class="text-xs text-panemu-muted">Jumlah {{ rtrim(rtrim(number_format((float) $record->quantity, 3, ',', '.'), '0'), ',') }} {{ $unitCode }}</p>
                                <a href="{{ route('conversations.offers.show', [$conversation, $record]) }}" class="mt-2 inline-flex text-xs font-semibold text-panemu-green hover:underline">
                                    Detail penawaran dan riwayat
                                </a>
                                @if ($record->status === 'pending')
                                    <p class="mt-2 text-[11px] text-panemu-muted">Berlaku sampai {{ $record->expires_at->format('d M Y H:i') }}</p>
                                @endif
                                @if ($record->status === 'accepted' && $user->id === $conversation->buyer_id)
                                    @if ($record->agreed_product_id && $record->agreed_seller_user_id && $record->agreed_unit_code && $record->responded_at?->copy()->addHours(24)->isFuture())
                                        <form method="POST" action="{{ route('conversations.offers.checkout', [$conversation, $record]) }}" class="mt-3 border-t border-panemu-line pt-3">
                                            @csrf
                                            <button type="submit" class="w-full rounded-lg bg-panemu-green px-3 py-2.5 text-xs font-semibold text-white hover:bg-panemu-green-dark">Lanjut ke Pembayaran</button>
                                        </form>
                                        <p class="mt-2 text-[11px] text-panemu-muted">Checkout akan meminta konfirmasi ongkir penjual terlebih dahulu. Kesepakatan berlaku 24 jam sejak persetujuan kedua.</p>
                                    @else
                                        <p class="mt-3 rounded-lg bg-amber-50 p-2.5 text-[11px] leading-5 text-amber-800">Kesepakatan ini kedaluwarsa atau belum memiliki snapshot yang diperlukan. Buat kesepakatan baru untuk memulai checkout.</p>
                                    @endif
                                @endif

                                @if ($record->status === 'pending' && !$isMine && $record->expires_at->isFuture())
                                    <div class="mt-3 space-y-2 border-t border-panemu-line pt-3">
                                        <div class="flex gap-2">
                                            <form method="POST" action="{{ route('conversations.offers.respond', [$conversation, $record]) }}" class="flex-1">
                                                @csrf
                                                <input type="hidden" name="action" value="accept">
                                                <button type="submit" class="w-full rounded-lg bg-panemu-green px-3 py-2 text-xs font-semibold text-white hover:bg-panemu-green-dark">Terima</button>
                                            </form>
                                            <form method="POST" action="{{ route('conversations.offers.respond', [$conversation, $record]) }}" class="flex-1">
                                                @csrf
                                                <input type="hidden" name="action" value="reject">
                                                <button type="submit" class="w-full rounded-lg border border-rose-200 px-3 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">Tolak</button>
                                            </form>
                                        </div>
                                        <form method="POST" action="{{ route('conversations.offers.respond', [$conversation, $record]) }}" class="grid gap-2 sm:grid-cols-[1fr_1fr_auto]">
                                            @csrf
                                            <input type="hidden" name="action" value="counter">
                                            <label class="sr-only" for="counter-price-{{ $record->id }}">Harga counteroffer</label>
                                            <input id="counter-price-{{ $record->id }}" name="price_idr" type="number" data-number-format="integer" min="1" step="1" required placeholder="Harga baru (Rp)" class="min-w-0 rounded-lg border border-panemu-outline px-2.5 py-2 text-xs">
                                            <label class="sr-only" for="counter-quantity-{{ $record->id }}">Jumlah counteroffer</label>
                                            <input id="counter-quantity-{{ $record->id }}" name="quantity" type="number" data-number-format="decimal" min="{{ $minimumQuantity }}" max="{{ $conversation->product->stock_quantity }}" step="0.001" required value="{{ $record->quantity }}" class="min-w-0 rounded-lg border border-panemu-outline px-2.5 py-2 text-xs">
                                            <label class="sr-only" for="counter-note-{{ $record->id }}">Catatan counteroffer</label>
                                            <input id="counter-note-{{ $record->id }}" name="note" type="text" maxlength="1000" placeholder="Catatan (opsional)" class="min-w-0 rounded-lg border border-panemu-outline px-2.5 py-2 text-xs sm:col-span-2">
                                            <button type="submit" class="rounded-lg border border-panemu-green px-3 py-2 text-xs font-semibold text-panemu-green hover:bg-panemu-green-soft">Counter</button>
                                        </form>
                                    </div>
                                @endif
                            </article>
                        @endif
                    @empty
                        <p class="py-10 text-center text-sm text-panemu-muted">Belum ada pesan atau tawaran. Mulai percakapan tentang produk ini.</p>
                    @endforelse
                </div>

                <p class="mt-4 rounded-lg bg-panemu-surface p-2.5 text-xs leading-5 text-panemu-muted">Chat tidak real-time. Muat ulang halaman untuk melihat pesan terbaru.</p>
                <form method="POST" action="{{ route('conversations.messages.store', $conversation) }}" class="mt-3 flex flex-col gap-2 sm:flex-row">
                    @csrf
                    <label class="sr-only" for="message-body">Tulis pesan</label>
                    <textarea id="message-body" name="body" rows="2" maxlength="2000" required placeholder="Tulis pesan kepada {{ $user->id === $conversation->buyer_id ? $conversation->seller->name : $conversation->buyer->name }}..." class="min-w-0 flex-1 resize-y rounded-xl border border-panemu-outline px-3 py-2.5 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">{{ old('body') }}</textarea>
                    <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white hover:bg-panemu-green-dark sm:self-end">
                        <x-ui.icon name="send" class="h-[18px] w-[18px]" />
                        Kirim
                    </button>
                </form>
            </section>
        </div>

        <aside class="h-fit space-y-4">
            <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5">
                <p class="text-xs font-semibold uppercase tracking-wide text-panemu-green">Detail produk</p>
                <h2 class="mt-1 font-display text-lg text-panemu-ink">{{ $conversation->product->name }}</h2>
                <p class="mt-2 text-lg font-bold text-panemu-green">Rp {{ number_format($conversation->product->price_idr, 0, ',', '.') }}/{{ $unitCode }}</p>
                <p class="mt-1 text-xs text-panemu-muted">Stok {{ $conversation->product->stock_quantity }} {{ $unitCode }} · Minimum {{ $minimumQuantity }} {{ $unitCode }}</p>
                <p class="mt-3 border-t border-panemu-line pt-3 text-sm font-semibold text-panemu-ink">{{ $conversation->product->sellerName() }}</p>
                <p class="mt-1 text-xs text-panemu-muted">{{ $conversation->product->sellerCity() }}, {{ $conversation->product->sellerProvince() }}</p>
            </section>

            @if ($entries->contains(fn ($entry) => $entry['type'] === 'offer' && $entry['record']->status === 'accepted'))
                <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm leading-5 text-emerald-900">
                    <p class="font-semibold">Kesepakatan tercatat</p>
                    <p class="mt-1">Tawaran yang diterima tersimpan di riwayat chat. Kesepakatan ini tidak mengubah harga katalog. Tidak membuat pesanan.</p>
                </section>
            @elseif ($canStartOffer && !$hasPendingOffer)
                <section class="rounded-2xl border border-panemu-green/20 bg-white p-4 shadow-sm sm:p-5">
                    <h2 class="font-display text-lg text-panemu-ink">Ajukan tawaran</h2>
                    <p class="mt-1 text-xs leading-5 text-panemu-muted">Tawaran mencakup harga per satuan dan jumlah. Tawaran berlaku 24 jam.</p>
                    <form method="POST" action="{{ route('conversations.offers.store', $conversation) }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label for="offer-price" class="mb-1 block text-xs font-semibold text-panemu-ink">Harga per satuan (Rp)</label>
                            <input id="offer-price" name="price_idr" type="number" data-number-format="integer" min="1" step="1" required value="{{ old('price_idr', $conversation->product->price_idr) }}" class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm">
                        </div>
                        <div>
                            <label for="offer-quantity" class="mb-1 block text-xs font-semibold text-panemu-ink">Jumlah ({{ $unitCode }})</label>
                            <input id="offer-quantity" name="quantity" type="number" data-number-format="decimal" min="{{ $minimumQuantity }}" max="{{ $conversation->product->stock_quantity }}" step="0.001" required value="{{ old('quantity', $minimumQuantity) }}" class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm">
                        </div>
                        <div>
                            <label for="offer-note" class="mb-1 block text-xs font-semibold text-panemu-ink">Catatan (opsional)</label>
                            <textarea id="offer-note" name="note" rows="2" maxlength="1000" class="w-full rounded-xl border border-panemu-outline px-3 py-2.5 text-sm">{{ old('note') }}</textarea>
                        </div>
                        <button type="submit" class="w-full rounded-xl border border-panemu-green px-4 py-2.5 text-sm font-semibold text-panemu-green hover:bg-panemu-green-soft">Kirim tawaran</button>
                    </form>
                </section>
            @elseif ($hasPendingOffer)
                <section class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm leading-5 text-amber-900">
                    Ada tawaran aktif. Tanggapi tawaran tersebut sebelum membuat tawaran baru.
                </section>
            @else
                <section class="rounded-2xl border border-panemu-line bg-panemu-surface p-4 text-sm leading-5 text-panemu-muted">
                    Tawaran tidak tersedia karena produk sudah tidak aktif atau stoknya tidak mencukupi.
                </section>
            @endif
        </aside>
    </section>
@endsection
