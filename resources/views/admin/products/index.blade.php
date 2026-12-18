@extends('layouts.admin-panel')

@section('title', 'Manajemen Produk — PANEMU')
@section('breadcrumb_label', 'Manajemen Produk')
@section('page_heading', 'Manajemen Produk')
@section('page_subheading', 'Tinjau status produk dan keputusan persetujuan penjual.')

@section('content')
    @if (session('status'))
        <x-ui.alert type="success" :messages="[session('status')]" />
    @endif
    @if ($errors->any())
        <x-ui.alert type="error" title="Tindakan produk belum berhasil." :messages="$errors->all()" />
    @endif

    <nav class="flex flex-wrap gap-2 border-b border-panemu-line pb-3" aria-label="Filter status produk">
        @foreach ($tabs as $status => $label)
            <a
                href="{{ route('admin.products.index', ['status' => $status]) }}"
                @class([
                    'inline-flex min-h-10 items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition',
                    'bg-panemu-green text-white' => $activeStatus === $status,
                    'border border-panemu-line bg-white text-panemu-muted hover:border-panemu-green hover:text-panemu-green' => $activeStatus !== $status,
                ])
                @if ($activeStatus === $status) aria-current="page" @endif
            >
                {{ $label }}
                <span @class([
                    'rounded-full px-2 py-0.5 text-xs',
                    'bg-white/15 text-white' => $activeStatus === $status,
                    'bg-panemu-surface text-panemu-muted' => $activeStatus !== $status,
                ])>{{ number_format($counts[$status], 0, ',', '.') }}</span>
            </a>
        @endforeach
    </nav>

    <section class="space-y-3" aria-label="{{ $tabs[$activeStatus] }}">
        @forelse ($products as $product)
            @php
                $status = in_array($product->status, ['suspended', 'archived'], true)
                    ? $product->status
                    : ($product->moderation_status ?? $product->status);
                $statusLabels = [
                    'draft' => 'Draft',
                    'pending_review' => 'Menunggu Persetujuan',
                    'approved' => 'Disetujui',
                    'rejected' => 'Ditolak',
                    'suspended' => 'Ditangguhkan',
                    'archived' => 'Diarsipkan',
                ];
                $statusClasses = [
                    'draft' => 'bg-slate-100 text-slate-700',
                    'pending_review' => 'bg-amber-50 text-amber-800',
                    'approved' => 'bg-panemu-green-soft text-panemu-green',
                    'rejected' => 'bg-rose-50 text-rose-800',
                    'suspended' => 'bg-rose-50 text-rose-800',
                    'archived' => 'bg-slate-100 text-slate-700',
                ];
                $sellerName = $product->farmerProfile?->farm_name ?? $product->resellerProfile?->store_name ?? 'Penjual';
            @endphp
            <article class="flex flex-col gap-4 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:flex-row sm:items-center">
                @if ($product->images->first())
                    <img
                        src="{{ \Illuminate\Support\Facades\Storage::url($product->images->first()->path) }}"
                        alt="{{ $product->images->first()->alt_text ?: $product->name }}"
                        class="h-20 w-20 shrink-0 rounded-xl border border-panemu-line object-cover"
                    >
                @else
                    <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl bg-panemu-surface text-panemu-muted">
                        <x-ui.icon name="inventory_2" class="h-7 w-7" />
                    </div>
                @endif
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-semibold text-panemu-ink">{{ $product->name }}</h2>
                        <span class="rounded-full px-2.5 py-1 text-[11px] font-semibold {{ $statusClasses[$status] ?? 'bg-slate-100 text-slate-700' }}">
                            {{ $statusLabels[$status] ?? $status }}
                        </span>
                    </div>
                    <p class="mt-1 text-sm text-panemu-muted">{{ $product->category?->name ?? 'Kategori tidak tersedia' }} · {{ $sellerName }}</p>
                    <p class="mt-1 text-xs text-panemu-muted">
                        Rp {{ number_format($product->price_idr, 0, ',', '.') }}/{{ $product->unit_code }}
                        · Dikirim {{ $product->created_at->format('d M Y H:i') }}
                        @if ($product->expires_at)
                            · Berakhir {{ $product->expires_at->format('d M Y') }}
                        @endif
                    </p>
                </div>
                <a
                    href="{{ route('admin.products.show', $product) }}"
                    class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-xl border border-panemu-outline px-4 py-2 text-sm font-semibold text-panemu-green transition hover:bg-panemu-green-soft"
                >Lihat Detail Produk</a>
            </article>
        @empty
            <div class="rounded-2xl border border-panemu-line bg-white p-8 text-center text-sm text-panemu-muted">
                Tidak ada produk pada tab {{ strtolower($tabs[$activeStatus]) }}.
            </div>
        @endforelse
    </section>

    {{ $products->links() }}
@endsection
