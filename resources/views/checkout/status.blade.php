@extends('layouts.panel')

@section('title', 'Status Pembayaran — PANEMU')
@section('meta_description', 'Pantau status pembayaran checkout PANEMU.')
@section('page_heading', 'Status Pembayaran')
@section('page_subheading', $checkout->checkout_number)

@section('content')
    @php
        use App\Support\PaymentStatusPresenter;
        use App\Support\IndonesianDate;

        $tone = PaymentStatusPresenter::tone($state);
        $toneClasses = [
            'emerald' => 'border-emerald-200 bg-emerald-50 text-emerald-900',
            'amber' => 'border-amber-200 bg-amber-50 text-amber-900',
            'sky' => 'border-sky-200 bg-sky-50 text-sky-900',
            'rose' => 'border-rose-200 bg-rose-50 text-rose-900',
            'slate' => 'border-panemu-line bg-panemu-surface text-panemu-ink',
        ];
        $iconToneClasses = [
            'emerald' => 'bg-emerald-100 text-emerald-700',
            'amber' => 'bg-amber-100 text-amber-700',
            'sky' => 'bg-sky-100 text-sky-700',
            'rose' => 'bg-rose-100 text-rose-700',
            'slate' => 'bg-panemu-surface-alt text-panemu-muted',
        ];
        $isPaid = PaymentStatusPresenter::isPaid($checkout);
        $canCheck = $checkout->payment !== null
            && $checkout->payment->status !== 'successful'
            && in_array($checkout->status, ['pending_payment', 'reconciliation_required'], true);
    @endphp

    <div class="mx-auto w-full max-w-3xl space-y-5" data-payment-status data-poll-url="{{ route('checkouts.status.json', $checkout) }}" data-terminal="{{ $isTerminal ? '1' : '0' }}">
        @if (session('payment_status'))
            <x-ui.alert type="success" :messages="[session('payment_status')]" />
        @endif
        @if ($errors->any())
            <x-ui.alert type="error" title="Status pembayaran belum dapat diperbarui." :messages="$errors->all()" />
        @endif

        <section @class(['rounded-2xl border p-5 shadow-sm sm:p-6', $toneClasses[$tone]])>
            <div class="flex items-start gap-4">
                <span @class(['flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl', $iconToneClasses[$tone]])>
                    <x-ui.icon :name="PaymentStatusPresenter::icon($state)" class="h-6 w-6" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-bold uppercase tracking-[0.12em] opacity-80">Status saat ini</p>
                    <h2 class="mt-1 font-display text-xl" data-status-label>{{ $stateLabel }}</h2>
                    <p class="mt-1 text-sm" data-status-message>{{ $stateMessage }}</p>
                    <p class="mt-2 hidden text-xs opacity-80" data-status-note></p>
                </div>
            </div>

            <dl class="mt-5 grid gap-3 border-t border-black/10 pt-4 text-sm sm:grid-cols-2">
                <div>
                    <dt class="opacity-70">Nomor transaksi</dt>
                    <dd class="mt-0.5 font-semibold">{{ $checkout->checkout_number }}</dd>
                </div>
                <div>
                    <dt class="opacity-70">Total pembayaran</dt>
                    <dd class="mt-0.5 font-semibold tabular-nums">Rp {{ number_format($checkout->total_amount_idr, 0, ',', '.') }}</dd>
                </div>
                <div>
                    <dt class="opacity-70">Metode pembayaran</dt>
                    <dd class="mt-0.5 font-semibold">{{ PaymentStatusPresenter::paymentMethodLabel($payment) }}</dd>
                </div>
                <div>
                    <dt class="opacity-70">Waktu transaksi</dt>
                    <dd class="mt-0.5 font-semibold">{{ IndonesianDate::dateTime($checkout->created_at) }}</dd>
                </div>
                @if ($checkout->expires_at && $checkout->status === 'pending_payment')
                    <div class="sm:col-span-2">
                        <dt class="opacity-70">Batas pembayaran</dt>
                        <dd class="mt-0.5 font-semibold">{{ IndonesianDate::dateTime($checkout->expires_at) }}</dd>
                    </div>
                @endif
                @if ($checkout->paid_at || $payment?->paid_at)
                    <div class="sm:col-span-2">
                        <dt class="opacity-70">Waktu pembayaran terverifikasi</dt>
                        <dd class="mt-0.5 font-semibold">{{ IndonesianDate::dateTime($payment?->paid_at ?? $checkout->paid_at) }}</dd>
                    </div>
                @endif
            </dl>
        </section>

        <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-6" aria-labelledby="next-heading">
            <h2 id="next-heading" class="font-display text-lg text-panemu-ink">Langkah selanjutnya</h2>

            @if ($isPaid)
                <p class="mt-2 text-sm text-panemu-muted">Pembayaran sudah lunas. Bukti transaksi Anda dapat dicetak atau disimpan sebagai PDF melalui dialog print browser.</p>
                <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                    <a href="{{ route('checkouts.receipt', $checkout) }}" class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-panemu-green-dark">
                        <x-ui.icon name="receipt_long" class="h-4 w-4" />
                        Lihat bukti transaksi
                    </a>
                    <a href="{{ route('checkouts.show', $checkout) }}" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl border border-panemu-outline px-4 py-2.5 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                        Lihat detail pesanan
                    </a>
                </div>
            @elseif ($state === PaymentStatusPresenter::PENDING)
                <p class="mt-2 text-sm text-panemu-muted">Selesaikan pembayaran sebelum batas waktu berakhir. Status pada halaman ini akan diperbarui otomatis setelah Midtrans mengirim notifikasi.</p>
                <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                    <a href="{{ route('checkouts.payment', $checkout) }}" class="inline-flex min-h-11 flex-1 items-center justify-center gap-2 rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-panemu-green-dark">
                        Buka halaman pembayaran
                    </a>
                    @if ($canCheck)
                        <form method="POST" action="{{ route('checkouts.status.check', $checkout) }}" class="flex-1">
                            @csrf
                            <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-panemu-outline px-4 py-2.5 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                                <x-ui.icon name="schedule" class="h-4 w-4" />
                                Periksa status pembayaran
                            </button>
                        </form>
                    @endif
                </div>
            @elseif ($state === PaymentStatusPresenter::RECONCILIATION)
                <p class="mt-2 text-sm text-panemu-muted">PANEMU sedang memeriksa pembayaran ini. Jangan melakukan pembayaran ulang. Tim PANEMU akan menghubungi Anda melalui notifikasi akun setelah status transaksi dikonfirmasi.</p>
                <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                    <a href="{{ route('checkouts.show', $checkout) }}" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl border border-panemu-outline px-4 py-2.5 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                        Lihat detail transaksi
                    </a>
                    @if ($canCheck)
                        <form method="POST" action="{{ route('checkouts.status.check', $checkout) }}" class="flex-1">
                            @csrf
                            <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-panemu-outline px-4 py-2.5 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                                Periksa ulang status
                            </button>
                        </form>
                    @endif
                </div>
            @else
                <p class="mt-2 text-sm text-panemu-muted">
                    @if ($state === PaymentStatusPresenter::EXPIRED)
                        Checkout ini sudah ditutup. Produk pada transaksi ini telah dilepas dari reservasi stok dan dapat dibeli kembali.
                    @else
                        Transaksi ini sudah ditutup. Jika Anda masih ingin membeli produk yang sama, mulai checkout baru dari keranjang.
                    @endif
                </p>
                <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                    <a href="{{ route('checkouts.show', $checkout) }}" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl border border-panemu-outline px-4 py-2.5 text-sm font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                        Lihat detail transaksi
                    </a>
                    <a href="{{ route('cart.index') }}" class="inline-flex min-h-11 flex-1 items-center justify-center rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-panemu-green-dark">
                        Buka keranjang
                    </a>
                </div>
            @endif

            @if (! $isTerminal)
                <div class="mt-4 flex items-center gap-2 rounded-xl bg-panemu-surface px-3 py-2.5 text-xs text-panemu-muted" data-poll-indicator>
                    <span class="h-2 w-2 shrink-0 animate-pulse rounded-full bg-panemu-green" aria-hidden="true"></span>
                    <span data-poll-text>Memeriksa status pembayaran secara berkala…</span>
                </div>
                <p class="mt-2 text-xs text-panemu-muted">Pemeriksaan otomatis berhenti setelah beberapa menit. Gunakan tombol “Periksa status pembayaran” untuk memperbarui secara manual.</p>
            @endif
        </section>

        <a href="{{ route('checkouts.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-panemu-green hover:underline">
            <x-ui.icon name="arrow_back" class="h-4 w-4" />
            Kembali ke riwayat transaksi
        </a>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const root = document.querySelector('[data-payment-status]');
            if (!root) return;

            // Polling hanya membaca status dari backend. Tidak pernah mengubah status.
            const pollUrl = root.dataset.pollUrl;
            const terminal = root.dataset.terminal === '1';
            if (!pollUrl || terminal) return;

            const MAX_ATTEMPTS = 30;      // ± 5 menit pada interval 10 detik
            const INTERVAL_MS = 10000;
            let attempts = 0;
            let timer = null;

            const labelEl = root.querySelector('[data-status-label]');
            const messageEl = root.querySelector('[data-status-message]');
            const noteEl = root.querySelector('[data-status-note]');
            const pollText = root.querySelector('[data-poll-text]');
            const indicator = root.querySelector('[data-poll-indicator]');

            const stopPolling = (message) => {
                if (timer) window.clearTimeout(timer);
                timer = null;
                if (indicator) indicator.classList.add('hidden');
                if (message && pollText) pollText.textContent = message;
            };

            const applyState = (data) => {
                if (labelEl) labelEl.textContent = data.label;
                if (messageEl) messageEl.textContent = data.message;

                if (data.terminal) {
                    stopPolling('Pemeriksaan otomatis selesai.');
                    if (noteEl) {
                        noteEl.textContent = 'Muat ulang halaman untuk melihat langkah selanjutnya.';
                        noteEl.classList.remove('hidden');
                    }
                    return;
                }

                if (data.state === 'verifying' && noteEl) {
                    noteEl.textContent = 'Menunggu konfirmasi resmi Midtrans.';
                    noteEl.classList.remove('hidden');
                }
            };

            const poll = async () => {
                attempts += 1;

                try {
                    const response = await fetch(pollUrl, {
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });

                    if (response.status === 429 || response.status === 401 || response.status === 404) {
                        stopPolling('Pemeriksaan otomatis dihentikan.');
                        return;
                    }

                    if (response.ok) {
                        applyState(await response.json());
                    }
                } catch (error) {
                    // Gangguan jaringan sesaat: biarkan percobaan berikutnya mencoba lagi.
                }

                if (attempts >= MAX_ATTEMPTS) {
                    stopPolling('Pemeriksaan otomatis berhenti. Periksa status secara manual.');
                    return;
                }

                timer = window.setTimeout(poll, INTERVAL_MS);
            };

            timer = window.setTimeout(poll, INTERVAL_MS);
            window.addEventListener('pagehide', () => stopPolling());
        })();
    </script>
@endpush