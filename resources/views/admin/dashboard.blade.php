@extends('layouts.admin-panel')

@section('title', 'Dashboard Administrasi — PANEMU')
@section('breadcrumb_label', 'Ringkasan')
@section('page_heading', 'Dashboard administrasi')
@section('page_subheading', 'Ringkasan operasional yang dihitung dari data PANEMU.')

@section('content')
    @php
        $pendingApplications = $pendingFarmerApplications + $pendingResellerApplications;
    @endphp

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6" aria-label="Metrik operasional">
        <article class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm" data-admin-metric="total-users">
            <p class="text-sm font-semibold text-panemu-muted">Total pengguna</p>
            <p class="mt-2 font-display text-3xl text-panemu-ink">{{ number_format($totalUsers, 0, ',', '.') }}</p>
            <p class="mt-2 text-xs text-panemu-muted">Semua akun terdaftar</p>
        </article>
        <article class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm" data-admin-metric="buyer-accounts">
            <p class="text-sm font-semibold text-panemu-muted">Akun buyer</p>
            <p class="mt-2 font-display text-3xl text-panemu-ink">{{ number_format($buyerAccounts, 0, ',', '.') }}</p>
            <p class="mt-2 text-xs text-panemu-muted">Akun dengan role Buyer</p>
        </article>
        <article class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm" data-admin-metric="approved-sellers">
            <p class="text-sm font-semibold text-panemu-muted">Seller disetujui</p>
            <p class="mt-2 font-display text-3xl text-panemu-ink">{{ number_format($approvedSellerCount, 0, ',', '.') }}</p>
            <p class="mt-2 text-xs text-panemu-muted">Role dan profil berstatus disetujui</p>
        </article>
        <article class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm" data-admin-metric="active-products">
            <p class="text-sm font-semibold text-panemu-muted">Produk aktif</p>
            <p class="mt-2 font-display text-3xl text-panemu-ink">{{ number_format($activeProductCount, 0, ',', '.') }}</p>
            <p class="mt-2 text-xs text-panemu-muted">Mengikuti kriteria listing marketplace</p>
        </article>
        <article class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm" data-admin-metric="pending-seller-applications">
            <p class="text-sm font-semibold text-panemu-muted">Pengajuan seller menunggu</p>
            <p class="mt-2 font-display text-3xl text-panemu-ink">{{ number_format($pendingApplications, 0, ',', '.') }}</p>
            <p class="mt-2 text-xs text-panemu-muted">Farmer dan reseller</p>
        </article>
        <article class="rounded-2xl border border-panemu-line bg-white p-4 shadow-sm" data-admin-metric="pending-product-reviews">
            <p class="text-sm font-semibold text-panemu-muted">Produk menunggu moderasi</p>
            <p class="mt-2 font-display text-3xl text-panemu-ink">{{ number_format($pendingProductReviews, 0, ',', '.') }}</p>
            <p class="mt-2 text-xs text-panemu-muted">Status produk pending review</p>
        </article>
    </section>

    <section class="grid gap-4 xl:grid-cols-3" aria-label="Ketersediaan data operasional">
        <article class="rounded-2xl border border-panemu-line bg-white p-5 shadow-sm xl:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg text-panemu-ink">Order dan transaksi</h2>
                    <p class="mt-1 text-sm text-panemu-muted">Nilai penjualan, pembayaran, dan grafik periode.</p>
                </div>
                <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">Belum tersedia</span>
            </div>
            <div class="mt-5 rounded-xl border border-dashed border-panemu-line bg-panemu-surface p-5">
                <p class="font-semibold text-panemu-ink">Pemantauan order dan payment belum tersedia</p>
                <p class="mt-1 max-w-2xl text-sm leading-6 text-panemu-muted">
                    Backend checkout mencatat seller order dan status pembayaran Midtrans Sandbox.
                    Modul pemantauan transaksi Admin belum termasuk scope yang disetujui, jadi dashboard tidak menampilkan metrik finansial atau status transaksi.
                </p>
            </div>
        </article>

        <article class="rounded-2xl border border-panemu-line bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg text-panemu-ink">Antrean marketplace</h2>
                    <p class="mt-1 text-sm text-panemu-muted">Jumlah item yang memerlukan tinjauan.</p>
                </div>
                <x-ui.icon name="fact_check" class="h-5 w-5 shrink-0 text-panemu-green" />
            </div>
            <dl class="mt-5 space-y-4">
                <div class="flex items-center justify-between gap-3 border-b border-panemu-line pb-3">
                    <dt class="text-sm text-panemu-muted">Pengajuan seller</dt>
                    <dd class="font-semibold text-panemu-ink">{{ number_format($pendingApplications, 0, ',', '.') }} menunggu</dd>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <dt class="text-sm text-panemu-muted">Produk untuk ditinjau</dt>
                    <dd class="font-semibold text-panemu-ink">{{ number_format($pendingProductReviews, 0, ',', '.') }} menunggu</dd>
                </div>
            </dl>
            <a
                href="{{ route('admin.seller-applications.index') }}"
                class="mt-5 inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-panemu-green px-4 py-2 text-sm font-semibold text-white transition hover:bg-panemu-green-dark"
            >
                Tinjau pengajuan seller
            </a>
            <a href="{{ route('admin.products.index', ['status' => 'pending_review']) }}" class="mt-4 inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-panemu-outline px-4 py-2 text-sm font-semibold text-panemu-green transition hover:bg-panemu-green-soft">
                Tinjau produk
            </a>
        </article>
    </section>

    <section class="grid gap-4 lg:grid-cols-2" aria-label="Aktivitas dan fitur yang belum tersedia">
        <article class="rounded-2xl border border-panemu-line bg-white p-5 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg text-panemu-ink">Aktivitas Admin</h2>
                    <p class="mt-1 text-sm text-panemu-muted">Riwayat keputusan dan tindakan administrator.</p>
                </div>
                <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">Belum tersedia</span>
            </div>
            <p class="mt-4 text-sm leading-6 text-panemu-muted">
                Riwayat aktivitas Admin yang dapat diaudit belum tersedia. Dashboard tidak menampilkan aktivitas contoh.
            </p>
        </article>

        <article class="rounded-2xl border border-panemu-line bg-white p-5 shadow-sm">
            <h2 class="font-display text-lg text-panemu-ink">Modul berikutnya</h2>
            <p class="mt-1 text-sm text-panemu-muted">Modul belum memiliki sumber data atau operasi backend yang siap digunakan.</p>
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach (['Manajemen pengguna', 'Manajemen pesanan', 'Pembayaran dan pencairan', 'Laporan dan analitik', 'Pengaturan platform'] as $module)
                    <span class="rounded-full border border-panemu-line bg-panemu-surface px-3 py-1.5 text-xs font-medium text-panemu-muted">
                        {{ $module }} · Belum tersedia
                    </span>
                @endforeach
            </div>
        </article>
    </section>
@endsection
