<?php

namespace App\Services;

use App\Mail\OtpCodeMail;
use App\Models\OtpVerification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class OtpVerificationService
{
    private const MAX_ATTEMPTS = 5;

    private const COOLDOWN_SECONDS = 60;

    public function canSend(User $user, string $purpose, string $channel, WhatsAppOtpSender $whatsapp): bool
    {
        if ($purpose === 'registration' && $user->account_verified_at !== null) {
            return false;
        }

        if ($purpose === 'login' && $user->account_verified_at === null) {
            return false;
        }

        if ($channel === 'email') {
            return ! $this->emailMailerMayLog()
                && ($purpose === 'registration' || $user->email_verified_at !== null);
        }

        if ($channel === 'whatsapp') {
            return filled($user->phone)
                && ($purpose === 'registration' || $user->phone_verified_at !== null)
                && $whatsapp->isConfigured();
        }

        return false;
    }

    public function send(User $user, string $purpose, string $channel = 'email'): void
    {
        $whatsapp = app(WhatsAppOtpSender::class);

        if (! $this->canSend($user, $purpose, $channel, $whatsapp)) {
            throw ValidationException::withMessages([
                'channel' => 'Metode verifikasi ini belum tersedia untuk akun Anda.',
            ]);
        }

        $destination = $channel === 'email' ? $user->email : $user->phone;
        $this->sendTo($user, $purpose, $channel, $destination, $whatsapp);
    }

    public function sendTo(
        User $user,
        string $purpose,
        string $channel,
        string $destination,
        ?WhatsAppOtpSender $whatsapp = null,
    ): void {
        if (! in_array($channel, ['email', 'whatsapp'], true) || ! filled($destination)) {
            throw ValidationException::withMessages([
                'channel' => 'Metode atau tujuan verifikasi tidak valid.',
            ]);
        }

        if ($channel === 'email' && $this->emailMailerMayLog()) {
            throw ValidationException::withMessages([
                'channel' => 'Email OTP belum tersedia karena mailer saat ini dapat mencatat isi email ke log.',
            ]);
        }

        $whatsapp ??= app(WhatsAppOtpSender::class);
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $verification = DB::transaction(function () use ($user, $purpose, $channel, $destination, $code): OtpVerification {
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($user->getKey());

            if (
                $purpose === 'registration'
                && $lockedUser->account_verified_at !== null
            ) {
                throw ValidationException::withMessages([
                    'channel' => 'Akun ini sudah diverifikasi dan tidak memerlukan OTP pendaftaran.',
                ]);
            }

            if ($purpose === 'login') {
                $contactVerified = $channel === 'email'
                    ? $lockedUser->email_verified_at !== null
                    : $channel === 'whatsapp' && $lockedUser->phone_verified_at !== null;
                $currentDestination = $channel === 'email'
                    ? $lockedUser->email
                    : $lockedUser->phone;

                if (
                    $lockedUser->account_verified_at === null
                    || ! $contactVerified
                    || $destination !== $currentDestination
                ) {
                    throw ValidationException::withMessages([
                        'channel' => 'OTP login hanya tersedia untuk akun dan kontak yang sudah terverifikasi.',
                    ]);
                }
            }

            if (
                $purpose === 'registration'
                && $destination !== ($channel === 'email' ? $lockedUser->email : $lockedUser->phone)
            ) {
                throw ValidationException::withMessages([
                    'channel' => 'Tujuan OTP pendaftaran harus sesuai dengan kontak akun.',
                ]);
            }

            $latest = $lockedUser->otpVerifications()
                ->where('purpose', $purpose)
                ->where('channel', $channel)
                ->latest('id')
                ->first();

            if ($latest?->last_sent_at?->greaterThan(now()->subSeconds(self::COOLDOWN_SECONDS))) {
                throw ValidationException::withMessages([
                    'code' => 'Tunggu sebentar sebelum meminta kode baru.',
                ]);
            }

            return $lockedUser->otpVerifications()->create([
                'purpose' => $purpose,
                'channel' => $channel,
                'destination' => $destination,
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(5),
                'attempts' => 0,
                'last_sent_at' => now(),
            ]);
        });

        try {
            if ($channel === 'email') {
                Mail::to($destination)->send(new OtpCodeMail($code, $purpose));
            } else {
                $whatsapp->send($destination, $code);
            }
        } catch (ValidationException $exception) {
            DB::transaction(fn () => $verification->delete());

            throw $exception;
        } catch (TransportExceptionInterface $exception) {
            DB::transaction(fn () => $verification->delete());
            report($exception);

            throw ValidationException::withMessages([
                'code' => 'Email OTP gagal dikirim. Periksa konfigurasi email lalu coba lagi.',
            ]);
        }
    }

    public function verify(
        User $user,
        string $purpose,
        string $channel,
        string $code,
        ?string $destination = null,
    ): void {
        $result = DB::transaction(function () use ($user, $purpose, $channel, $code, $destination): string {
            $lockedUser = User::query()
                ->lockForUpdate()
                ->findOrFail($user->getKey());

            if ($purpose === 'registration' && $lockedUser->account_verified_at !== null) {
                return 'account_already_verified';
            }

            if ($purpose === 'login' && $lockedUser->account_verified_at === null) {
                return 'account_not_verified';
            }

            if ($purpose === 'login') {
                $contactVerified = $channel === 'email'
                    ? $lockedUser->email_verified_at !== null
                    : $channel === 'whatsapp' && $lockedUser->phone_verified_at !== null;

                if (! $contactVerified) {
                    return 'contact_not_verified';
                }
            }

            $verificationQuery = $lockedUser->otpVerifications()
                ->where('purpose', $purpose)
                ->where('channel', $channel);
            if ($destination !== null) {
                $verificationQuery->where('destination', $destination);
            }
            $verification = $verificationQuery
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $verification) {
                return 'expired';
            }

            if ($verification->verified_at !== null) {
                return 'already_used';
            }

            if (
                in_array($purpose, ['registration', 'login'], true)
                && $verification->destination !== (
                    $channel === 'email' ? $lockedUser->email : $lockedUser->phone
                )
            ) {
                return 'contact_changed';
            }

            if ($verification->expires_at->isPast()) {
                return 'expired';
            }

            if ($verification->attempts >= self::MAX_ATTEMPTS) {
                return 'attempts_exceeded';
            }

            if (! Hash::check($code, $verification->code_hash)) {
                $verification->increment('attempts');

                return 'incorrect';
            }

            $verification->forceFill(['verified_at' => now()])->save();

            if ($purpose === 'registration') {
                $verifiedAt = now();
                $attributes = ['account_verified_at' => $verifiedAt];

                if ($channel === 'email') {
                    $attributes['email_verified_at'] = $verifiedAt;
                } else {
                    $attributes['phone_verified_at'] = $verifiedAt;
                }

                $lockedUser->forceFill($attributes)->save();
            }

            return 'verified';
        });

        if ($result === 'incorrect') {
            throw ValidationException::withMessages([
                'code' => 'Kode OTP tidak benar.',
            ]);
        }

        if ($result === 'attempts_exceeded') {
            throw ValidationException::withMessages([
                'code' => 'Batas percobaan kode OTP sudah tercapai. Minta kode baru.',
            ]);
        }

        if ($result === 'already_used') {
            throw ValidationException::withMessages([
                'code' => 'Kode OTP sudah pernah digunakan. Minta kode baru.',
            ]);
        }

        if ($result === 'expired') {
            throw ValidationException::withMessages([
                'code' => 'Kode OTP tidak ditemukan atau sudah kedaluwarsa. Minta kode baru.',
            ]);
        }

        if ($result === 'account_already_verified') {
            throw ValidationException::withMessages([
                'code' => 'Akun ini sudah diverifikasi. Silakan masuk menggunakan OTP login.',
            ]);
        }

        if ($result === 'account_not_verified') {
            throw ValidationException::withMessages([
                'code' => 'Akun belum menyelesaikan verifikasi pendaftaran.',
            ]);
        }

        if ($result === 'contact_not_verified' || $result === 'contact_changed') {
            throw ValidationException::withMessages([
                'code' => 'Kontak tujuan OTP sudah berubah atau belum terverifikasi. Minta kode baru.',
            ]);
        }
    }

    private function emailMailerMayLog(): bool
    {
        $mailers = (array) config('mail.mailers', []);
        $visited = [];
        $usesLog = function (string $mailerName) use (&$usesLog, &$visited, $mailers): bool {
            if ($mailerName === 'log') {
                return true;
            }

            if (isset($visited[$mailerName])) {
                return false;
            }

            $visited[$mailerName] = true;
            $mailer = $mailers[$mailerName] ?? [];
            if (($mailer['transport'] ?? null) === 'log') {
                return true;
            }

            foreach ($mailer['mailers'] ?? [] as $fallback) {
                if (is_string($fallback) && $usesLog($fallback)) {
                    return true;
                }
            }

            return false;
        };

        return $usesLog((string) config('mail.default'));
    }
}
