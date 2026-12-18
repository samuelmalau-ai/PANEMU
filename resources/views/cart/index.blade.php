@extends('layouts.panel')

@section('title', 'Keranjang Belanja — PANEMU')
@section('meta_description', 'Tinjau dan perbarui produk pertanian di keranjang belanja PANEMU.')
@section('page_heading', 'Keranjang Belanja')
@section('page_subheading', 'Periksa jumlah dan ketersediaan produk sebelum melanjutkan.')

@section('content')
    @php
        $hasLockedItems = $lines->contains(fn ($line) => $line['item']->isLockedByActiveCheckout());
        $allLinesAvailable = $lines->every(fn ($line) => $line['available']);
    @endphp

    <div class="mx-auto w-full max-w-5xl space-y-6">
        @if (session('status'))
            <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <div class="space-y-1 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800" role="alert">
                @foreach ($errors->all() as $message)
                    <p>{{ $message }}</p>
                @endforeach
            </div>
        @endif

        @if ($lines->isEmpty())
            <section class="rounded-2xl border border-panemu-line bg-white px-6 py-12 text-center shadow-sm">
                <x-ui.icon name="shopping_cart" class="h-10 w-10 text-panemu-green" />
                <h2 class="mt-3 font-display text-xl text-panemu-ink">Keranjang masih kosong</h2>
                <p class="mt-2 text-sm text-panemu-muted">Pilih produk pertanian yang Anda perlukan dari marketplace.</p>
                <a href="{{ route('home') }}#produk" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                    <x-ui.icon name="storefront" class="h-[18px] w-[18px]" />
                    Jelajahi produk
                </a>
            </section>
        @else
            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
                <section class="space-y-3" aria-label="Produk dalam keranjang">
                    @foreach ($lines as $line)
                        @php
                            $item = $line['item'];
                            $product = $item->product;
                        @endphp
                        <article class="rounded-2xl border border-panemu-line bg-white p-3 shadow-sm sm:p-5">
                            <div class="flex min-w-0 gap-3 sm:gap-4">
                                <div class="h-16 w-16 shrink-0 overflow-hidden rounded-xl bg-panemu-surface sm:h-24 sm:w-24">
                                    @if ($product->images->isNotEmpty())
                                        <img
                                            src="{{ \Illuminate\Support\Facades\Storage::url($product->images->first()->path) }}"
                                            alt="{{ $product->images->first()->alt_text ?: $product->name }}"
                                            class="h-full w-full object-cover"
                                        >
                                    @else
                                        <div class="flex h-full items-center justify-center text-panemu-green" aria-label="Gambar produk belum tersedia">
                                            <x-ui.icon name="eco" class="h-8 w-8" />
                                        </div>
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex min-w-0 flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-2">
                                        <div class="min-w-0">
                                            <p class="text-xs font-semibold text-panemu-green">{{ $product->category->name }}</p>
                                            <h2 class="mt-1 font-semibold text-panemu-ink">{{ $product->name }}</h2>
                                            <p class="mt-1 text-xs text-panemu-muted">{{ $product->sellerName() }}</p>
                                        </div>
                                        <p class="shrink-0 text-left text-sm font-bold text-panemu-green sm:text-right">
                                            Rp {{ number_format($product->priceForQuantity((float) $item->quantity), 0, ',', '.') }}
                                            <span class="font-medium text-panemu-muted">/{{ $product->unit_code }}</span>
                                        </p>
                                    </div>

                                    @if (! $line['available'])
                                        <p class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-xs font-medium text-rose-700">
                                            Produk tidak tersedia atau jumlahnya melebihi stok. Hapus produk ini atau hubungi penjual.
                                        </p>
                                    @endif

                                    <div class="mt-4 flex flex-col items-start gap-3 sm:flex-row sm:items-end sm:justify-between">
                                        @if ($item->isLockedByActiveCheckout())
                                            <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800">
                                                Sedang digunakan checkout aktif.
                                                <a href="{{ route('checkouts.show', $item->active_checkout_transaction_id) }}" class="font-semibold underline">Lihat checkout</a>
                                            </p>
                                        @else
                                            @if ($line['available'])
                                                <form method="POST" action="{{ route('cart.items.update', $item) }}" class="flex flex-wrap items-end gap-2">
                                                    @csrf
                                                    @method('PUT')
                                                    <div>
                                                        <label for="quantity-{{ $item->id }}" class="mb-1 block text-xs font-medium text-panemu-muted">Jumlah ({{ $product->unit_code }})</label>
                                                        <input
                                                            id="quantity-{{ $item->id }}"
                                                            type="number"
                                                            data-number-format="decimal"
                                                            name="quantity"
                                                            value="{{ number_format((float) $item->quantity, 3, '.', '') }}"
                                                            min="{{ number_format((float) $product->minimum_purchase_quantity, 3, '.', '') }}"
                                                            max="{{ number_format((float) $product->stock_quantity, 3, '.', '') }}"
                                                            step="0.001"
                                                            required
                                                            class="w-24 rounded-lg border border-panemu-outline bg-white px-2.5 py-2 text-sm text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20 sm:w-28"
                                                        >
                                                    </div>
                                                    <button type="submit" class="rounded-lg border border-panemu-line px-3 py-2 text-sm font-semibold text-panemu-green transition hover:border-panemu-green focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green" aria-label="Perbarui jumlah {{ $product->name }}">
                                                        Perbarui
                                                    </button>
                                                </form>
                                                <p class="text-sm font-bold tabular-nums text-panemu-ink sm:text-right">
                                                    Rp {{ number_format($line['lineSubtotal'], 0, ',', '.') }}
                                                </p>
                                            @endif

                                            <form method="POST" action="{{ route('cart.items.destroy', $item) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="inline-flex items-center gap-1 text-xs font-semibold text-rose-700 transition hover:text-rose-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-600 sm:self-end" aria-label="Hapus {{ $product->name }} dari keranjang">
                                                    <x-ui.icon name="delete" class="h-4 w-4" />
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </section>

                <aside class="h-fit rounded-2xl border border-panemu-line bg-white p-5 shadow-sm" aria-labelledby="cart-summary-heading">
                    <h2 id="cart-summary-heading" class="font-display text-lg text-panemu-ink">Ringkasan</h2>
                    <div class="mt-4 flex justify-between gap-3 border-t border-panemu-line pt-4 text-sm">
                        <span class="text-panemu-muted">Subtotal produk tersedia</span>
                        <span class="font-bold tabular-nums text-panemu-ink">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>
                    <p class="mt-3 text-xs leading-5 text-panemu-muted">Harga dan stok diperiksa ulang saat checkout dimulai. Checkout menunggu konfirmasi ongkir sebelum reservasi stok dan pembayaran tersedia.</p>
                    <p class="mt-3 text-xs leading-5 text-panemu-muted">Kirim permintaan pembelian untuk diteruskan ke seller. Permintaan ini belum merupakan pembayaran dan tidak mengurangi atau menahan stok.</p>
                    @if ($hasLockedItems)
                        <p class="mt-4 rounded-lg bg-amber-50 p-3 text-xs leading-5 text-amber-800">Selesaikan checkout aktif sebelum menggunakan item ini untuk checkout atau Purchase Request lain.</p>
                    @elseif ($allLinesAvailable)
                        <form method="POST" action="{{ route('checkouts.cart.store') }}" class="mt-4">
                            @csrf
                            <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                                <x-ui.icon name="payments" class="h-[18px] w-[18px]" />
                                Mulai Checkout
                            </button>
                        </form>
                    @else
                        <p class="mt-4 rounded-lg bg-rose-50 p-3 text-xs leading-5 text-rose-800">Perbaiki atau hapus item yang tidak tersedia sebelum memulai checkout.</p>
                    @endif
                    <form method="POST" action="{{ route('cart.purchase-requests.store') }}" class="mt-4">
                        @csrf
                        <button type="submit" @disabled($hasLockedItems) class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-panemu-green px-4 py-2.5 text-sm font-semibold text-panemu-green transition hover:bg-panemu-green-soft disabled:cursor-not-allowed disabled:opacity-50">
                            <x-ui.icon name="shopping_cart" class="h-[18px] w-[18px]" />
                            Kirim Permintaan Pembelian
                        </button>
                    </form>
                    <a href="{{ route('home') }}#produk" class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-xl border border-panemu-green px-4 py-2.5 text-sm font-semibold text-panemu-green transition hover:bg-panemu-green-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green">
                        <x-ui.icon name="add" class="h-[18px] w-[18px]" />
                        Lanjut belanja
                    </a>
                    <a href="{{ route('purchase-requests.index') }}" class="mt-3 inline-flex w-full items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold text-panemu-green hover:bg-panemu-green-soft">
                        Lihat permintaan saya
                    </a>
                </aside>
            </div>
        @endif
    </div>
@endsection
