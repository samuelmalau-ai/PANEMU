<?php

namespace App\Services;

use App\Models\CheckoutTransaction;
use App\Models\Payment;
use App\Models\User;
use App\Services\Concerns\BuildsMidtransPayload;
use App\Support\MidtransQrisResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Core API QRIS: POST /v2/charge dengan payment_type "qris".
 * Kode QR resmi Midtrans diambil dari actions[name=generate-qr-code].url
 * lalu ditampilkan langsung di halaman pembayaran PANEMU.
 *
 * Webhook, verifikasi signature, idempotency, reservasi stok, dan rekonsiliasi
 * tetap ditangani oleh MidtransSnapService yang sama.
 */
class MidtransQrisService
{
    use BuildsMidtransPayload;

    public function createPayment(CheckoutTransaction $checkout, User $buyer): Payment
    {
        $serverKey = trim((string) config('services.midtrans.server_key'));

        $payment = DB::transaction(function () use ($checkout, $buyer, $serverKey): Payment {
            $lockedCheckout = CheckoutTransaction::query()->lockForUpdate()->findOrFail($checkout->id);
            abort_unless($lockedCheckout->buyer_id === $buyer->id, 404);

            if (
                $lockedCheckout->status !== 'pending_payment'
                || $lockedCheckout->expires_at === null
                || ! $lockedCheckout->expires_at->isFuture()
            ) {
                throw ValidationException::withMessages([
                    'checkout' => 'Checkout tidak lagi tersedia untuk pembayaran.',
                ]);
            }

            $existingPayment = $lockedCheckout->payment;
            if ($existingPayment !== null) {
                if (
                    $existingPayment->provider === Payment::PROVIDER_MIDTRANS_CORE_QRIS
                    && $existingPayment->status === 'pending'
                    && filled($existingPayment->qr_code_url)
                ) {
                    return $existingPayment;
                }

                throw ValidationException::withMessages([
                    'payment' => 'Percobaan pembayaran sudah dibuat atau ditutup. Jangan membuat transaksi Midtrans duplikat.',
                ]);
            }

            if ($serverKey === '') {
                throw new RuntimeException('MIDTRANS_SERVER_KEY Sandbox belum dikonfigurasi.');
            }

            return $lockedCheckout->payment()->create([
                'provider' => Payment::PROVIDER_MIDTRANS_CORE_QRIS,
                'provider_order_id' => $lockedCheckout->checkout_number,
                'status' => 'creating',
                'amount_idr' => $lockedCheckout->total_amount_idr,
                'currency' => $lockedCheckout->currency,
                'payment_type' => 'qris',
            ]);
        }, 3);

        if ($payment->status === 'pending' && filled($payment->qr_code_url)) {
            return $payment;
        }

        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY Sandbox belum dikonfigurasi.');
        }

        $payload = $this->chargePayload($checkout->fresh(['buyer', 'orders.items']));
        $baseUrl = MidtransQrisResponse::apiBaseUrl();

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withBasicAuth($serverKey, '')
                ->connectTimeout(5)
                ->timeout(15)
                ->post($baseUrl.'/v2/charge', $payload);
        } catch (ConnectionException $exception) {
            Log::warning('Midtrans Core QRIS request outcome is unknown.', [
                'checkout_id' => $checkout->id,
                'provider_order_id' => $payment->provider_order_id,
            ]);

            throw new RuntimeException(
                'Status pembuatan pembayaran belum dapat dipastikan. Jangan mengulang pembayaran; periksa transaksi Midtrans terlebih dahulu.',
                previous: $exception,
            );
        }

        if (! $response->successful()) {
            Log::error('Midtrans Core QRIS rejected a payment request.', [
                'checkout_id' => $checkout->id,
                'provider_order_id' => $payment->provider_order_id,
                'http_status' => $response->status(),
            ]);

            if ($response->clientError()) {
                DB::transaction(function () use ($checkout, $payment): void {
                    $lockedCheckout = CheckoutTransaction::query()->lockForUpdate()->findOrFail($checkout->id);
                    $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
                    if ($lockedPayment->status === 'creating') {
                        $lockedPayment->update(['status' => 'failed']);
                        app(CheckoutService::class)->closeFromPayment(
                            $lockedCheckout,
                            'closed_unpaid',
                            'Midtrans menolak pembuatan pembayaran QRIS.',
                        );
                    }
                });

                throw new RuntimeException('Midtrans menolak pembuatan pembayaran QRIS. Mulai checkout baru setelah meninjau keranjang.');
            }

            throw new RuntimeException(
                'Status pembuatan pembayaran belum dapat dipastikan. Jangan mengulang pembayaran; periksa transaksi Midtrans terlebih dahulu.',
            );
        }

        $body = $response->json();
        if (! is_array($body)) {
            throw new RuntimeException('Respons Midtrans QRIS tidak valid.');
        }

        $orderId = $body['order_id'] ?? null;
        $transactionId = $body['transaction_id'] ?? null;
        $statusCode = $body['status_code'] ?? null;
        $transactionStatus = $body['transaction_status'] ?? null;
        $grossAmount = $body['gross_amount'] ?? null;
        $currency = $body['currency'] ?? null;
        $paymentType = $body['payment_type'] ?? null;
        $qrUrl = MidtransQrisResponse::qrCodeUrl($body, $baseUrl);

        $valid = is_string($orderId) && $orderId === $payment->provider_order_id
            && is_string($transactionId) && trim($transactionId) !== ''
            && (string) $statusCode === '201'
            && (string) $transactionStatus === 'pending'
            && is_scalar($grossAmount) && $this->amountMatches((string) $grossAmount, (int) $payment->amount_idr)
            && $currency === $payment->currency
            && $payment->currency === 'IDR'
            && (string) $paymentType === 'qris'
            && $qrUrl !== null;

        if (! $valid) {
            Log::warning('Midtrans Core QRIS returned an unverifiable response.', [
                'checkout_id' => $checkout->id,
                'provider_order_id' => $payment->provider_order_id,
                'has_qr_action' => $qrUrl !== null,
            ]);

            throw new RuntimeException('Respons Midtrans QRIS tidak memiliki kode QR yang valid.');
        }

        $payment->update([
            'status' => 'pending',
            'qr_code_url' => $qrUrl,
            'provider_transaction_id' => $transactionId,
            'payment_type' => 'qris',
        ]);

        return $payment;
    }

    private function chargePayload(CheckoutTransaction $checkout): array
    {
        $payload = [
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id' => $checkout->checkout_number,
                'gross_amount' => (int) $checkout->total_amount_idr,
            ],
            'item_details' => $this->midtransItemDetails($checkout),
            'customer_details' => $this->midtransCustomerDetails($checkout),
        ];

        // Acquirer hanya dikirim bila dikonfigurasi. Kosongkan MIDTRANS_QRIS_ACQUIRER
        // agar Midtrans memakai acquirer default yang aktif pada akun merchant.
        $acquirer = trim((string) config('services.midtrans.qris_acquirer', 'gopay'));
        if ($acquirer !== '') {
            $payload['qris'] = ['acquirer' => $acquirer];
        }

        return $payload;
    }
}
