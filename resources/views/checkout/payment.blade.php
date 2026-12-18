@extends('layouts.panel')

@section('title', 'Selesaikan Pembayaran — PANEMU')
@section('meta_description', 'Selesaikan pembayaran checkout PANEMU melalui Midtrans Sandbox.')
@section('page_heading', 'Selesaikan Pembayaran')
@section('page_subheading', $checkout->checkout_number)

@section('content')
    @php
        use App\Support\PaymentStatusPresenter;

        $isPending = $state === PaymentStatusPresenter::PENDING;
        $isQrisCore = $payment !== null
            && $payment->provider === \App\Models\Payment::PROVIDER_MIDTRANS_CORE_QRIS;
        $hasQris = $isQrisCore && $payment->status === 'pending' && filled($payment->qr_code_url);
        $snapPending = $payment !== null
            && $payment->provider === \App\Models\Payment::PROVIDER_MIDTRANS_SNAP
            && $payment->status === 'pending'
            && filled($payment->redirect_url);
        $remainingMinutes = $checkout->expires_at?->isFuture()
            ? (int) now()->diffInMinutes($checkout->expires_at)
            : 0;
        $methodLabel = PaymentStatusPresenter::paymentMethodLabel($payment);
        $toneClasses = [
            'emerald' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
            'amber' => 'border-amber-200 bg-amber-50 text-amber-900',
            'sky' => 'border-sky-200 bg-sky-50 text-sky-900',
            'rose' => 'border-rose-200 bg-rose-50 text-rose-900',
            'slate' => 'border-panemu-line bg-panemu-surface text-panemu-ink',
        ];
        $badgeClasses = [
            'emerald' => 'bg-emerald-100 text-emerald-800',
            'amber' => 'bg-amber-100 text-amber-900',
            'sky' => 'bg-sky-100 text-sky-900',
            'rose' => 'bg-rose-100 text-rose-900',
            'slate' => 'bg-panemu-surface-alt text-panemu-muted',
        ];
        $stateTone = PaymentStatusPresenter::tone($state);
    @endphp

    <div class="mx-auto w-full max-w-5xl space-y-5">
        @if ($errors->any())
            <x-ui.alert type="error" title="Pembayaran belum dapat diproses." :messages="$errors->all()" />
        @endif

        <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <p class="text-xs font-bold uppercase tracking-[0.12em] text-panemu-muted">Total pembayaran</p>
                    <p class="mt-1 font-display text-3xl text-panemu-ink">Rp {{ number_format($checkout->total_amount_idr, 0, ',', '.') }}</p>
                    <p class="mt-2 text-sm text-panemu-muted">Nomor transaksi <span class="font-semibold text-panemu-ink">{{ $checkout->checkout_number }}</span></p>
                </div>
                <span @class(['inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-semibold', $badgeClasses[$stateTone]])>
                    <x-ui.icon :name="PaymentStatusPresenter::icon($state)" class="h-4 w-4" />
                    {{ $stateLabel }}
                </span>
            </div>

            <dl class="mt-5 grid gap-3 border-t border-panemu-line pt-4 text-sm sm:grid-cols-3">
                <div>
                    <dt class="text-panemu-muted">Tanggal transaksi</dt>
                    <dd class="mt-0.5 font-semibold text-panemu-ink">{{ \App\Support\IndonesianDate::dateTime($checkout->created_at) }}</dd>
                </div>
                <div>
                    <dt class="text-panemu-muted">Batas waktu pembayaran</dt>
                    <dd class="mt-0.5 font-semibold text-panemu-ink">
                        @if ($isPending && $checkout->expires_at)
                            {{ \App\Support\IndonesianDate::dateTime($checkout->expires_at) }}
                            <span class="block text-xs font-medium text-amber-700">± {{ max(0, $remainingMinutes) }} menit lagi</span>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-panemu-muted">Metode pembayaran</dt>
                    <dd class="mt-0.5 font-semibold text-panemu-ink">{{ $methodLabel }}</dd>
                </div>
            </dl>

            <p @class(['mt-4 rounded-xl border px-4 py-3 text-sm', $toneClasses[$stateTone]])>{{ $stateMessage }}</p>
        </section>

        <div class="grid items-start gap-5 lg:grid-cols-12">
            <div class="space-y-5 lg:col-span-7">
                @if ($isPending)
                    <section class="rounded-2xl border-2 border-panemu-green bg-white p-4 shadow-sm sm:p-6" aria-labelledby="qris-heading">
                        <div class="flex items-start gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-panemu-green-soft font-display text-[11px] font-bold text-panemu-green" aria-hidden="true">QRIS</span>
                            <div class="min-w-0">
                                <h2 id="qris-heading" class="font-display text-lg text-panemu-ink">QRIS</h2>
                                <p class="mt-1 text-sm text-panemu-muted">Scan sekali dengan aplikasi pembayaran apa pun yang mendukung QRIS: mobile banking, e-wallet, atau e-money.</p>
                            </div>
                        </div>

                        @if ($hasQris)
                            <div class="mt-5 rounded-xl border border-panemu-line bg-white p-4 text-center" data-qris-panel>
                                <p class="text-xs font-semibold uppercase tracking-wide text-panemu-muted">Nominal yang harus dibayar</p>
                                <p class="mt-1 font-display text-2xl text-panemu-ink">Rp {{ number_format($checkout->total_amount_idr, 0, ',', '.') }}</p>
                                <div class="mx-auto mt-4 w-full max-w-[260px] rounded-xl border border-panemu-line bg-white p-3">
                                    <img
                                        src="{{ $payment->qr_code_url }}"
                                        alt="Kode QRIS resmi Midtrans untuk pembayaran {{ $checkout->checkout_number }}"
                                        class="mx-auto block h-auto w-full max-w-[236px]"
                                        width="236"
                                        height="236"
                                        loading="eager"
                                        referrerpolicy="no-referrer"
                                        data-qris-image
                                    >
                                </div>
                                <p class="mt-3 text-xs text-panemu-muted">Kode QR ini dibuat langsung oleh Midtrans (Core API QRIS) untuk transaksi <span class="font-semibold text-panemu-ink">{{ $checkout->checkout_number }}</span>.</p>
                            </div>

                            <ol class="mt-4 space-y-2 rounded-xl bg-panemu-surface p-4 text-sm text-panemu-muted">
                                <li class="flex gap-2"><span class="font-semibold text-panemu-green">1.</span><span>Buka aplikasi pembayaran atau mobile banking yang mendukung <strong class="text-panemu-ink">QRIS</strong>.</span></li>
                                <li class="flex gap-2"><span class="font-semibold text-panemu-green">2.</span><span>Scan kode QR di atas, lalu periksa nama merchant dan nominal <strong class="text-panemu-ink">Rp {{ number_format($checkout->total_amount_idr, 0, ',', '.') }}</strong>.</span></li>
                                <li class="flex gap-2"><span class="font-semibold text-panemu-green">3.</span><span>Selesaikan pembayaran sebelum batas waktu berakhir. Status halaman ini diperbarui setelah notifikasi resmi Midtrans diterima.</span></li>
                            </ol>

                            <p class="mt-3 flex items-start gap-2 text-xs leading-5 text-panemu-muted">
                                <x-ui.icon name="info" class="mt-0.5 h-4 w-4 shrink-0" />
                                <span>Jangan membayar ulang selama status masih menunggu. Jika kode QR tidak dapat dibuka, periksa koneksi Anda atau gunakan tombol periksa status di bawah.</span>
                            </p>

                            <a href="{{ route('checkouts.status', $checkout) }}" class="mt-5 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-4 py-3 text-sm font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                                <x-ui.icon name="schedule" class="h-4 w-4" />
                                Sudah membayar? Periksa status pembayaran
                            </a>
                        @elseif ($isQrisCore)
                            <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" data-qris-retry>
                                <p class="font-semibold">Kode QRIS belum dapat ditampilkan.</p>
                                <p class="mt-1 text-xs leading-5">Jangan melakukan pembayaran ulang. Buka halaman status pembayaran dan gunakan tombol “Periksa status pembayaran” untuk memastikan status transaksi di Midtrans terlebih dahulu.</p>
                            </div>
                            <a href="{{ route('checkouts.status', $checkout) }}" class="mt-5 inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-4 py-3 text-sm font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                                <x-ui.icon name="schedule" class="h-4 w-4" />
                                Periksa status pembayaran
                            </a>
                        @elseif ($snapPending)
                            <ol class="mt-4 space-y-2 rounded-xl bg-panemu-surface p-4 text-sm text-panemu-muted">
                                <li class="flex gap-2"><span class="font-semibold text-panemu-green">1.</span><span>Halaman pembayaran Midtrans sudah dibuat untuk transaksi ini.</span></li>
                                <li class="flex gap-2"><span class="font-semibold text-panemu-green">2.</span><span>Pilih metode pembayaran di halaman Midtrans, lalu selesaikan pembayaran sebelum batas waktu berakhir.</span></li>
                                <li class="flex gap-2"><span class="font-semibold text-panemu-green">3.</span><span>Status pembayaran diverifikasi melalui notifikasi resmi Midtrans.</span></li>
                            </ol>

                            <form method="POST" action="{{ route('checkouts.pay', $checkout) }}" class="mt-5" data-payment-form data-loading-label="Mengarahkan ke Midtrans…">
                                @csrf
                                <button
                                    type="submit"
                                    data-submit-button
                                    class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-4 py-3 text-sm font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
                                >
                                    <span data-button-label>Buka Kembali Halaman Pembayaran Midtrans</span>
                                    <span data-button-spinner class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white" aria-hidden="true"></span>
                                </button>
                                <p class="mt-2 text-center text-xs text-panemu-muted">Anda akan diarahkan ke halaman pembayaran Midtrans Sandbox. PANEMU tidak menyimpan data kartu atau PIN Anda.</p>
                            </form>

                            <a href="{{ route('checkouts.status', $checkout) }}" class="mt-3 inline-flex w-full min-h-11 items-center justify-center rounded-xl border border-panemu-line px-4 py-2.5 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                                Sudah membayar? Periksa status pembayaran
                            </a>
                        @else
                            <ol class="mt-4 space-y-2 rounded-xl bg-panemu-surface p-4 text-sm text-panemu-muted">
                                <li class="flex gap-2"><span class="font-semibold text-panemu-green">1.</span><span>Klik <strong class="text-panemu-ink">Tampilkan Kode QRIS</strong> untuk membuat kode QR resmi Midtrans langsung di halaman ini.</span></li>
                                <li class="flex gap-2"><span class="font-semibold text-panemu-green">2.</span><span>Scan kode QR dengan aplikasi pembayaran atau mobile banking yang mendukung QRIS.</span></li>
                                <li class="flex gap-2"><span class="font-semibold text-panemu-green">3.</span><span>Periksa nominal <strong class="text-panemu-ink">Rp {{ number_format($checkout->total_amount_idr, 0, ',', '.') }}</strong> sebelum menyelesaikan pembayaran.</span></li>
                                <li class="flex gap-2"><span class="font-semibold text-panemu-green">4.</span><span>Status pembayaran diverifikasi melalui notifikasi resmi Midtrans.</span></li>
                            </ol>

                            <form method="POST" action="{{ route('checkouts.pay.qris', $checkout) }}" class="mt-5" data-payment-form data-loading-label="Menyiapkan kode QRIS…">
                                @csrf
                                <button
                                    type="submit"
                                    data-submit-button
                                    class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-4 py-3 text-sm font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
                                >
                                    <span data-button-label>Tampilkan Kode QRIS</span>
                                    <span data-button-spinner class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white" aria-hidden="true"></span>
                                </button>
                                <p class="mt-2 text-center text-xs text-panemu-muted">Kode QR dibuat oleh Midtrans Sandbox dan hanya berlaku untuk transaksi ini.</p>
                            </form>

                            <div class="mt-5 border-t border-panemu-line pt-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-panemu-muted">Metode lain</p>
                                <form method="POST" action="{{ route('checkouts.pay', $checkout) }}" class="mt-2" data-payment-form data-loading-label="Mengarahkan ke Midtrans…">
                                    @csrf
                                    <button
                                        type="submit"
                                        data-submit-button
                                        class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-panemu-outline bg-white px-4 py-2.5 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-70"
                                    >
                                        <span data-button-label>Bayar di Halaman Midtrans (metode lain)</span>
                                        <span data-button-spinner class="hidden h-4 w-4 animate-spin rounded-full border-2 border-panemu-outline border-t-panemu-green" aria-hidden="true"></span>
                                    </button>
                                    <p class="mt-2 text-center text-xs text-panemu-muted">Metode lain (transfer bank, e-wallet, kartu) dibuka melalui halaman resmi Midtrans.</p>
                                </form>
                            </div>

                            <a href="{{ route('checkouts.status', $checkout) }}" class="mt-3 inline-flex w-full min-h-11 items-center justify-center rounded-xl border border-panemu-line px-4 py-2.5 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                                Sudah membayar? Periksa status pembayaran
                            </a>
                        @endif
                    </section>
                @else
                    <section @class(['rounded-2xl border p-4 shadow-sm sm:p-6', $toneClasses[$stateTone]])>
                        <div class="flex items-start gap-3">
                            <x-ui.icon :name="PaymentStatusPresenter::icon($state)" class="mt-0.5 h-6 w-6 shrink-0" />
                            <div class="min-w-0">
                                <h2 class="font-display text-lg">{{ $stateLabel }}</h2>
                                <p class="mt-1 text-sm">{{ $stateMessage }}</p>
                                @if ($checkout->failure_reason)
                                    <p class="mt-2 text-xs opacity-80">{{ $checkout->failure_reason }}</p>
                                @endif
                            </div>
                        </div>
                        <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                            <a href="{{ route('checkouts.status', $checkout) }}" class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-panemu-green-dark">
                                <x-ui.icon name="schedule" class="h-4 w-4" />
                                Lihat status pembayaran
                            </a>
                            <a href="{{ route('checkouts.show', $checkout) }}" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl border border-panemu-outline bg-white px-4 py-2.5 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                                Lihat detail transaksi
                            </a>
                        </div>
                    </section>
                @endif

                <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-6" aria-labelledby="cost-heading">
                    <h2 id="cost-heading" class="font-display text-lg text-panemu-ink">Rincian biaya</h2>
                    <div class="mt-3 divide-y divide-panemu-line">
                        @foreach ($checkout->orders as $order)
                            <div class="py-3">
                                <p class="text-xs font-semibold uppercase tracking-wide text-panemu-muted">{{ $order->seller_name_snapshot }}</p>
                                @foreach ($order->items as $item)
                                    <div class="mt-2 flex items-start justify-between gap-3 text-sm">
                                        <div class="min-w-0">
                                            <p class="font-medium text-panemu-ink">{{ $item->product_name_snapshot }}</p>
                                            <p class="text-xs text-panemu-muted">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }} {{ $item->unit_code_snapshot }} × Rp {{ number_format($item->unit_price_idr, 0, ',', '.') }}</p>
                                        </div>
                                        <p class="shrink-0 font-semibold tabular-nums text-panemu-ink">Rp {{ number_format($item->line_total_idr, 0, ',', '.') }}</p>
                                    </div>
                                @endforeach
                                @if ((int) $order->shipping_fee_idr > 0)
                                    <div class="mt-2 flex justify-between gap-3 text-sm">
                                        <span class="text-panemu-muted">Ongkir · {{ $order->shipping_method ?? 'sesuai konfirmasi penjual' }}</span>
                                        <span class="shrink-0 tabular-nums text-panemu-ink">Rp {{ number_format($order->shipping_fee_idr, 0, ',', '.') }}</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div class="mt-3 space-y-2 border-t border-panemu-line pt-3 text-sm">
                        <div class="flex justify-between gap-3"><span class="text-panemu-muted">Subtotal produk</span><span class="tabular-nums">Rp {{ number_format($checkout->product_subtotal_idr, 0, ',', '.') }}</span></div>
                        <div class="flex justify-between gap-3"><span class="text-panemu-muted">Total ongkos kirim</span><span class="tabular-nums">Rp {{ number_format($checkout->shipping_total_idr, 0, ',', '.') }}</span></div>
                        <div class="flex justify-between gap-3 border-t border-panemu-line pt-3 text-base"><span class="font-semibold text-panemu-ink">Total pembayaran</span><strong class="tabular-nums text-panemu-green">Rp {{ number_format($checkout->total_amount_idr, 0, ',', '.') }}</strong></div>
                    </div>
                    <p class="mt-2 text-xs text-panemu-muted">PANEMU tidak menambahkan biaya lain di luar yang tercatat pada transaksi ini.</p>
                </section>
            </div>

            <aside class="space-y-4 lg:col-span-5 lg:sticky lg:top-24">
                <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="ship-heading">
                    <h2 id="ship-heading" class="font-display text-base text-panemu-ink">Alamat pengiriman</h2>
                    <p class="mt-2 whitespace-pre-line text-sm text-panemu-muted">{{ $checkout->shipping_address_snapshot }}</p>
                </section>

                <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="orders-heading">
                    <h2 id="orders-heading" class="font-display text-base text-panemu-ink">Pesanan pada transaksi ini</h2>
                    <p class="mt-1 text-xs text-panemu-muted">Satu pembayaran untuk {{ $checkout->orders->count() }} penjual.</p>
                    <ul class="mt-3 space-y-2">
                        @foreach ($checkout->orders as $order)
                            <li class="flex items-center justify-between gap-3 rounded-xl bg-panemu-surface px-3 py-2 text-sm">
                                <span class="min-w-0 truncate font-medium text-panemu-ink">{{ $order->seller_name_snapshot }}</span>
                                <span class="shrink-0 tabular-nums text-panemu-muted">Rp {{ number_format($order->total_amount_idr, 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>

                <section class="rounded-2xl border border-panemu-line bg-panemu-surface p-4 text-xs leading-5 text-panemu-muted sm:p-5">
                    <p class="font-semibold text-panemu-ink">Keamanan pembayaran</p>
                    <ul class="mt-2 space-y-1.5">
                        <li>Status lunas hanya ditetapkan setelah notifikasi Midtrans terverifikasi tanda tangannya.</li>
                        <li>Mengembalikan browser ke PANEMU tidak pernah dianggap sebagai bukti pembayaran.</li>
                        <li>Jangan membayar ulang selama status masih <em>menunggu</em> atau <em>sedang diperiksa</em>.</li>
                    </ul>
                </section>
            </aside>
        </div>

        <div class="flex flex-wrap gap-3 text-sm">
            <a href="{{ route('checkouts.show', $checkout) }}" class="inline-flex items-center gap-1.5 font-semibold text-panemu-green hover:underline">
                <x-ui.icon name="arrow_back" class="h-4 w-4" />
                Kembali ke detail checkout
            </a>
            @if ($isPending)
                <a href="{{ route('checkouts.status', $checkout) }}" class="inline-flex items-center gap-1.5 font-semibold text-panemu-muted hover:text-panemu-green hover:underline">
                    Periksa status pembayaran
                </a>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-payment-form]').forEach((form) => {
            form.addEventListener('submit', () => {
                const button = form.querySelector('[data-submit-button]');
                if (!button || button.disabled) return;
                button.disabled = true;
                const spinner = form.querySelector('[data-button-spinner]');
                const label = form.querySelector('[data-button-label]');
                if (spinner) spinner.classList.remove('hidden');
                if (label) label.textContent = form.dataset.loadingLabel || 'Memproses…';
            });
        });
    </script>
@endpush