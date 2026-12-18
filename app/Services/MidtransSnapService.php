<?php

namespace App\Services;

use App\Models\CheckoutTransaction;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\StockReservation;
use App\Models\User;
use App\Services\Concerns\BuildsMidtransPayload;
use App\Support\MidtransQrisResponse;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class MidtransSnapService
{
    use BuildsMidtransPayload;

    public function createPayment(CheckoutTransaction $checkout, User $buyer): string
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
                if ($existingPayment->status === 'pending' && filled($existingPayment->redirect_url)) {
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
                'provider' => Payment::PROVIDER_MIDTRANS_SNAP,
                'provider_order_id' => $lockedCheckout->checkout_number,
                'status' => 'creating',
                'amount_idr' => $lockedCheckout->total_amount_idr,
                'currency' => $lockedCheckout->currency,
            ]);
        }, 3);

        if ($payment->status === 'pending' && filled($payment->redirect_url)) {
            return $payment->redirect_url;
        }

        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY Sandbox belum dikonfigurasi.');
        }

        $checkout->loadMissing(['buyer', 'orders.items']);
        $payload = $this->snapPayload($checkout->fresh(['buyer', 'orders.items']));
        $baseUrl = config('services.midtrans.is_production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withBasicAuth($serverKey, '')
                ->connectTimeout(5)
                ->timeout(15)
                ->post($baseUrl.'/snap/v1/transactions', $payload);
        } catch (ConnectionException $exception) {
            Log::warning('Midtrans Snap request outcome is unknown.', [
                'checkout_id' => $checkout->id,
                'provider_order_id' => $payment->provider_order_id,
            ]);

            throw new RuntimeException(
                'Status pembuatan pembayaran belum dapat dipastikan. Jangan mengulang pembayaran; periksa transaksi Midtrans terlebih dahulu.',
                previous: $exception,
            );
        }

        if (! $response->successful()) {
            Log::error('Midtrans Snap rejected a payment request.', [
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
                            'Midtrans menolak pembuatan pembayaran.',
                        );
                    }
                });

                throw new RuntimeException('Midtrans menolak pembuatan pembayaran. Mulai checkout baru setelah meninjau keranjang.');
            }

            throw new RuntimeException(
                'Status pembuatan pembayaran belum dapat dipastikan. Jangan mengulang pembayaran; periksa transaksi Midtrans terlebih dahulu.',
            );
        }

        $token = $response->json('token');
        $redirectUrl = $response->json('redirect_url');
        if (
            ! is_string($token)
            || trim($token) === ''
            || ! is_string($redirectUrl)
            || ! $this->isValidSnapRedirectUrl($redirectUrl, $baseUrl)
        ) {
            throw new RuntimeException('Respons Midtrans Snap tidak memiliki token atau URL pembayaran yang valid.');
        }

        $payment->update([
            'status' => 'pending',
            'snap_token' => $token,
            'redirect_url' => $redirectUrl,
        ]);

        return $redirectUrl;
    }

    public function handleNotification(array $notification): void
    {
        $required = ['order_id', 'status_code', 'gross_amount', 'currency', 'signature_key', 'transaction_status'];
        foreach ($required as $field) {
            if (! isset($notification[$field]) || ! is_scalar($notification[$field])) {
                abort(400, 'Notifikasi Midtrans tidak lengkap.');
            }
        }

        $signatureSecret = trim((string) config('services.midtrans.signature_key'));
        if ($signatureSecret === '') {
            throw new RuntimeException('MIDTRANS_SIGNATURE_KEY belum dikonfigurasi.');
        }

        $expectedSignature = hash(
            'sha512',
            (string) $notification['order_id']
                .(string) $notification['status_code']
                .(string) $notification['gross_amount']
                .$signatureSecret,
        );
        if (! hash_equals($expectedSignature, (string) $notification['signature_key'])) {
            abort(403, 'Tanda tangan notifikasi Midtrans tidak valid.');
        }

        if (array_key_exists('fraud_status', $notification) && ! is_scalar($notification['fraud_status'])) {
            abort(400, 'Status fraud notifikasi Midtrans tidak valid.');
        }

        $this->assertMerchantId($notification);

        $payment = Payment::query()
            ->whereIn('provider', Payment::PROVIDERS)
            ->where('provider_order_id', (string) $notification['order_id'])
            ->first();

        if ($payment === null) {
            abort(404, 'Pembayaran tidak ditemukan.');
        }

        $this->assertNotificationMatchesPayment($notification, $payment);

        $fingerprint = $this->eventFingerprint($notification);
        if (PaymentTransaction::query()->where('event_fingerprint', $fingerprint)->exists()) {
            return;
        }

        $fraudStatus = $this->normalizeFraudStatus($notification['fraud_status'] ?? null);
        $statusApiVerified = false;

        if ($fraudStatus === null) {
            $statusResponse = $this->getTransactionStatus(
                (string) $notification['order_id'],
                trim((string) config('services.midtrans.server_key')),
            );
            if (! $this->statusResponseMatchesNotification($statusResponse, $notification, $payment)) {
                abort(409, 'Status transaksi Midtrans tidak cocok dengan notifikasi.');
            }

            $fraudStatus = $this->normalizeFraudStatus($statusResponse['fraud_status'] ?? null);
            $statusApiVerified = true;
        }

        $this->applyNotification($notification, $fraudStatus, $statusApiVerified);
    }

    /**
     * Menanyakan status transaksi langsung ke API Midtrans (server-to-server),
     * bukan berdasarkan redirect browser. Dipakai tombol "Periksa status
     * pembayaran" ketika notifikasi webhook belum diterima.
     *
     * @return string Status pembayaran terbaru dari database setelah sinkronisasi.
     */
    public function reconcilePayment(CheckoutTransaction $checkout): string
    {
        $payment = $checkout->payment;

        if ($payment === null) {
            return $checkout->status;
        }

        if (
            $payment->status === 'successful'
            || ! in_array($checkout->status, ['pending_payment', 'reconciliation_required'], true)
        ) {
            return $checkout->status;
        }

        $status = $this->getTransactionStatus($payment->provider_order_id, null, allowNotFound: true);

        if ($status === null) {
            $this->abandonUncreatedPayment($checkout, $payment);

            return (string) $checkout->fresh()->status;
        }

        if ((string) ($status['order_id'] ?? '') !== $payment->provider_order_id) {
            abort(409, 'Status transaksi Midtrans tidak cocok dengan pesanan PANEMU.');
        }

        if (! $this->amountMatches((string) $status['gross_amount'], (int) $payment->amount_idr)) {
            abort(422, 'Nominal status Midtrans tidak cocok dengan checkout.');
        }

        $currency = isset($status['currency']) && is_scalar($status['currency'])
            ? (string) $status['currency']
            : $payment->currency;
        if ($currency !== $payment->currency) {
            abort(422, 'Mata uang status Midtrans tidak cocok dengan checkout.');
        }

        $this->assertMerchantId($status);

        // Pemulihan QR Core API bila respons charge sempat hilang: URL QR resmi
        // dapat diambil kembali dari actions pada respons status Midtrans.
        if (
            $payment->provider === Payment::PROVIDER_MIDTRANS_CORE_QRIS
            && blank($payment->qr_code_url)
        ) {
            $qrUrl = MidtransQrisResponse::qrCodeUrl($status);
            if ($qrUrl !== null) {
                $payment->update(['qr_code_url' => $qrUrl]);
            }
        }

        $notification = [
            'order_id' => $payment->provider_order_id,
            'status_code' => (string) $status['status_code'],
            'gross_amount' => (string) $status['gross_amount'],
            'currency' => $currency,
            'transaction_status' => (string) $status['transaction_status'],
            'transaction_id' => $status['transaction_id'] ?? null,
            'payment_type' => $status['payment_type'] ?? null,
            'transaction_time' => $status['transaction_time'] ?? null,
            'fraud_status' => $this->normalizeFraudStatus($status['fraud_status'] ?? null),
        ];

        $this->applyNotification(
            $notification,
            $this->normalizeFraudStatus($status['fraud_status'] ?? null),
            statusApiVerified: true,
        );

        return (string) $checkout->fresh()->status;
    }

    private function abandonUncreatedPayment(CheckoutTransaction $checkout, Payment $payment): void
    {
        DB::transaction(function () use ($checkout, $payment): void {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $lockedCheckout = CheckoutTransaction::query()->lockForUpdate()->findOrFail($checkout->id);

            // Hanya transaksi yang tidak pernah berhasil dibuat yang boleh ditinggalkan.
            if ($lockedPayment->status !== 'creating' || $lockedCheckout->status !== 'pending_payment') {
                return;
            }

            if (PaymentTransaction::query()->where('payment_id', $lockedPayment->id)->exists()) {
                return;
            }

            $lockedPayment->update(['status' => 'failed']);
            app(CheckoutService::class)->closeFromPayment(
                $lockedCheckout,
                'closed_unpaid',
                'Transaksi pembayaran tidak ditemukan pada Midtrans. Mulai checkout baru untuk mencoba kembali.',
            );
        }, 3);
    }

    private function assertMerchantId(array $payload): void
    {
        $expectedMerchantId = trim((string) config('services.midtrans.merchant_id'));
        if (
            $expectedMerchantId !== ''
            && isset($payload['merchant_id'])
            && (string) $payload['merchant_id'] !== $expectedMerchantId
        ) {
            abort(403, 'Merchant ID notifikasi Midtrans tidak cocok.');
        }
    }

    private function assertNotificationMatchesPayment(array $notification, Payment $payment): void
    {
        if (
            ! $this->amountMatches((string) $notification['gross_amount'], (int) $payment->amount_idr)
            || (string) $notification['currency'] !== $payment->currency
            || $payment->currency !== 'IDR'
        ) {
            abort(422, 'Jumlah atau mata uang notifikasi Midtrans tidak cocok dengan checkout.');
        }
    }

    private function normalizeFraudStatus(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $fraudStatus = trim((string) $value);

        return $fraudStatus === '' ? null : $fraudStatus;
    }

    private function applyNotification(array $notification, ?string $fraudStatus, bool $statusApiVerified): void
    {
        $payment = Payment::query()
            ->whereIn('provider', Payment::PROVIDERS)
            ->where('provider_order_id', (string) $notification['order_id'])
            ->firstOrFail();

        $outcome = null;
        $checkoutId = null;

        DB::transaction(function () use ($payment, $notification, $fraudStatus, $statusApiVerified, &$outcome, &$checkoutId): void {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            $checkout = CheckoutTransaction::query()
                ->lockForUpdate()
                ->findOrFail($lockedPayment->checkout_transaction_id);
            $checkoutId = $checkout->id;

            if (
                ! $this->amountMatches((string) $notification['gross_amount'], (int) $lockedPayment->amount_idr)
                || (string) $notification['currency'] !== $lockedPayment->currency
                || $lockedPayment->currency !== 'IDR'
            ) {
                abort(422, 'Jumlah atau mata uang notifikasi Midtrans tidak cocok dengan checkout.');
            }

            $fingerprint = $this->eventFingerprint($notification);
            if (PaymentTransaction::query()->where('event_fingerprint', $fingerprint)->exists()) {
                return;
            }

            $status = (string) $notification['transaction_status'];
            $lockedPayment->transactions()->create([
                'event_fingerprint' => $fingerprint,
                'provider_transaction_id' => isset($notification['transaction_id'])
                    ? (string) $notification['transaction_id']
                    : null,
                'transaction_status' => $status,
                'fraud_status' => $fraudStatus,
                'payment_type' => isset($notification['payment_type'])
                    ? (string) $notification['payment_type']
                    : null,
                'gross_amount_idr' => $lockedPayment->amount_idr,
                'provider_transaction_at' => $this->providerTimestamp($notification['transaction_time'] ?? null),
                'safe_details' => array_intersect_key($notification, array_flip([
                    'status_code',
                    'status_message',
                    'settlement_time',
                    'currency',
                    'fraud_status',
                    'payment_type',
                ])),
            ]);

            $isSuccess = in_array($status, ['settlement', 'capture'], true)
                && ($fraudStatus === 'accept' || ($statusApiVerified && $fraudStatus === null))
                && (string) $notification['status_code'] === '200';

            if ($isSuccess) {
                $outcome = $this->applySuccess($checkout, $lockedPayment, $notification);

                return;
            }

            if (
                in_array($status, ['settlement', 'capture'], true)
                && $fraudStatus === 'deny'
            ) {
                if ($lockedPayment->status === 'successful' || $checkout->status === 'paid') {
                    $checkout->update([
                        'status' => 'reconciliation_required',
                        'failure_reason' => 'Midtrans menandai pembayaran yang sebelumnya sukses sebagai fraud; perlu rekonsiliasi.',
                    ]);
                    $this->setOrderStatus($checkout, 'payment_review', 'Status fraud Midtrans berubah dan perlu rekonsiliasi.');
                    $outcome = 'reconciliation';
                } elseif ($checkout->status === 'pending_payment') {
                    $lockedPayment->update(['status' => 'failed']);
                    app(CheckoutService::class)->closeFromPayment(
                        $checkout,
                        'closed_unpaid',
                        'Pembayaran ditolak oleh pemeriksaan fraud Midtrans.',
                    );
                    $outcome = 'failed';
                }

                return;
            }

            if (
                in_array($status, ['settlement', 'capture'], true)
                && $fraudStatus !== 'deny'
                && $checkout->status === 'pending_payment'
            ) {
                $checkout->update([
                    'status' => 'reconciliation_required',
                    'failure_reason' => 'Notifikasi sukses tidak memenuhi seluruh pemeriksaan status dan fraud Midtrans.',
                ]);
                $this->setOrderStatus($checkout, 'payment_review', 'Notifikasi pembayaran memerlukan rekonsiliasi keamanan.');
                $outcome = 'reconciliation';

                return;
            }

            if ($lockedPayment->status === 'successful') {
                if ($status === 'deny') {
                    $checkout->update([
                        'status' => 'reconciliation_required',
                        'failure_reason' => 'Midtrans mengirim status penolakan setelah status sukses; perlu rekonsiliasi.',
                    ]);
                    $this->setOrderStatus($checkout, 'payment_review', 'Status pembayaran Midtrans berubah dan perlu rekonsiliasi.');
                    $outcome = 'reconciliation';
                }

                return;
            }

            if ($checkout->status !== 'pending_payment') {
                return;
            }

            if (in_array($status, ['deny', 'cancel', 'failure'], true)) {
                $lockedPayment->update(['status' => 'failed']);
                app(CheckoutService::class)->closeFromPayment($checkout, 'closed_unpaid', 'Pembayaran gagal atau dibatalkan oleh Midtrans.');
                $outcome = 'failed';
            } elseif ($status === 'expire') {
                $lockedPayment->update(['status' => 'expired']);
                app(CheckoutService::class)->closeFromPayment($checkout, 'expired', 'Pembayaran Midtrans kedaluwarsa.');
                $outcome = 'expired';
            } elseif ($status === 'pending') {
                $lockedPayment->update([
                    'status' => 'pending',
                    'provider_transaction_id' => $notification['transaction_id'] ?? $lockedPayment->provider_transaction_id,
                    'payment_type' => $notification['payment_type'] ?? $lockedPayment->payment_type,
                ]);
            }
        }, 3);

        if ($outcome !== null && $checkoutId !== null) {
            $this->notifyBuyer($checkoutId, $outcome);
        }
    }

    private function notifyBuyer(int $checkoutId, string $outcome): void
    {
        $checkout = CheckoutTransaction::query()->with('buyer')->find($checkoutId);
        $buyer = $checkout?->buyer;

        if ($buyer === null) {
            return;
        }

        $messages = [
            'paid' => ['Pembayaran Berhasil', 'Pembayaran Anda berhasil diverifikasi. Pesanan sedang diproses oleh penjual.'],
            'failed' => ['Pembayaran Tidak Berhasil', 'Pembayaran belum berhasil. Anda dapat memeriksa detail transaksi untuk informasi lebih lanjut.'],
            'expired' => ['Batas Waktu Pembayaran Berakhir', 'Batas waktu pembayaran telah berakhir. Silakan buat checkout baru jika masih ingin membeli produk.'],
            'reconciliation' => ['Pembayaran Sedang Diperiksa', 'Pembayaran Anda sedang diperiksa. Jangan melakukan pembayaran ulang sebelum status transaksi dikonfirmasi.'],
        ];

        if (! isset($messages[$outcome])) {
            return;
        }

        [$title, $message] = $messages[$outcome];

        try {
            $buyer->notify(new \App\Notifications\PaymentStatusNotification(
                $checkout->id,
                $checkout->checkout_number,
                $outcome,
                $title,
                $message,
            ));
        } catch (\Throwable $exception) {
            // Notifikasi tidak boleh membatalkan konfirmasi pembayaran yang sudah tersimpan.
            Log::warning('Notifikasi status pembayaran gagal dikirim.', [
                'checkout_id' => $checkout->id,
                'outcome' => $outcome,
                'error' => $exception::class,
            ]);
        }
    }

    private function getTransactionStatus(string $orderId, ?string $serverKey = null, bool $allowNotFound = false): ?array
    {
        $serverKey ??= trim((string) config('services.midtrans.server_key'));
        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        $baseUrl = config('services.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';

        try {
            $response = Http::acceptJson()
                ->withBasicAuth($serverKey, '')
                ->connectTimeout(5)
                ->timeout(15)
                ->get($baseUrl.'/v2/'.rawurlencode($orderId).'/status');
        } catch (ConnectionException $exception) {
            Log::warning('Midtrans status verification request could not be completed.', [
                'provider_order_id' => $orderId,
            ]);

            abort(503, 'Status transaksi Midtrans belum dapat diverifikasi. Notifikasi dapat dicoba kembali.');
        }

        $status = $response->json();
        $required = ['order_id', 'gross_amount', 'transaction_status', 'status_code'];
        if (! $response->successful() || ! is_array($status)) {
            if (
                $allowNotFound
                && $response->status() === 404
                && is_array($status)
                && in_array($status['status_code'] ?? null, ['404', '201'], true)
            ) {
                return null;
            }

            Log::warning('Midtrans status API did not return a verifiable transaction.', [
                'provider_order_id' => $orderId,
                'http_status' => $response->status(),
            ]);

            abort(503, 'Status transaksi Midtrans belum dapat diverifikasi. Notifikasi dapat dicoba kembali.');
        }

        foreach ($required as $field) {
            if (! isset($status[$field]) || ! is_scalar($status[$field])) {
                abort(503, 'Respons status Midtrans tidak lengkap. Notifikasi dapat dicoba kembali.');
            }
        }

        if (array_key_exists('fraud_status', $status) && ! is_null($status['fraud_status']) && ! is_scalar($status['fraud_status'])) {
            abort(503, 'Respons status fraud Midtrans tidak valid. Notifikasi dapat dicoba kembali.');
        }

        return $status;
    }

    private function statusResponseMatchesNotification(array $status, array $notification, Payment $payment): bool
    {
        return (string) $status['order_id'] === (string) $notification['order_id']
            && (string) $status['order_id'] === $payment->provider_order_id
            && $this->amountMatches((string) $status['gross_amount'], (int) $payment->amount_idr)
            && $this->amountMatches((string) $notification['gross_amount'], (int) $payment->amount_idr)
            && (string) $status['transaction_status'] === (string) $notification['transaction_status']
            && (string) $status['status_code'] === (string) $notification['status_code']
            && (! isset($status['currency']) || (string) $status['currency'] === $payment->currency);
    }

    private function snapPayload(CheckoutTransaction $checkout): array
    {
        $remainingMinutes = max(1, (int) now()->diffInMinutes($checkout->expires_at));

        $payload = [
            'transaction_details' => [
                'order_id' => $checkout->checkout_number,
                'gross_amount' => (int) $checkout->total_amount_idr,
            ],
            'item_details' => $this->midtransItemDetails($checkout),
            'customer_details' => $this->midtransCustomerDetails($checkout),
            'credit_card' => ['secure' => true],
            'expiry' => [
                'start_time' => now()->format('Y-m-d H:i:s O'),
                'unit' => 'minutes',
                'duration' => $remainingMinutes,
            ],
            'page_expiry' => [
                'unit' => 'minutes',
                'duration' => max(5, $remainingMinutes),
            ],
        ];

        // Kembali ke halaman status PANEMU setelah pembeli menutup halaman Midtrans.
        if (filled(config('app.url'))) {
            $payload['callbacks'] = [
                'finish' => route('checkouts.status', $checkout),
            ];
        }

        // Hanya batasi metode bila operator benar-benar mengonfigurasinya.
        // Payload tidak diubah agar Snap tetap memakai metode aktif akun merchant.
        $enabledPayments = array_values(array_filter(
            (array) config('services.midtrans.enabled_payments', []),
            fn ($method): bool => is_string($method) && $method !== '',
        ));
        if ($enabledPayments !== []) {
            $payload['enabled_payments'] = $enabledPayments;
        }

        return $payload;
    }

    private function isValidSnapRedirectUrl(string $redirectUrl, string $baseUrl): bool
    {
        $base = parse_url($baseUrl);
        $target = parse_url($redirectUrl);
        if (! is_array($base) || ! is_array($target)) {
            return false;
        }

        $sameOrigin = ($target['scheme'] ?? null) === ($base['scheme'] ?? null)
            && ($target['host'] ?? null) === ($base['host'] ?? null)
            && ! isset($target['port'], $target['user'], $target['pass']);

        $path = $target['path'] ?? '';

        return $sameOrigin
            && ! str_contains($path, '..')
            && preg_match('#^/snap/(?:v2/vtweb|v[2-9]\d*/redirection)/[A-Za-z0-9._-]+$#', $path) === 1;
    }

    private function applySuccess(CheckoutTransaction $checkout, Payment $payment, array $notification): ?string
    {
        if ($payment->status === 'successful') {
            return null;
        }

        $reservations = StockReservation::query()
            ->whereHas('orderItem.order', fn ($query) => $query->where('checkout_transaction_id', $checkout->id))
            ->with('orderItem')
            ->orderBy('product_id')
            ->lockForUpdate()
            ->get();

        $reservationsAreValid = $checkout->status === 'pending_payment'
            && $checkout->expires_at?->isFuture()
            && $reservations->isNotEmpty()
            && $reservations->every(fn (StockReservation $reservation): bool => (
                $reservation->status === 'active' && $reservation->expires_at->isFuture()
            ));

        $payment->update([
            'status' => 'successful',
            'provider_transaction_id' => $notification['transaction_id'] ?? $payment->provider_transaction_id,
            'payment_type' => $notification['payment_type'] ?? $payment->payment_type,
            'paid_at' => now(),
        ]);

        if (! $reservationsAreValid) {
            $checkout->update([
                'status' => 'reconciliation_required',
                'paid_at' => now(),
                'failure_reason' => 'Pembayaran sukses diterima setelah reservasi stok berakhir.',
            ]);
            $reservations->where('status', 'active')->each(function (StockReservation $reservation): void {
                $reservation->update([
                    'status' => 'expired',
                    'released_at' => now(),
                ]);
            });
            $this->setOrderStatus($checkout, 'payment_review', 'Pembayaran terverifikasi terlambat; fulfillment ditahan untuk rekonsiliasi.');

            return 'reconciliation';
        }

        $products = Product::query()
            ->whereIn('id', $reservations->pluck('product_id')->unique())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($reservations as $reservation) {
            $product = $products->get($reservation->product_id);
            if ($product === null || (float) $product->stock_quantity < (float) $reservation->quantity) {
                // Stok fisik tidak lagi mencukupi. Pembayaran tetap tercatat sukses,
                // tetapi fulfillment ditahan dan masuk rekonsiliasi, bukan gagal.
                $checkout->update([
                    'status' => 'reconciliation_required',
                    'paid_at' => now(),
                    'failure_reason' => 'Stok berubah sebelum reservasi pembayaran dapat dikonfirmasi; perlu rekonsiliasi.',
                ]);
                $this->setOrderStatus($checkout, 'payment_review', 'Stok tidak lagi mencukupi saat pembayaran terverifikasi; perlu rekonsiliasi.');

                return 'reconciliation';
            }
        }

        foreach ($reservations as $reservation) {
            $product = $products->get($reservation->product_id);
            $product->decrement('stock_quantity', (float) $reservation->quantity);
            $reservation->update([
                'status' => 'confirmed',
                'consumed_at' => now(),
            ]);
        }

        $checkout->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        $this->setOrderStatus($checkout, 'paid', 'Pembayaran berhasil diverifikasi melalui notifikasi Midtrans.');

        $cartItemIds = $reservations->map(fn (StockReservation $reservation) => $reservation->orderItem?->cart_item_id)
            ->filter()
            ->unique()
            ->all();
        if ($cartItemIds !== []) {
            \App\Models\CartItem::query()->whereIn('id', $cartItemIds)->delete();
        }

        return 'paid';
    }

    private function setOrderStatus(CheckoutTransaction $checkout, string $status, string $note): void
    {
        foreach ($checkout->orders()->whereNotIn('status', ['cancelled', 'delivered'])->get() as $order) {
            $fromStatus = $order->status;
            $order->update(['status' => $status]);
            $order->statusHistories()->create([
                'from_status' => $fromStatus,
                'to_status' => $status,
                'note' => $note,
            ]);
        }
    }

    private function eventFingerprint(array $notification): string
    {
        $event = [
            'order_id' => (string) $notification['order_id'],
            'transaction_id' => (string) ($notification['transaction_id'] ?? ''),
            'transaction_status' => (string) $notification['transaction_status'],
            'status_code' => (string) $notification['status_code'],
            'gross_amount' => (string) $notification['gross_amount'],
            'payment_type' => (string) ($notification['payment_type'] ?? ''),
            'fraud_status' => (string) ($notification['fraud_status'] ?? ''),
        ];

        return hash('sha256', json_encode($event, JSON_THROW_ON_ERROR));
    }

    private function providerTimestamp(mixed $timestamp): ?string
    {
        if (! is_string($timestamp) || $timestamp === '') {
            return null;
        }

        try {
            return \Illuminate\Support\Carbon::parse($timestamp)->toDateTimeString();
        } catch (\InvalidArgumentException $exception) {
            return null;
        }
    }
}
