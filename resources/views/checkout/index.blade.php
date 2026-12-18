@extends('layouts.panel')

@section('title', 'Checkout Saya — PANEMU')
@section('meta_description', 'Riwayat transaksi dan status pembayaran checkout PANEMU.')
@section('page_heading', 'Riwayat Transaksi')
@section('page_subheading', 'Lihat status pembayaran dan status pesanan Anda secara terpisah.')

@section('content')
    @php
        use App\Support\PaymentStatusPresenter;
        use App\Support\IndonesianDate;

        $badgeClasses = [
            'emerald' => 'bg-emerald-100 text-emerald-800',
            'amber' => 'bg-amber-100 text-amber-900',
            'sky' => 'bg-sky-100 text-sky-900',
            'rose' => 'bg-rose-100 text-rose-900',
            'slate' => 'bg-panemu-surface-alt text-panemu-muted',
        ];
    @endphp

    <div class="mx-auto w-full max-w-5xl space-y-4">
        <nav class="flex gap-2 overflow-x-auto pb-1" aria-label="Filter status pembayaran">
            @foreach ($filters as $key => $label)
                <a
                    href="{{ route('checkouts.index', $key === 'all' ? [] : ['status' => $key]) }}"
                    @class([
                        'shrink-0 rounded-full px-3.5 py-2 text-xs font-semibold transition',
                        'bg-panemu-green text-white' => $activeFilter === $key,
                        'bg-white text-panemu-muted ring-1 ring-panemu-line hover:text-panemu-green' => $activeFilter !== $key,
                    ])
                    @if ($activeFilter === $key) aria-current="page" @endif
                >{{ $label }}</a>
            @endforeach
        </nav>

        @forelse ($checkouts as $checkout)
            @php
                $badge = PaymentStatusPresenter::badge($checkout);
                $isPaid = PaymentStatusPresenter::isPaid($checkout);
            @endphp
            <article class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-semibold uppercase tracking-wide text-panemu-muted">{{ $checkout->checkout_number }}</p>
                        <p class="mt-1 text-sm text-panemu-muted">
                            {{ IndonesianDate::dateTime($checkout->created_at) }} ·
                            {{ $checkout->orders->count() }} penjual
                        </p>
                    </div>
                    <span @class(['inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold', $badgeClasses[$badge['tone']]])>
                        <x-ui.icon :name="PaymentStatusPresenter::icon($badge['state'])" class="h-3.5 w-3.5" />
                        {{ $badge['label'] }}
                    </span>
                </div>

                <div class="mt-3 grid gap-3 border-t border-panemu-line pt-3 text-sm sm:grid-cols-3">
                    <div>
                        <p class="text-xs text-panemu-muted">Total pembayaran</p>
                        <p class="mt-0.5 font-display text-lg tabular-nums text-panemu-ink">Rp {{ number_format($checkout->total_amount_idr, 0, ',', '.') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-panemu-muted">Metode pembayaran</p>
                        <p class="mt-0.5 font-semibold text-panemu-ink">{{ PaymentStatusPresenter::paymentMethodLabel($checkout->payment) }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-panemu-muted">Status pesanan</p>
                        <ul class="mt-0.5 space-y-0.5">
                            @foreach ($checkout->orders as $order)
                                <li class="truncate text-xs text-panemu-muted">
                                    <span class="font-medium text-panemu-ink">{{ $order->seller_name_snapshot }}</span>
                                    — {{ PaymentStatusPresenter::orderStatusLabel($order->status) }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('checkouts.show', $checkout) }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-panemu-outline px-3.5 py-2 text-xs font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                        Detail transaksi
                    </a>
                    @if ($isPaid)
                        <a href="{{ route('checkouts.receipt', $checkout) }}" class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl bg-panemu-green px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-panemu-green-dark">
                            <x-ui.icon name="receipt_long" class="h-3.5 w-3.5" />
                            Lihat bukti pembayaran
                        </a>
                    @elseif ($checkout->status === 'pending_payment')
                        <a href="{{ route('checkouts.payment', $checkout) }}" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-panemu-green px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-panemu-green-dark">
                            Selesaikan pembayaran
                        </a>
                        <a href="{{ route('checkouts.status', $checkout) }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-panemu-outline px-3.5 py-2 text-xs font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                            Status pembayaran
                        </a>
                    @else
                        <a href="{{ route('checkouts.status', $checkout) }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-panemu-outline px-3.5 py-2 text-xs font-semibold text-panemu-ink transition hover:border-panemu-green hover:text-panemu-green">
                            Status pembayaran
                        </a>
                    @endif
                </div>
            </article>
        @empty
            <section class="rounded-2xl border border-panemu-line bg-white p-8 text-center shadow-sm">
                <x-ui.icon name="receipt_long" class="mx-auto h-10 w-10 text-panemu-green" />
                <h2 class="mt-3 font-display text-lg text-panemu-ink">
                    {{ $activeFilter === 'all' ? 'Belum ada transaksi' : 'Tidak ada transaksi pada filter ini' }}
                </h2>
                <p class="mt-2 text-sm text-panemu-muted">
                    {{ $activeFilter === 'all'
                        ? 'Checkout yang dimulai dari keranjang atau kesepakatan negosiasi akan tampil di sini.'
                        : 'Coba pilih filter lain atau mulai checkout baru dari keranjang.' }}
                </p>
                <a href="{{ route('cart.index') }}" class="mt-4 inline-flex rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white hover:bg-panemu-green-dark">Buka keranjang</a>
            </section>
        @endforelse

        {{ $checkouts->links() }}
    </div>
@endsection