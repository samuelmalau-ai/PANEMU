@extends('layouts.checkout-preview')

@section('title', 'Preview Metode Pembayaran — PANEMU')

@section('content')
    <main id="konten-utama" class="mx-auto w-full max-w-7xl space-y-5 px-4 py-6 sm:px-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wide text-panemu-green">Preview desain</p>
                <h1 class="mt-1 font-display text-2xl text-panemu-ink sm:text-3xl">Pilih Metode Pembayaran</h1>
                <p class="mt-1 max-w-2xl text-sm text-panemu-muted">Tata letak pilihan metode pembayaran. PANEMU belum terhubung ke payment gateway.</p>
            </div>
            <a href="{{ route('design-preview.checkout') }}" class="inline-flex min-h-10 items-center gap-2 text-sm font-semibold text-panemu-green hover:underline">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">arrow_back</span>
                Kembali ke checkout preview
            </a>
        </div>

        <div class="grid items-start gap-5 lg:grid-cols-12">
            <div class="space-y-4 lg:col-span-8">
                <form method="GET" action="{{ route('design-preview.payment.instruction') }}" class="space-y-4">
                    <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="bank-methods-heading">
                        <div class="flex items-center gap-2 border-b border-panemu-line pb-3">
                            <span class="material-symbols-outlined text-panemu-green" aria-hidden="true">account_balance</span>
                            <h2 id="bank-methods-heading" class="font-display text-lg">Transfer Bank / Virtual Account</h2>
                        </div>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            @foreach ($banks as $bank)
                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-panemu-line p-3 transition hover:border-panemu-green">
                                    <input type="radio" name="method" value="va:{{ $bank }}" class="accent-panemu-green">
                                    <span class="flex h-9 min-w-12 items-center justify-center rounded-lg border border-panemu-line bg-panemu-surface px-2 text-xs font-bold text-panemu-secondary">{{ $bank }}</span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-semibold">{{ $bank }} Virtual Account</span>
                                        <span class="block text-xs text-panemu-muted">Pilihan desain saja • gateway belum aktif</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </section>

                    <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="qris-heading">
                        <div class="flex items-center gap-2 border-b border-panemu-line pb-3">
                            <span class="material-symbols-outlined text-panemu-green" aria-hidden="true">qr_code_2</span>
                            <h2 id="qris-heading" class="font-display text-lg">QRIS</h2>
                        </div>
                        <label class="mt-3 flex cursor-pointer items-start gap-3 rounded-xl border border-panemu-line p-4 hover:border-panemu-green">
                            <input type="radio" name="method" value="qris" checked class="mt-1 accent-panemu-green">
                            <span class="flex h-9 min-w-12 items-center justify-center rounded-lg bg-panemu-green-soft px-2 text-xs font-bold text-panemu-green">QRIS</span>
                            <span>
                                <span class="block text-sm font-semibold">Tampilan QRIS</span>
                                <span class="mt-1 block text-xs leading-5 text-panemu-muted">Kode QR asli belum tersedia. Tidak ada pembayaran yang dapat diproses.</span>
                            </span>
                        </label>
                    </section>

                    <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="wallet-heading">
                        <div class="flex items-center gap-2 border-b border-panemu-line pb-3">
                            <span class="material-symbols-outlined text-panemu-green" aria-hidden="true">account_balance_wallet</span>
                            <h2 id="wallet-heading" class="font-display text-lg">E-Wallet</h2>
                        </div>
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            @foreach ($wallets as $wallet)
                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-panemu-line p-3 hover:border-panemu-green">
                                    <input type="radio" name="method" value="ewallet:{{ $wallet }}" class="accent-panemu-green">
                                    <span class="text-sm font-semibold">{{ $wallet }}</span>
                                    <span class="ml-auto text-[11px] text-panemu-muted">DEMO</span>
                                </label>
                            @endforeach
                        </div>
                    </section>

                    <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-4 py-3 text-sm font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2 sm:w-auto sm:min-w-64">
                        Lihat instruksi (DEMO)
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">arrow_forward</span>
                    </button>
                    <p class="text-xs text-panemu-muted">Melanjutkan hanya menampilkan mockup instruksi berdasarkan pilihan Anda.</p>
                </form>
            </div>

            <aside class="h-fit rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5 lg:sticky lg:top-24 lg:col-span-4" aria-labelledby="payment-summary-heading">
                <div class="flex items-start justify-between gap-2 border-b border-panemu-line pb-3">
                    <div>
                        <h2 id="payment-summary-heading" class="font-display text-xl">Ringkasan Pesanan</h2>
                        <p class="mt-1 text-xs text-panemu-muted">Referensi: DEMO-0001</p>
                    </div>
                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[10px] font-bold text-amber-900">DEMO</span>
                </div>
                <div class="mt-3 space-y-2 border-b border-panemu-line pb-3 text-xs">
                    @foreach ($items as $item)
                        <div class="flex justify-between gap-3">
                            <span class="text-panemu-muted">{{ $item['name'] }} ({{ $item['quantity'] }})</span>
                            <span class="shrink-0 font-medium tabular-nums">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
                <div class="mt-3 space-y-2 text-xs">
                    <div class="flex justify-between gap-3"><span class="text-panemu-muted">Subtotal (DEMO)</span><span class="tabular-nums">Rp {{ number_format($subtotal, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between gap-3"><span class="text-panemu-muted">Ongkir (DEMO)</span><span class="tabular-nums">Rp {{ number_format($shippingTotal, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between gap-3 text-panemu-green"><span>Diskon (DEMO)</span><span class="tabular-nums">− Rp {{ number_format($discount, 0, ',', '.') }}</span></div>
                </div>
                <div class="mt-4 flex items-baseline justify-between gap-3 border-t border-panemu-line pt-4">
                    <span class="text-sm font-semibold">Total pembayaran (DEMO)</span>
                    <span class="font-display text-lg font-bold tabular-nums text-panemu-green">Rp {{ number_format($total, 0, ',', '.') }}</span>
                </div>
                <p class="mt-3 rounded-xl bg-amber-50 p-3 text-xs leading-5 text-amber-950">Nominal contoh. Tidak ada tagihan yang dibuat dan tidak ada gateway yang dihubungi.</p>
            </aside>
        </div>
    </main>
@endsection
