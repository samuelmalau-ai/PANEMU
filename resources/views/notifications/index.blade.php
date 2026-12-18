@extends('layouts.panel')

@section('title', 'Notifikasi — PANEMU')
@section('meta_description', 'Lihat pemberitahuan terbaru yang terkait dengan akun PANEMU Anda.')
@section('page_heading', 'Notifikasi')
@section('page_subheading', 'Pemberitahuan yang terkait dengan aktivitas akun PANEMU Anda.')

@section('content')
    <div class="mx-auto w-full max-w-4xl space-y-6">
        @if (session('status'))
            <p class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">{{ session('status') }}</p>
        @endif

        @if ($notifications->isEmpty())
            <section class="rounded-2xl border border-panemu-line bg-white px-6 py-12 text-center shadow-sm">
                <x-ui.icon name="notifications_none" class="h-10 w-10 text-panemu-green" />
                <h2 class="mt-3 font-display text-xl text-panemu-ink">Belum ada notifikasi</h2>
                <p class="mt-2 text-sm text-panemu-muted">Kami akan menampilkan pembaruan ketika ada kejadian yang benar-benar terkait dengan akun Anda.</p>
            </section>
        @else
            @if ($notifications->contains(fn ($notification) => $notification->unread()))
                <form method="POST" action="{{ route('notifications.read-all') }}" class="flex justify-end">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="rounded-lg border border-panemu-green px-3 py-2 text-sm font-semibold text-panemu-green transition hover:bg-panemu-green-soft focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green">
                        Tandai semua sudah dibaca
                    </button>
                </form>
            @endif
            <ol class="space-y-3">
                @foreach ($notifications as $notification)
                    <li @class([
                        'rounded-2xl border bg-white p-3 shadow-sm sm:p-5',
                        'border-panemu-green/40' => $notification->unread(),
                        'border-panemu-line' => $notification->read(),
                    ])>
                        <div class="flex items-start gap-3">
                            <span @class([
                                'mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full',
                                'bg-panemu-green-soft text-panemu-green' => $notification->unread(),
                                'bg-panemu-surface text-panemu-muted' => $notification->read(),
                            ]) aria-hidden="true">
                                <x-ui.icon name="notifications" class="h-[19px] w-[19px]" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex min-w-0 flex-col gap-1 sm:flex-row sm:items-start sm:justify-between sm:gap-2">
                                    <h2 class="break-words font-semibold text-panemu-ink">{{ $notification->data['title'] ?? 'Pemberitahuan PANEMU' }}</h2>
                                    <time class="shrink-0 text-xs text-panemu-muted" datetime="{{ $notification->created_at->toIso8601String() }}">
                                        {{ $notification->created_at->diffForHumans() }}
                                    </time>
                                </div>
                                <span @class([
                                    'mt-1 inline-block text-xs font-semibold',
                                    'text-panemu-green' => $notification->unread(),
                                    'text-panemu-muted' => $notification->read(),
                                ])>
                                    {{ $notification->unread() ? 'Belum dibaca' : 'Sudah dibaca' }}
                                </span>
                                <p class="mt-1 text-sm leading-6 text-panemu-muted">{{ $notification->data['message'] ?? 'Ada pembaruan terkait akun Anda.' }}</p>
                                @if ($notification->unread())
                                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="mt-3">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs font-semibold text-panemu-green transition hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green">
                                            Tandai sudah dibaca
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>
            {{ $notifications->links() }}
        @endif
    </div>
@endsection
