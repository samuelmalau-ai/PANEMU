@extends('layouts.auth')

@section('title', 'Verifikasi OTP — PANEMU')
@section('meta_description', 'Verifikasi kontak untuk melanjutkan ke PANEMU.')

@section('header_action')
    <a href="{{ route('login') }}" class="font-semibold text-panemu-green transition hover:underline">
        Kembali ke masuk
    </a>
@endsection

@section('content')
    <section class="w-full max-w-md rounded-2xl border border-panemu-line bg-white p-6 shadow-sm sm:p-9" aria-labelledby="otp-heading">
        <div class="mb-6">
            <div class="mb-3 inline-flex items-center gap-1.5 rounded-full bg-panemu-green-soft px-3 py-1 text-xs font-semibold text-panemu-green-ink">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">{{ $selectedChannel === 'email' ? 'mark_email_read' : 'chat' }}</span>
                <span>Verifikasi {{ $selectedChannel === 'email' ? 'email' : 'WhatsApp' }}</span>
            </div>
            <h1 id="otp-heading" class="font-display text-2xl text-panemu-ink">Masukkan kode OTP</h1>
            <p class="mt-2 text-sm leading-6 text-panemu-muted">
                @if ($selectedChannel === 'email' && $emailAvailable)
                    Kami mengirim kode 6 digit melalui <strong>email ke {{ $maskedEmail }}</strong>.
                    Kode berlaku selama 5 menit.
                @elseif ($selectedChannel === 'email')
                    Pengiriman OTP melalui email belum tersedia. Pilih WhatsApp jika metode tersebut tersedia.
                @else
                    Kami mengirim kode 6 digit melalui <strong>WhatsApp ke {{ $maskedPhone }}</strong>.
                    Kode berlaku selama 5 menit.
                @endif
            </p>
        </div>

        @if (session('status'))
            <x-ui.alert type="success" :messages="[session('status')]" class="mb-4" />
        @endif

        @if ($errors->any())
            <x-ui.alert type="error" title="Verifikasi belum berhasil." :messages="$errors->all()" class="mb-4" />
        @endif

        <div class="mb-5 grid gap-2 sm:grid-cols-2" aria-label="Pilih metode pengiriman OTP">
            <form method="POST" action="{{ route('otp.resend') }}">
                @csrf
                <input type="hidden" name="channel" value="email">
                <button
                    type="submit"
                    @disabled(! $emailAvailable)
                    @class([
                        'flex min-h-20 w-full items-center gap-2.5 rounded-xl border-2 p-3 text-left transition',
                        'border-panemu-green bg-panemu-green-soft/40' => $selectedChannel === 'email',
                        'border-panemu-line bg-white hover:border-panemu-green/50' => $selectedChannel !== 'email' && $emailAvailable,
                        'cursor-not-allowed border-panemu-line bg-panemu-surface opacity-60' => ! $emailAvailable,
                    ])
                >
                    <span class="material-symbols-outlined text-[20px] text-panemu-green" aria-hidden="true">mail</span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-xs font-semibold text-panemu-ink">Email OTP</span>
                        <span class="block truncate text-[11px] text-panemu-muted">{{ $maskedEmail }}</span>
                    </span>
                    @if ($selectedChannel === 'email')
                        <span class="material-symbols-outlined text-[18px] text-panemu-green" aria-label="Metode aktif">check_circle</span>
                    @endif
                </button>
            </form>

            <form method="POST" action="{{ route('otp.resend') }}">
                @csrf
                <input type="hidden" name="channel" value="whatsapp">
                <button
                    type="submit"
                    @disabled(! $whatsappAvailable)
                    @class([
                        'flex min-h-20 w-full items-center gap-2.5 rounded-xl border-2 p-3 text-left transition',
                        'border-panemu-green bg-panemu-green-soft/40' => $selectedChannel === 'whatsapp',
                        'border-panemu-line bg-white hover:border-panemu-green/50' => $selectedChannel !== 'whatsapp' && $whatsappAvailable,
                        'cursor-not-allowed border-panemu-line bg-panemu-surface opacity-60' => ! $whatsappAvailable,
                    ])
                >
                    <span class="material-symbols-outlined text-[20px] text-panemu-green" aria-hidden="true">chat</span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-xs font-semibold text-panemu-ink">WhatsApp OTP</span>
                        <span class="block truncate text-[11px] text-panemu-muted">
                            {{ $maskedPhone ?? 'Tambahkan nomor WhatsApp' }}
                        </span>
                        @unless ($whatsappAvailable)
                            <span class="block text-[10px] leading-4 text-panemu-muted">
                                {{ $maskedPhone ? 'Belum dikonfigurasi atau nomor belum terverifikasi.' : 'Nomor WhatsApp belum ditambahkan.' }}
                            </span>
                        @endunless
                    </span>
                    @if ($selectedChannel === 'whatsapp')
                        <span class="material-symbols-outlined text-[18px] text-panemu-green" aria-label="Metode aktif">check_circle</span>
                    @endif
                </button>
            </form>
        </div>

        <form method="POST" action="{{ route('otp.verify') }}" class="space-y-4">
            @csrf
            <div>
                <label for="code" class="mb-1.5 block text-sm font-semibold text-panemu-ink">Kode verifikasi</label>
                <input
                    id="code"
                    name="code"
                    type="text"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    pattern="[0-9]{6}"
                    maxlength="6"
                    required
                    autofocus
                    class="w-full rounded-xl border border-panemu-outline bg-white px-4 py-3 text-center font-mono text-2xl tracking-[0.5em] text-panemu-ink focus:border-panemu-green focus:outline-none focus:ring-2 focus:ring-panemu-green/20"
                    aria-describedby="otp-help"
                >
                <p id="otp-help" class="mt-1.5 text-xs text-panemu-muted">Jangan bagikan kode ini kepada siapa pun.</p>
            </div>
            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-xl bg-panemu-green px-5 py-3 text-sm font-semibold text-white transition hover:bg-panemu-green-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-panemu-green focus-visible:ring-offset-2">
                Verifikasi dan lanjutkan
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_forward</span>
            </button>
        </form>

        <form method="POST" action="{{ route('otp.resend') }}" class="mt-4 text-center">
            @csrf
            <input type="hidden" name="channel" value="{{ $selectedChannel }}">
            <button type="submit" @disabled($selectedChannel === 'email' ? ! $emailAvailable : ! $whatsappAvailable) class="text-sm font-semibold text-panemu-green hover:underline disabled:cursor-not-allowed disabled:opacity-60">
                Kirim ulang kode via {{ $selectedChannel === 'email' ? 'email' : 'WhatsApp' }}
            </button>
        </form>
    </section>
@endsection
