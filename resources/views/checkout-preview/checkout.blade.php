@extends('layouts.checkout-preview')

@section('title', 'Preview Checkout — PANEMU')

@section('content')
    <main id="konten-utama" class="mx-auto w-full max-w-7xl space-y-5 px-4 py-6 sm:px-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wide text-panemu-green">Preview desain</p>
                <h1 class="mt-1 font-display text-2xl text-panemu-ink sm:text-3xl">Checkout &amp; Pengiriman</h1>
            </div>
            <a href="{{ route('design-preview.checkout') }}" class="inline-flex min-h-10 items-center gap-2 text-sm font-semibold text-panemu-green hover:underline">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">arrow_back</span>
                Kembali ke keranjang (preview)
            </a>
        </div>

        <div class="grid items-start gap-5 lg:grid-cols-12">
            <div class="space-y-4 lg:col-span-8">
                <section id="alamat-preview" class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="shipping-address-heading">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="shipping-address-heading" class="flex items-center gap-2 font-display text-lg text-panemu-ink">
                            <span class="material-symbols-outlined text-panemu-green" aria-hidden="true">location_on</span>
                            Alamat Pengiriman
                        </h2>
                        <span class="rounded-full bg-panemu-surface-alt px-3 py-1 text-xs font-semibold text-panemu-muted">Contoh • demo</span>
                    </div>
                    <div class="mt-3 rounded-xl border border-panemu-line bg-panemu-surface p-4 text-sm">
                        <p class="font-semibold text-panemu-ink">{{ $address['recipient'] }} <span class="font-normal text-panemu-muted">• {{ $address['phone'] }}</span></p>
                        <p class="mt-1 text-panemu-muted">{{ $address['full'] }}</p>
                    </div>
                    <p class="mt-2 text-xs text-panemu-muted">Pengelolaan alamat belum terhubung. Informasi di atas hanya contoh.</p>
                </section>

                <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="delivery-heading">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <h2 id="delivery-heading" class="font-display text-lg text-panemu-ink">Rincian Pengiriman per Seller</h2>
                            <p class="mt-1 text-xs text-panemu-muted">Metode dan biaya pengiriman ini contoh desain, bukan tarif aktif.</p>
                        </div>
                        <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-900">DEMO</span>
                    </div>

                    <div class="mt-4 space-y-4">
                        @foreach ($sellerGroups as $group)
                            <article class="rounded-xl border border-panemu-line p-3 sm:p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-panemu-line pb-3">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <span class="material-symbols-outlined text-panemu-green" aria-hidden="true">storefront</span>
                                        <div class="min-w-0">
                                            <h3 class="truncate text-sm font-bold text-panemu-ink">{{ $group['seller'] }}</h3>
                                            <p class="text-xs text-panemu-muted">{{ $group['location'] }} • data demo</p>
                                        </div>
                                    </div>
                                    <span class="text-xs font-medium text-panemu-muted">{{ $group['quantity'] }}</span>
                                </div>

                                <div class="divide-y divide-panemu-line">
                                    @foreach ($group['products'] as $product)
                                        <div class="flex items-center gap-3 py-3">
                                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-panemu-green-soft text-panemu-green">
                                                <span class="material-symbols-outlined text-2xl" aria-hidden="true">eco</span>
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <p class="text-sm font-semibold text-panemu-ink">{{ $product['name'] }}</p>
                                                <p class="mt-0.5 text-xs text-panemu-muted">{{ $product['quantity'] }} • Rp {{ number_format($product['unitPrice'], 0, ',', '.') }}/kg (DEMO)</p>
                                            </div>
                                            <strong class="shrink-0 text-right text-xs tabular-nums text-panemu-ink sm:text-sm">Rp {{ number_format($product['subtotal'], 0, ',', '.') }}</strong>
                                        </div>
                                    @endforeach
                                </div>

                                <fieldset class="mt-2 space-y-2 border-t border-panemu-line pt-3">
                                    <legend class="text-xs font-semibold text-panemu-ink">Contoh pilihan pengiriman — tidak disimpan</legend>
                                    @foreach ($group['shippingOptions'] as $option)
                                        <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-panemu-line p-3 text-xs transition hover:border-panemu-green">
                                            <input type="radio" name="shipping-{{ $loop->parent->index }}" @checked($loop->first) disabled class="mt-0.5 accent-panemu-green">
                                            <span class="min-w-0 flex-1">
                                                <span class="block font-semibold text-panemu-ink">{{ $option['name'] }} <span class="font-normal text-panemu-muted">({{ $option['eta'] }})</span></span>
                                                <span class="mt-1 block text-panemu-muted">Contoh biaya: Rp {{ number_format($option['fee'], 0, ',', '.') }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </fieldset>
                            </article>
                        @endforeach
                    </div>
                </section>

                <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="seller-note-heading">
                    <h2 id="seller-note-heading" class="font-display text-lg text-panemu-ink">Catatan untuk seller</h2>
                    <textarea disabled rows="3" class="mt-3 w-full resize-none rounded-xl border border-panemu-line bg-panemu-surface px-3 py-2.5 text-sm text-panemu-muted" placeholder="Kolom catatan ditampilkan sebagai contoh; belum disimpan."></textarea>
                    <p class="mt-2 text-xs text-panemu-muted">Input dinonaktifkan karena halaman ini hanya preview.</p>
                </section>
            </div>

            <aside class="h-fit rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5 lg:sticky lg:top-24 lg:col-span-4" aria-labelledby="checkout-summary-heading">
                <div class="flex items-start justify-between gap-2">
                    <h2 id="checkout-summary-heading" class="font-display text-xl text-panemu-ink">Ringkasan Tagihan</h2>
                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-900">DEMO</span>
                </div>
                <div class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-3"><span class="text-panemu-muted">Subtotal produk (contoh)</span><span class="font-semibold tabular-nums">Rp {{ number_format($subtotal, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-panemu-muted">Ongkos kirim (contoh)</span><span class="font-semibold tabular-nums">Rp {{ number_format($shippingTotal, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between gap-3 text-panemu-green"><span>Diskon (contoh)</span><span class="font-semibold tabular-nums">− Rp {{ number_format($discount, 0, ',', '.') }}</span></div>
                </div>
                <div class="mt-4 flex items-baseline justify-between gap-3 border-t border-panemu-line pt-4">
                    <span class="font-semibold text-panemu-ink">Total contoh</span>
                    <span class="font-display text-xl font-bold tabular-nums text-panemu-green">Rp {{ number_format($total, 0, ',', '.') }}</span>
                </div>
                <p class="mt-3 rounded-xl bg-amber-50 p-3 text-xs leading-5 text-amber-950">
                    Semua nominal di atas data demo, bukan perhitungan transaksi. Pengiriman dan diskon belum tersedia di sistem.
                </p>
                <a href="{{ route('design-preview.payment') }}" class="mt-4 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-4 py-3 text-sm font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                    Lanjut ke pembayaran (DEMO)
                    <span class="material-symbols-outlined text-lg" aria-hidden="true">arrow_forward</span>
                </a>
                <p class="mt-2 text-center text-xs text-panemu-muted">Tombol hanya membuka halaman preview, tidak membuat pesanan.</p>
            </aside>
        </div>
    </main>
@endsection
