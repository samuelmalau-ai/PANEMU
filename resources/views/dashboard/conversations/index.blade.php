@extends('layouts.panel')

@section('title', 'Chat — PANEMU')
@section('page_heading', 'Chat')
@section('page_subheading', 'Percakapan dengan pembeli dan penjual terkait produk.')

@section('content')
    @if ($errors->any())
        <x-ui.alert type="error" title="Chat belum berhasil dibuka." :messages="$errors->all()" />
    @endif

    <section class="space-y-3" aria-label="Daftar percakapan">
        @forelse ($conversations as $conversation)
            @php
                $otherParticipant = $conversation->buyer_id === $user->id ? $conversation->seller : $conversation->buyer;
                $lastMessage = $conversation->latestMessage;
            @endphp
            <a href="{{ route('conversations.show', $conversation) }}" class="flex min-w-0 items-center gap-3 rounded-2xl border border-panemu-line bg-white p-4 shadow-sm transition hover:border-panemu-green sm:p-5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-panemu-green-soft text-panemu-green">
                    <x-ui.icon name="eco" class="h-6 w-6" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="flex flex-wrap items-center justify-between gap-2">
                        <span class="truncate font-semibold text-panemu-ink">{{ $conversation->product->name }}</span>
                        <span class="text-[11px] text-panemu-muted">{{ $conversation->last_message_at?->diffForHumans() ?? $conversation->created_at->diffForHumans() }}</span>
                    </span>
                    <span class="mt-1 block truncate text-xs text-panemu-muted">
                        {{ $otherParticipant->name }} · {{ $conversation->product->sellerName() }}
                    </span>
                    <span class="mt-1 block truncate text-sm text-panemu-muted">
                        @if ($lastMessage)
                            {{ $lastMessage->sender_user_id === $user->id ? 'Anda: ' : '' }}{{ $lastMessage->body }}
                        @else
                            Belum ada pesan. Mulai percakapan tentang produk ini.
                        @endif
                    </span>
                </span>
                <x-ui.icon name="chevron_right" class="h-5 w-5 shrink-0 text-panemu-muted" />
            </a>
        @empty
            <div class="rounded-2xl border border-panemu-line bg-white px-5 py-12 text-center shadow-sm">
                <x-ui.icon name="forum" class="h-10 w-10 text-panemu-green" />
                <h2 class="mt-2 font-semibold text-panemu-ink">Belum ada percakapan</h2>
                <p class="mx-auto mt-1 max-w-md text-sm leading-5 text-panemu-muted">Buka produk di marketplace, lalu pilih “Tanya dan tawar penjual” untuk memulai chat.</p>
                <a href="{{ route('home') }}" class="mt-4 inline-flex rounded-xl bg-panemu-green px-4 py-2.5 text-sm font-semibold text-white hover:bg-panemu-green-dark">Jelajahi produk</a>
            </div>
        @endforelse
        {{ $conversations->links() }}
    </section>
@endsection
