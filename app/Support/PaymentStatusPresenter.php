<?php

namespace App\Support;

use App\Models\CheckoutTransaction;
use App\Models\Order;
use App\Models\Payment;

/**
 * Satu sumber kebenaran untuk label status pembayaran, pesan, dan nada warna,
 * agar halaman pembayaran, status, bukti transaksi, dan riwayat konsisten.
 *
 * Semua status berasal dari database, bukan dari frontend.
 */
class PaymentStatusPresenter
{
    /**
     * Status tampilan pembayaran yang dipakai UI.
     * Diturunkan dari status Payment + CheckoutTransaction.
     */
    public const PENDING = 'pending';
    public const VERIFYING = 'verifying';
    public const SUCCESS = 'success';
    public const FAILED = 'failed';
    public const EXPIRED = 'expired';
    public const CANCELLED = 'cancelled';
    public const RECONCILIATION = 'reconciliation';

    public static function state(CheckoutTransaction $checkout): string
    {
        $payment = $checkout->relationLoaded('payment') ? $checkout->payment : $checkout->payment()->first();

        return match ($checkout->status) {
            'paid' => self::SUCCESS,
            'expired' => self::EXPIRED,
            'reconciliation_required' => self::RECONCILIATION,
            'cancelled' => self::CANCELLED,
            'closed_unpaid' => self::FAILED,
            'pending_payment' => match ($payment?->status) {
                // QR Core API yang belum memiliki URL QR belum dapat dibayar;
                // tetap ditampilkan sebagai menunggu agar pembeli dapat memeriksa status.
                'creating' => $payment?->provider === Payment::PROVIDER_MIDTRANS_CORE_QRIS
                    ? self::PENDING
                    : self::VERIFYING,
                'successful' => self::VERIFYING,
                'failed' => self::FAILED,
                'expired' => self::EXPIRED,
                default => self::PENDING,
            },
            default => self::PENDING,
        };
    }

    public static function label(string $state): string
    {
        return match ($state) {
            self::PENDING => 'Menunggu pembayaran',
            self::VERIFYING => 'Menunggu pembayaran',
            self::SUCCESS => 'Pembayaran berhasil',
            self::FAILED => 'Pembayaran gagal',
            self::EXPIRED => 'Pembayaran kedaluwarsa',
            self::CANCELLED => 'Pembayaran dibatalkan',
            self::RECONCILIATION => 'Pembayaran sedang diperiksa',
            default => 'Menunggu pembayaran',
        };
    }

    public static function message(string $state): string
    {
        return match ($state) {
            self::PENDING => 'Pembayaran Anda belum dikonfirmasi. Silakan selesaikan pembayaran sebelum batas waktu berakhir.',
            self::VERIFYING => 'Kami sedang menunggu pembayaran Anda.',
            self::SUCCESS => 'Pembayaran Anda berhasil diverifikasi. Pesanan sedang diproses oleh penjual.',
            self::FAILED => 'Pembayaran belum berhasil. Anda dapat memeriksa detail transaksi untuk informasi lebih lanjut.',
            self::EXPIRED => 'Batas waktu pembayaran telah berakhir. Silakan buat checkout baru jika masih ingin membeli produk.',
            self::CANCELLED => 'Pembayaran dibatalkan. Anda dapat memeriksa detail transaksi untuk informasi lebih lanjut.',
            self::RECONCILIATION => 'Pembayaran Anda sedang diperiksa. Jangan melakukan pembayaran ulang sebelum status transaksi dikonfirmasi.',
            default => 'Pembayaran Anda belum dikonfirmasi.',
        };
    }

    public static function tone(string $state): string
    {
        return match ($state) {
            self::SUCCESS => 'emerald',
            self::PENDING, self::VERIFYING => 'amber',
            self::RECONCILIATION => 'sky',
            self::FAILED, self::EXPIRED, self::CANCELLED => 'rose',
            default => 'slate',
        };
    }

    public static function icon(string $state): string
    {
        return match ($state) {
            self::SUCCESS => 'check_circle',
            self::PENDING, self::VERIFYING => 'schedule',
            self::RECONCILIATION => 'fact_check',
            self::FAILED => 'error',
            self::EXPIRED => 'event_busy',
            self::CANCELLED => 'close',
            default => 'info',
        };
    }

    public static function isTerminal(string $state): bool
    {
        return in_array($state, [self::SUCCESS, self::FAILED, self::EXPIRED, self::CANCELLED], true);
    }

    public static function isPaid(CheckoutTransaction $checkout): bool
    {
        $payment = $checkout->relationLoaded('payment') ? $checkout->payment : $checkout->payment()->first();

        return $checkout->status === 'paid'
            && $payment !== null
            && $payment->status === 'successful';
    }

    public static function paymentMethodLabel(?Payment $payment): string
    {
        $type = $payment?->payment_type;

        if (! is_string($type) || trim($type) === '') {
            return 'Belum dipilih';
        }

        $labels = [
            'qris' => 'QRIS',
            'other_qris' => 'QRIS',
            'gopay' => 'GoPay',
            'shopeepay' => 'ShopeePay',
            'dana' => 'DANA',
            'ovo' => 'OVO',
            'bank_transfer' => 'Transfer Bank / Virtual Account',
            'echannel' => 'Mandiri Bill',
            'permata_va' => 'Permata Virtual Account',
            'bca_va' => 'BCA Virtual Account',
            'bni_va' => 'BNI Virtual Account',
            'bri_va' => 'BRI Virtual Account',
            'credit_card' => 'Kartu Kredit',
            'cstore' => 'Gerai Retail',
            'akulaku' => 'Akulaku',
            'kredivo' => 'Kredivo',
        ];

        return $labels[strtolower($type)] ?? ucfirst(str_replace('_', ' ', $type));
    }

    public static function orderStatusLabel(?string $status): string
    {
        return match ($status) {
            'awaiting_shipping_confirmation' => 'Menunggu konfirmasi ongkir',
            'awaiting_payment' => 'Menunggu pembayaran',
            'paid' => 'Dibayar · menunggu diproses',
            'processing' => 'Sedang diproses penjual',
            'shipped' => 'Sedang dikirim',
            'delivered' => 'Sudah diterima',
            'cancelled' => 'Dibatalkan',
            'payment_review' => 'Pembayaran sedang diperiksa',
            default => $status ? ucfirst(str_replace('_', ' ', $status)) : '—',
        };
    }

    public static function checkoutStatusLabel(?string $status): string
    {
        return match ($status) {
            'awaiting_shipping_confirmation' => 'Menunggu konfirmasi ongkir',
            'pending_payment' => 'Menunggu pembayaran',
            'paid' => 'Pembayaran berhasil diverifikasi',
            'closed_unpaid' => 'Checkout ditutup tanpa pembayaran',
            'expired' => 'Kedaluwarsa',
            'cancelled' => 'Dibatalkan',
            'reconciliation_required' => 'Perlu rekonsiliasi pembayaran',
            default => $status ? ucfirst(str_replace('_', ' ', $status)) : '—',
        };
    }

    /**
     * Ringkasan status untuk badge riwayat tanpa mencampur status pengiriman.
     *
     * @return array{state: string, label: string, tone: string}
     */
    public static function badge(CheckoutTransaction $checkout): array
    {
        $state = self::state($checkout);

        return [
            'state' => $state,
            'label' => self::label($state),
            'tone' => self::tone($state),
        ];
    }
}
