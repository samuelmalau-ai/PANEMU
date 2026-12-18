<?php

namespace App\Support;

/**
 * Membaca URL gambar QR resmi Midtrans dari array "actions" pada respons
 * Core API QRIS (charge maupun status API), dengan validasi origin agar
 * hanya URL Midtrans Sandbox/Production yang benar-benar terkonfigurasi
 * yang boleh ditampilkan di halaman pembayaran.
 */
class MidtransQrisResponse
{
    public static function apiBaseUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }

    public static function qrCodeUrl(array $body, ?string $baseUrl = null): ?string
    {
        $actions = $body['actions'] ?? null;
        if (! is_array($actions)) {
            return null;
        }

        $baseUrl ??= self::apiBaseUrl();

        foreach ($actions as $action) {
            if (
                ! is_array($action)
                || ($action['name'] ?? null) !== 'generate-qr-code'
                || strtoupper((string) ($action['method'] ?? '')) !== 'GET'
                || ! is_string($action['url'] ?? null)
            ) {
                continue;
            }

            if (self::isValidQrUrl($action['url'], $baseUrl)) {
                return $action['url'];
            }
        }

        return null;
    }

    public static function isValidQrUrl(string $qrUrl, string $baseUrl): bool
    {
        $base = parse_url($baseUrl);
        $target = parse_url($qrUrl);
        if (! is_array($base) || ! is_array($target)) {
            return false;
        }

        $sameOrigin = ($target['scheme'] ?? null) === ($base['scheme'] ?? null)
            && ($target['host'] ?? null) === ($base['host'] ?? null)
            && ! isset($target['port'], $target['user'], $target['pass']);

        $path = $target['path'] ?? '';

        return $sameOrigin
            && ! str_contains($path, '..')
            && preg_match('#^/v[2-9]\d*/qris/[A-Za-z0-9._-]+/qr-code$#', $path) === 1;
    }
}
