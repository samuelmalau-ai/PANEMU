<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class WhatsAppOtpSender
{
    public function isConfigured(): bool
    {
        return filled(config('services.whatsapp.access_token'))
            && filled(config('services.whatsapp.phone_number_id'))
            && filled(config('services.whatsapp.api_version'))
            && filled(config('services.whatsapp.otp_template'))
            && filled(config('services.whatsapp.otp_template_language'));
    }

    public function send(string $phone, string $code): void
    {
        if (! $this->isConfigured()) {
            throw ValidationException::withMessages([
                'channel' => 'Pengiriman WhatsApp OTP belum dikonfigurasi.',
            ]);
        }

        try {
            $response = Http::withToken(config('services.whatsapp.access_token'))
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(10)
                ->post(sprintf(
                    'https://graph.facebook.com/%s/%s/messages',
                    config('services.whatsapp.api_version'),
                    config('services.whatsapp.phone_number_id'),
                ), [
                    'messaging_product' => 'whatsapp',
                    'recipient_type' => 'individual',
                    'to' => $this->formatPhoneNumber($phone),
                    'type' => 'template',
                    'template' => [
                        'name' => config('services.whatsapp.otp_template'),
                        'language' => [
                            'code' => config('services.whatsapp.otp_template_language'),
                        ],
                        'components' => [
                            [
                                'type' => 'body',
                                'parameters' => [
                                    ['type' => 'text', 'text' => $code],
                                ],
                            ],
                            [
                                'type' => 'button',
                                'sub_type' => 'url',
                                'index' => '0',
                                'parameters' => [
                                    ['type' => 'text', 'text' => $code],
                                ],
                            ],
                        ],
                    ],
                ]);
        } catch (ConnectionException $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'channel' => 'WhatsApp OTP gagal dikirim. Silakan coba kembali atau pilih email.',
            ]);
        }

        if (! $response->successful()) {
            report(new RuntimeException(
                'Meta WhatsApp Cloud API rejected OTP delivery (HTTP '.$response->status().').'
            ));

            throw ValidationException::withMessages([
                'channel' => 'WhatsApp OTP gagal dikirim. Periksa konfigurasi Meta lalu coba kembali.',
            ]);
        }
    }

    private function formatPhoneNumber(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($phone, '+')) {
            $formatted = $digits;
        } elseif (str_starts_with($digits, '0')) {
            $formatted = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '62')) {
            $formatted = $digits;
        } else {
            throw ValidationException::withMessages([
                'channel' => 'Tambahkan kode negara pada nomor WhatsApp, misalnya +62.',
            ]);
        }

        if (! preg_match('/^[1-9][0-9]{7,14}$/', $formatted)) {
            throw ValidationException::withMessages([
                'channel' => 'Format nomor WhatsApp tidak valid. Gunakan kode negara, misalnya +62.',
            ]);
        }

        return $formatted;
    }
}
