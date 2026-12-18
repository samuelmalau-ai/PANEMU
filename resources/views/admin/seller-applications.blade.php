@extends('layouts.admin-panel')

@section('title', 'Tinjau Pengajuan Penjual — PANEMU')
@section('page_heading', 'Tinjau pengajuan penjual')
@section('page_subheading', 'Periksa informasi usaha sebelum mengaktifkan akses penjual.')

@section('content')
    @if (session('status'))
        <x-ui.alert type="success" :messages="[session('status')]" />
    @endif
    @if ($errors->any())
        <x-ui.alert type="error" title="Tinjauan belum berhasil." :messages="$errors->all()" />
    @endif

    @foreach (['Petani' => ['farmer' => $farmerApplications], 'Reseller' => ['reseller' => $resellerApplications]] as $sectionTitle => $groups)
        @foreach ($groups as $sellerType => $applications)
            <section class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="font-display text-xl text-panemu-ink">Pengajuan {{ $sectionTitle }}</h2>
                    <span class="rounded-full bg-panemu-green-soft px-3 py-1 text-xs font-semibold text-panemu-green">{{ $applications->count() }}</span>
                </div>
                @forelse ($applications as $profile)
                    @php
                        $storeName = $sellerType === 'farmer' ? $profile->farm_name : $profile->store_name;
                    @endphp
                    <article class="grid min-w-0 gap-4 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm sm:p-5 lg:grid-cols-[10rem_minmax(0,1fr)]">
                        @if ($profile->profile_image_path)
                            <img src="{{ asset('storage/'.$profile->profile_image_path) }}" alt="Foto {{ $storeName }}" class="h-36 w-full rounded-xl object-cover lg:h-full">
                        @else
                            <div class="flex h-36 items-center justify-center rounded-xl bg-panemu-surface text-panemu-green lg:h-full">
                                <x-ui.icon name="storefront" class="h-10 w-10" />
                            </div>
                        @endif
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <div>
                                    <h3 class="font-display text-lg text-panemu-ink">{{ $storeName }}</h3>
                                    <p class="mt-1 text-xs text-panemu-muted">Pemilik: {{ $profile->user->name }} · {{ $profile->user->email }}</p>
                                </div>
                                <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800">Menunggu tinjauan</span>
                            </div>
                            <p class="mt-3 text-sm leading-5 text-panemu-muted">{{ $profile->description }}</p>
                            <dl class="mt-3 grid gap-2 text-xs sm:grid-cols-2">
                                <div><dt class="font-semibold text-panemu-ink">Kontak</dt><dd class="text-panemu-muted">{{ $profile->phone }}{{ $profile->contact_email ? ' · '.$profile->contact_email : '' }}</dd></div>
                                <div><dt class="font-semibold text-panemu-ink">Lokasi</dt><dd class="text-panemu-muted">{{ $profile->address }}, {{ $profile->village }}, {{ $profile->district }}, {{ $profile->city }}, {{ $profile->province }}</dd></div>
                                <div><dt class="font-semibold text-panemu-ink">Operasional</dt><dd class="text-panemu-muted">{{ collect($profile->operating_days ?? [])->map(fn ($day) => ['mon' => 'Sen', 'tue' => 'Sel', 'wed' => 'Rab', 'thu' => 'Kam', 'fri' => 'Jum', 'sat' => 'Sab', 'sun' => 'Min'][$day] ?? $day)->implode(', ') }} · {{ substr($profile->opening_time, 0, 5) }}–{{ substr($profile->closing_time, 0, 5) }}</dd></div>
                                <div><dt class="font-semibold text-panemu-ink">Diajukan</dt><dd class="text-panemu-muted">{{ $profile->created_at->format('d M Y H:i') }}</dd></div>
                            </dl>
                            <div class="mt-4 flex flex-col gap-2 border-t border-panemu-line pt-4 sm:flex-row sm:items-end">
                                <form method="POST" action="{{ route('admin.seller-applications.reject', ['sellerType' => $sellerType, 'profile' => $profile->id]) }}" class="flex min-w-0 flex-1 flex-col gap-2 sm:flex-row">
                                    @csrf
                                    <input name="review_note" type="text" maxlength="1000" placeholder="Catatan penolakan (opsional)" class="min-w-0 flex-1 rounded-xl border border-panemu-outline px-3 py-2 text-sm">
                                    <button type="submit" class="rounded-xl border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Tolak</button>
                                </form>
                                <form method="POST" action="{{ route('admin.seller-applications.approve', ['sellerType' => $sellerType, 'profile' => $profile->id]) }}">
                                    @csrf
                                    <button type="submit" class="w-full rounded-xl bg-panemu-green px-4 py-2 text-sm font-semibold text-white hover:bg-panemu-green-dark sm:w-auto">Setujui penjual</button>
                                </form>
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-panemu-line bg-white p-5 text-sm text-panemu-muted">Tidak ada pengajuan {{ strtolower($sectionTitle) }} yang menunggu.</div>
                @endforelse
            </section>
        @endforeach
    @endforeach
@endsection
