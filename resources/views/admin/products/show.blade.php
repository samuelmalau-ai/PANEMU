@extends('layouts.admin-panel')

@section('title', 'Detail Produk — PANEMU')
@section('breadcrumb_label', 'Detail Produk')
@section('page_heading', 'Detail Produk')
@section('page_subheading', 'Periksa informasi produk dan riwayat keputusan sebelum mengambil tindakan.')

@section('content')
    @if (session('status'))
        <x-ui.alert type="success" :messages="[session('status')]" />
    @endif
    @if ($errors->any())
        <x-ui.alert type="error" title="Tindakan produk belum berhasil." :messages="$errors->all()" />
    @endif

    @php
        $moderationLabels = [
            'pending_review' => 'Menunggu Persetujuan',
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
        ];
        $formatQuantity = static function ($value): string {
            $formatted = number_format((float) $value, 3, ',', '.');

            return str_contains($formatted, ',')
                ? rtrim(rtrim($formatted, '0'), ',')
                : $formatted;
        };
    @endphp

    <a href="{{ route('admin.products.index', ['status' => $product->moderation_status ?? 'all']) }}" class="inline-flex min-h-10 items-center rounded-xl border border-panemu-outline bg-white px-4 py-2 text-sm font-semibold text-panemu-ink hover:border-panemu-green">
        Kembali ke Manajemen Produk
    </a>

    <div class="grid gap-5 lg:grid-cols-[minmax(0,1.3fr)_minmax(18rem,0.7fr)]">
        <section class="space-y-5 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-6">
            @if ($product->images->isNotEmpty())
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($product->images as $image)
                        <img
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($image->path) }}"
                            alt="{{ $image->alt_text ?: $product->name }}"
                            class="max-h-80 w-full rounded-xl border border-panemu-line object-cover"
                        >
                    @endforeach
                </div>
            @endif
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-display text-xl text-panemu-ink">{{ $product->name }}</h2>
                    <span class="rounded-full bg-panemu-surface px-3 py-1 text-xs font-semibold text-panemu-ink">
                        {{ $moderationLabels[$product->moderation_status] ?? 'Belum diajukan' }}
                    </span>
                </div>
                <p class="mt-2 text-sm text-panemu-muted">{{ $product->category?->name ?? 'Kategori tidak tersedia' }}</p>
                <p class="mt-4 whitespace-pre-line text-sm leading-6 text-panemu-ink">{{ $product->description }}</p>
            </div>
            <dl class="grid gap-3 border-t border-panemu-line pt-4 sm:grid-cols-2">
                <div><dt class="text-xs text-panemu-muted">Harga satuan</dt><dd class="mt-1 font-semibold text-panemu-ink">Rp {{ number_format($product->price_idr, 0, ',', '.') }}/{{ $product->unit_code }}</dd></div>
                <div><dt class="text-xs text-panemu-muted">Stok tersedia</dt><dd class="mt-1 font-semibold text-panemu-ink">{{ $formatQuantity($product->stock_quantity) }} {{ $product->unit_code }}</dd></div>
                <div><dt class="text-xs text-panemu-muted">Minimum pembelian (MOQ)</dt><dd class="mt-1 font-semibold text-panemu-ink">{{ $formatQuantity($product->minimum_purchase_quantity) }} {{ $product->unit_code }}</dd></div>
                @if ($product->wholesale_price_idr)
                    <div><dt class="text-xs text-panemu-muted">Harga grosir</dt><dd class="mt-1 font-semibold text-panemu-ink">Rp {{ number_format($product->wholesale_price_idr, 0, ',', '.') }}/{{ $product->unit_code }}</dd></div>
                    <div><dt class="text-xs text-panemu-muted">Minimum pembelian grosir</dt><dd class="mt-1 font-semibold text-panemu-ink">{{ $formatQuantity($product->wholesale_minimum_quantity) }} {{ $product->unit_code }}</dd></div>
                @endif
                <div><dt class="text-xs text-panemu-muted">Status masa tayang</dt><dd class="mt-1 font-semibold text-panemu-ink">{{ ucfirst($product->status) }}</dd></div>
                @if ($product->published_at)
                    <div><dt class="text-xs text-panemu-muted">Mulai tayang</dt><dd class="mt-1 font-semibold text-panemu-ink">{{ $product->published_at->format('d M Y H:i') }}</dd></div>
                @endif
                @if ($product->expires_at)
                    <div><dt class="text-xs text-panemu-muted">Masa tayang berakhir</dt><dd class="mt-1 font-semibold text-panemu-ink">{{ $product->expires_at->format('d M Y H:i') }}</dd></div>
                @endif
            </dl>
        </section>

        <aside class="space-y-5">
            <section class="rounded-2xl border border-panemu-line bg-white p-5 shadow-sm">
                <h2 class="font-display text-lg text-panemu-ink">Informasi Penjual</h2>
                <p class="mt-3 font-semibold text-panemu-ink">{{ $sellerProfile?->farm_name ?? $sellerProfile?->store_name ?? 'Penjual tidak ditemukan' }}</p>
                <p class="mt-1 text-sm text-panemu-muted">{{ $sellerType }} · {{ $sellerProfile?->user?->name }}</p>
                <p class="mt-1 text-sm text-panemu-muted">{{ $sellerProfile?->city }}{{ $sellerProfile?->province ? ', '.$sellerProfile->province : '' }}</p>
            </section>

            @if ($product->moderation_status === 'pending_review')
                <section class="space-y-4 rounded-2xl border border-panemu-line bg-white p-5 shadow-sm">
                    <h2 class="font-display text-lg text-panemu-ink">Tindakan Admin</h2>
                    <form method="POST" action="{{ route('admin.products.approve', $product) }}">
                        @csrf
                        <button type="submit" class="min-h-11 w-full rounded-xl bg-panemu-green px-4 py-2 text-sm font-semibold text-white transition hover:bg-panemu-green-dark">
                            Setujui Produk
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.products.reject', $product) }}" class="space-y-2">
                        @csrf
                        <label for="reason" class="block text-sm font-semibold text-panemu-ink">Alasan penolakan <span class="text-rose-700">*</span></label>
                        <textarea id="reason" name="reason" rows="4" maxlength="1000" required class="w-full rounded-xl border border-panemu-outline px-3 py-2 text-sm" placeholder="Jelaskan hal yang perlu diperbaiki oleh penjual.">{{ old('reason') }}</textarea>
                        @error('reason') <p class="text-xs text-rose-700">{{ $message }}</p> @enderror
                        <button type="submit" class="min-h-11 w-full rounded-xl border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700 transition hover:bg-rose-50">
                            Tolak Produk
                        </button>
                    </form>
                </section>
            @endif
        </aside>
    </div>

    <section class="space-y-3 rounded-2xl border border-panemu-line bg-white p-5 shadow-sm">
        <h2 class="font-display text-lg text-panemu-ink">Riwayat Moderasi</h2>
        @forelse ($product->moderationHistories as $history)
            <article class="flex flex-col gap-1 border-t border-panemu-line pt-3 text-sm sm:flex-row sm:justify-between">
                <div>
                    <p class="font-semibold text-panemu-ink">
                        {{ $history->decision === 'approved' ? 'Disetujui' : 'Ditolak' }}
                        oleh {{ $history->admin?->name ?? 'Admin' }}
                    </p>
                    @if ($history->reason)
                        <p class="mt-1 text-panemu-muted">Alasan: {{ $history->reason }}</p>
                    @endif
                </div>
                <time class="text-xs text-panemu-muted">{{ $history->decided_at->format('d M Y H:i') }}</time>
            </article>
        @empty
            <p class="border-t border-panemu-line pt-3 text-sm text-panemu-muted">Belum ada keputusan moderasi.</p>
        @endforelse
    </section>
@endsection
