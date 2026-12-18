@extends('layouts.panel')

@section('title', 'Permintaan Pelanggan — PANEMU')
@section('page_heading', 'Permintaan Pelanggan')
@section('page_subheading', 'Tinjau dan kelola permintaan pembelian yang dikirim ke akun penjual Anda.')

@section('content')
    @if (session('status'))
        <x-ui.alert type="success" :messages="[session('status')]" />
    @endif
    @if ($errors->any())
        <x-ui.alert type="error" title="Permintaan belum berhasil diproses." :messages="$errors->all()" />
    @endif

    <div class="space-y-5">
        <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5" aria-label="Ringkasan status permintaan">
            @foreach ($statusLabels as $status => $label)
                <a href="{{ route('seller.management.index', array_merge($filters, ['status' => $status])) }}" class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm transition hover:border-panemu-green focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green">
                    <p class="text-sm text-panemu-muted">{{ $label }}</p>
                    <p class="mt-2 font-display text-2xl text-panemu-ink">{{ number_format((int) $statusCounts->get($status, 0), 0, ',', '.') }}</p>
                </a>
            @endforeach
        </section>

        <section class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5" aria-labelledby="requests-heading">
            <div class="flex flex-col gap-3 border-b border-panemu-line pb-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="requests-heading" class="font-display text-lg text-panemu-ink">Daftar permintaan</h2>
                    <p class="mt-1 text-sm text-panemu-muted">{{ number_format($totalCount, 0, ',', '.') }} permintaan tercatat</p>
                </div>
                <a href="{{ route('seller.application.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-panemu-green px-3.5 py-2 text-sm font-semibold text-panemu-green transition hover:bg-panemu-green-soft">
                    Kembali ke Ringkasan Penjual
                </a>
            </div>

            <form method="GET" action="{{ route('seller.management.index') }}" class="grid gap-3 py-4 sm:grid-cols-2 xl:grid-cols-5">
                <div class="sm:col-span-2 xl:col-span-2">
                    <label for="q" class="mb-1 block text-xs font-semibold text-panemu-muted">Cari pembeli atau produk</label>
                    <input id="q" name="q" value="{{ $filters['q'] ?? '' }}" type="search" maxlength="120" placeholder="Nama atau nama produk" class="w-full rounded-xl border border-panemu-outline bg-white px-3 py-2.5 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-semibold text-panemu-muted">Status</label>
                    <select id="status" name="status" class="w-full rounded-xl border border-panemu-outline bg-white px-3 py-2.5 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                        <option value="">Semua status</option>
                        @foreach ($statusLabels as $status => $label)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="from_date" class="mb-1 block text-xs font-semibold text-panemu-muted">Dari tanggal</label>
                    <input id="from_date" name="from_date" type="date" value="{{ $filters['from_date'] ?? '' }}" class="w-full rounded-xl border border-panemu-outline bg-white px-3 py-2.5 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                </div>
                <div>
                    <label for="to_date" class="mb-1 block text-xs font-semibold text-panemu-muted">Sampai tanggal</label>
                    <input id="to_date" name="to_date" type="date" value="{{ $filters['to_date'] ?? '' }}" class="w-full rounded-xl border border-panemu-outline bg-white px-3 py-2.5 text-sm focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20">
                </div>
                <div class="flex flex-wrap gap-2 sm:col-span-2 xl:col-span-5">
                    <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-panemu-green px-4 py-2 text-sm font-semibold text-white transition hover:bg-panemu-green-dark">Terapkan filter</button>
                    <a href="{{ route('seller.management.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-panemu-line px-4 py-2 text-sm font-semibold text-panemu-muted transition hover:bg-panemu-surface">Hapus filter</a>
                </div>
            </form>

            @if ($requests->isEmpty())
                <div class="rounded-xl bg-panemu-surface px-5 py-12 text-center">
                    <x-ui.icon name="shopping_cart" class="mx-auto h-10 w-10 text-panemu-green" />
                    <h3 class="mt-3 font-display text-lg text-panemu-ink">Belum ada permintaan</h3>
                    <p class="mt-1 text-sm text-panemu-muted">Permintaan pembelian yang dikirim ke produk Anda akan muncul di sini.</p>
                </div>
            @else
                <div class="space-y-3 md:hidden">
                    @foreach ($requests as $purchaseRequest)
                        @php
                            $badgeClass = match ($purchaseRequest->status) {
                                'pending' => 'bg-amber-50 text-amber-800',
                                'accepted' => 'bg-blue-50 text-blue-800',
                                'rejected', 'cancelled' => 'bg-rose-50 text-rose-800',
                                'completed' => 'bg-emerald-50 text-emerald-800',
                            };
                        @endphp
                        <article class="rounded-xl border border-panemu-line p-4">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <p class="text-xs font-semibold text-panemu-green">{{ $purchaseRequest->reference() }}</p>
                                    <h3 class="mt-1 font-semibold text-panemu-ink">{{ $purchaseRequest->items->first()?->product_name ?? 'Produk dihapus' }}</h3>
                                    @if ($purchaseRequest->items->count() > 1)
                                        <p class="mt-1 text-xs text-panemu-muted">dan {{ $purchaseRequest->items->count() - 1 }} produk lainnya</p>
                                    @endif
                                </div>
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $badgeClass }}">{{ $statusLabels[$purchaseRequest->status] }}</span>
                            </div>
                            <div class="mt-3 grid grid-cols-2 gap-3 border-t border-panemu-line pt-3 text-xs">
                                <div>
                                    <p class="text-panemu-muted">Pembeli</p>
                                    <p class="mt-0.5 font-medium text-panemu-ink">{{ $purchaseRequest->buyer->name }}</p>
                                </div>
                                <div>
                                    <p class="text-panemu-muted">Nilai indikatif</p>
                                    <p class="mt-0.5 font-medium text-panemu-ink">Rp {{ number_format($purchaseRequest->total_amount_idr, 0, ',', '.') }}</p>
                                </div>
                                <p class="col-span-2 text-panemu-muted">{{ $purchaseRequest->created_at->format('d M Y, H:i') }}</p>
                            </div>
                            <a href="{{ route('seller.management.show', $purchaseRequest) }}" class="mt-3 inline-flex min-h-9 w-full items-center justify-center rounded-lg bg-panemu-green-soft px-3 py-2 text-sm font-semibold text-panemu-green">Lihat detail</a>
                        </article>
                    @endforeach
                </div>
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full min-w-[760px] text-left">
                        <thead>
                            <tr class="border-b border-panemu-line text-xs uppercase tracking-wide text-panemu-muted">
                                <th scope="col" class="px-3 py-3 font-semibold">Permintaan</th>
                                <th scope="col" class="px-3 py-3 font-semibold">Pembeli</th>
                                <th scope="col" class="px-3 py-3 font-semibold">Produk</th>
                                <th scope="col" class="px-3 py-3 font-semibold">Nilai indikatif</th>
                                <th scope="col" class="px-3 py-3 font-semibold">Tanggal</th>
                                <th scope="col" class="px-3 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-3 py-3 text-right font-semibold">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-panemu-line">
                            @foreach ($requests as $purchaseRequest)
                                @php
                                    $badgeClass = match ($purchaseRequest->status) {
                                        'pending' => 'bg-amber-50 text-amber-800',
                                        'accepted' => 'bg-blue-50 text-blue-800',
                                        'rejected', 'cancelled' => 'bg-rose-50 text-rose-800',
                                        'completed' => 'bg-emerald-50 text-emerald-800',
                                    };
                                @endphp
                                <tr class="align-top text-sm">
                                    <td class="px-3 py-4 font-semibold text-panemu-ink">{{ $purchaseRequest->reference() }}</td>
                                    <td class="px-3 py-4 text-panemu-ink">{{ $purchaseRequest->buyer->name }}</td>
                                    <td class="px-3 py-4 text-panemu-muted">
                                        {{ $purchaseRequest->items->first()?->product_name ?? 'Produk dihapus' }}
                                        @if ($purchaseRequest->items->count() > 1)
                                            <span class="block text-xs">dan {{ $purchaseRequest->items->count() - 1 }} produk lainnya</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4 text-panemu-ink">Rp {{ number_format($purchaseRequest->total_amount_idr, 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap px-3 py-4 text-panemu-muted">{{ $purchaseRequest->created_at->format('d M Y, H:i') }}</td>
                                    <td class="px-3 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $badgeClass }}">{{ $statusLabels[$purchaseRequest->status] }}</span></td>
                                    <td class="px-3 py-4 text-right">
                                        <a href="{{ route('seller.management.show', $purchaseRequest) }}" class="font-semibold text-panemu-green hover:underline">Lihat</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $requests->links() }}</div>
            @endif
        </section>

        <p class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-5 text-amber-900">
            Nilai di atas adalah snapshot harga produk saat permintaan dikirim, bukan pembayaran atau transaksi yang telah diselesaikan. Stok tidak dikurangi maupun direservasi.
        </p>
    </div>
@endsection
