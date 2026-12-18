@extends('layouts.panel')

@php
    $sellerName = $sellerType === 'farmer' ? $profile?->farm_name : $profile?->store_name;
    $moderationLabels = [
        'pending_review' => 'Menunggu Peninjauan',
        'approved' => 'Disetujui',
        'rejected' => 'Ditolak',
    ];
@endphp

@section('title', 'Produk Saya — PANEMU')
@section('page_heading', 'Produk Saya')
@section('page_subheading', 'Pantau produk yang telah Anda ajukan, status peninjauan, dan masa tayangnya.')

@section('content')
    @if (session('status'))
        <x-ui.alert type="success" :messages="[session('status')]" />
    @endif

    @if (count($sellerTypes) > 1)
        <form method="GET" action="{{ route('seller.products.index') }}" class="flex flex-col gap-2 rounded-2xl border border-panemu-line bg-white p-4 sm:flex-row sm:items-center">
            <label for="seller_type_filter" class="text-sm font-semibold text-panemu-ink">Kelola sebagai</label>
            <select id="seller_type_filter" name="seller_type" onchange="this.form.submit()" class="w-full rounded-xl border border-panemu-outline bg-white px-3 py-2 text-sm sm:w-auto">
                @foreach ($sellerTypes as $type)
                    <option value="{{ $type }}" @selected($sellerType === $type)>{{ $type === 'farmer' ? 'Petani' : 'Reseller' }}</option>
                @endforeach
            </select>
            <input type="hidden" name="status" value="{{ $activeStatus }}">
        </form>
    @endif

    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-panemu-muted">
            {{ $sellerType === 'farmer' ? 'Usaha tani' : 'Toko reseller' }}:
            <strong class="text-panemu-ink">{{ $sellerName ?: $user->name }}</strong>
        </p>
        <span class="rounded-full bg-panemu-green-soft px-3 py-1 text-xs font-semibold text-panemu-green">
            {{ $products->total() }} produk
        </span>
    </div>

    <nav class="flex gap-2 overflow-x-auto border-b border-panemu-line pb-2" aria-label="Kelompok status produk">
        @foreach ($productTabs as $status => $label)
            <a
                href="{{ route('seller.products.index', ['seller_type' => $sellerType, 'status' => $status]) }}"
                @class([
                    'inline-flex min-h-10 shrink-0 items-center gap-2 rounded-xl px-3.5 py-2 text-sm font-semibold transition',
                    'bg-panemu-green-soft text-panemu-green' => $activeStatus === $status,
                    'text-panemu-muted hover:bg-white hover:text-panemu-green' => $activeStatus !== $status,
                ])
                @if ($activeStatus === $status) aria-current="page" @endif
            >
                <span>{{ $label }}</span>
                <span class="rounded-full bg-white/80 px-2 py-0.5 text-xs">{{ $productCounts[$status] }}</span>
            </a>
        @endforeach
    </nav>

    @if ($products->isEmpty())
        <div class="rounded-2xl border border-panemu-line bg-white px-5 py-10 text-center shadow-sm">
            <x-ui.icon name="inventory_2" class="mx-auto h-8 w-8 text-panemu-green" />
            <p class="mt-2 text-sm font-semibold text-panemu-ink">Belum ada produk pada kelompok ini</p>
            <p class="mt-1 text-xs text-panemu-muted">Produk yang sudah Anda kirim akan tampil di sini sesuai statusnya.</p>
        </div>
    @else
        <div class="space-y-3">
            @foreach ($products as $product)
                @php
                    $isExpired = $product->moderation_status === 'approved'
                        && $product->status === 'published'
                        && $product->expires_at !== null
                        && $product->expires_at->lte(now());
                    $isActive = $product->moderation_status === 'approved'
                        && $product->status === 'published'
                        && $product->expires_at !== null
                        && $product->expires_at->gt(now());
                    $isBlocked = in_array($product->status, ['suspended', 'archived'], true);
                    $primaryImage = $product->images->first();
                    $rejection = $product->moderationHistories->firstWhere('decision', 'rejected');
                    $moderationStatus = $product->moderation_status;
                    $statusBadgeClass = match ($moderationStatus) {
                        'pending_review' => 'bg-amber-50 text-amber-800',
                        'approved' => 'bg-panemu-green-soft text-panemu-green-ink',
                        'rejected' => 'bg-rose-50 text-rose-800',
                        default => 'bg-panemu-surface text-panemu-ink',
                    };
                @endphp

                <article class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start">
                        @if ($primaryImage)
                            <img
                                src="{{ \Illuminate\Support\Facades\Storage::url($primaryImage->path) }}"
                                alt="{{ $primaryImage->alt_text ?: $product->name }}"
                                class="h-20 w-20 shrink-0 rounded-xl border border-panemu-line object-cover"
                            >
                        @else
                            <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl border border-panemu-line bg-panemu-surface text-panemu-green" aria-hidden="true">
                                <x-ui.icon name="eco" class="h-7 w-7" />
                            </div>
                        @endif

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-xs font-semibold text-panemu-green">{{ $product->category->name }}</p>
                                <span class="rounded-full px-2.5 py-0.5 text-[10px] font-semibold {{ $statusBadgeClass }}">
                                    {{ $moderationLabels[$moderationStatus] ?? ucfirst($moderationStatus ?: $product->status) }}
                                </span>
                                <span @class([
                                    'rounded-full px-2.5 py-0.5 text-[10px] font-semibold',
                                    'bg-panemu-green-soft text-panemu-green-ink' => $isActive,
                                    'bg-panemu-accent-soft text-panemu-accent' => $isExpired,
                                    'bg-panemu-surface text-panemu-muted' => ! $isActive && ! $isExpired,
                                ])>
                                    {{ $isActive ? 'Masa tayang aktif' : ($isExpired ? 'Masa tayang kedaluwarsa' : 'Belum / tidak tayang') }}
                                </span>
                            </div>

                            <h2 class="mt-1 break-words font-semibold text-panemu-ink">{{ $product->name }}</h2>
                            <p class="mt-1.5 text-sm font-bold text-panemu-green tabular-nums">
                                Rp {{ number_format($product->price_idr, 0, ',', '.') }}/{{ $product->unit_code }}
                            </p>
                            <p class="mt-1 text-xs text-panemu-muted tabular-nums">
                                Stok {{ $product->stock_quantity }} {{ $product->unit_code }}
                                · MOQ {{ $product->minimum_purchase_quantity }} {{ $product->unit_code }}
                            </p>
                            <p class="mt-1 text-xs text-panemu-muted">
                                Diajukan {{ $product->created_at->format('d M Y') }}
                                @if ($product->published_at)
                                    · Dipublikasikan {{ $product->published_at->format('d M Y') }}
                                @endif
                                @if ($product->expires_at && $product->moderation_status === 'approved')
                                    · {{ $isExpired ? 'Berakhir' : 'Tayang sampai' }} {{ $product->expires_at->format('d M Y') }}
                                @endif
                            </p>

                            @if ($moderationStatus === 'rejected' && $rejection?->reason)
                                <p class="mt-3 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-800">
                                    <strong>Alasan penolakan:</strong> {{ $rejection->reason }}
                                </p>
                            @endif
                        </div>

                        <div class="flex shrink-0 flex-wrap gap-2 border-t border-panemu-line pt-3 sm:border-t-0 sm:pt-0">
                            @if ($isActive)
                                <a
                                    href="{{ route('marketplace.products.show', $product) }}"
                                    class="inline-flex min-h-10 items-center justify-center rounded-xl border border-panemu-outline bg-white px-3.5 py-2 text-xs font-semibold text-panemu-ink hover:border-panemu-green hover:text-panemu-green"
                                >Lihat detail</a>
                            @else
                                <a
                                    href="{{ route('seller.products.edit', $product) }}"
                                    class="inline-flex min-h-10 items-center justify-center rounded-xl border border-panemu-outline bg-white px-3.5 py-2 text-xs font-semibold text-panemu-ink hover:border-panemu-green hover:text-panemu-green"
                                >Lihat detail</a>
                            @endif
                            @unless ($isBlocked)
                                <a
                                    href="{{ route('seller.products.edit', $product) }}"
                                    data-edit-product-link="{{ $product->id }}"
                                    class="inline-flex min-h-10 items-center justify-center gap-1.5 rounded-xl bg-panemu-green px-3.5 py-2 text-xs font-semibold text-white hover:bg-panemu-green-dark"
                                >
                                    <x-ui.icon name="edit" class="h-4 w-4" />
                                    {{ $isExpired ? 'Edit & tayangkan ulang' : 'Edit produk' }}
                                </a>
                            @endunless
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        {{ $products->links() }}
    @endif
@endsection
