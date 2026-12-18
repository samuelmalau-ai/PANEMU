<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\CheckoutTransaction;
use App\Models\FarmerProfile;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Role;
use App\Models\StockReservation;
use App\Models\User;
use App\Models\UserProfile;
use Database\Seeders\CategorySeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Core API QRIS (POST /v2/charge, payment_type=qris): kode QR resmi Midtrans
 * ditampilkan langsung di halaman pembayaran PANEMU, sementara Snap tetap
 * menjadi metode terpisah dan webhook/rekonsiliasi tetap sama.
 */
class QrisPaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-test-server-key';

    private const SIGNATURE_SECRET = 'test-signature-secret';

    private const MERCHANT_ID = 'TEST-MERCHANT';

    private const CHARGE_URL = 'https://api.sandbox.midtrans.com/v2/charge';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.server_key' => self::SERVER_KEY,
            'services.midtrans.signature_key' => self::SIGNATURE_SECRET,
            'services.midtrans.merchant_id' => self::MERCHANT_ID,
            'services.midtrans.is_production' => false,
            'services.midtrans.enabled_payments' => [],
            'services.midtrans.qris_acquirer' => 'gopay',
        ]);
    }

    // ---------------------------------------------------------------------
    // Pembuatan tagihan QRIS
    // ---------------------------------------------------------------------

    public function test_qris_charge_uses_core_api_sandbox_payload_and_stores_official_qr_url(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');

        Http::fake([
            self::CHARGE_URL => Http::response($this->chargeResponse($checkout), 201),
        ]);

        $this->actingAs($buyer)
            ->post(route('checkouts.pay.qris', $checkout))
            ->assertRedirect(route('checkouts.payment', $checkout))
            ->assertSessionHasNoErrors();

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('midtrans_core_qris', $payment->provider);
        $this->assertSame('pending', $payment->status);
        $this->assertSame('qris', $payment->payment_type);
        $this->assertSame($checkout->checkout_number, $payment->provider_order_id);
        $this->assertSame($checkout->total_amount_idr, $payment->amount_idr);
        $this->assertSame('midtrans-qris-tx-1', $payment->provider_transaction_id);
        $this->assertSame(
            'https://api.sandbox.midtrans.com/v2/qris/midtrans-qris-tx-1/qr-code',
            $payment->qr_code_url,
        );
        $this->assertNull($payment->redirect_url);
        $this->assertNull($payment->snap_token);
        $this->assertSame('pending_payment', $checkout->fresh()->status);

        Http::assertSent(function ($request) use ($checkout): bool {
            $authorization = $request->header('Authorization');
            $authorization = is_array($authorization) ? ($authorization[0] ?? null) : $authorization;
            $data = $request->data();

            return $request->method() === 'POST'
                && $request->url() === self::CHARGE_URL
                && $authorization === 'Basic '.base64_encode(self::SERVER_KEY.':')
                && $data['payment_type'] === 'qris'
                && $data['qris'] === ['acquirer' => 'gopay']
                && $data['transaction_details']['order_id'] === $checkout->checkout_number
                && $data['transaction_details']['gross_amount'] === $checkout->total_amount_idr
                && collect($data['item_details'])->sum(fn (array $item): int => $item['price'] * $item['quantity']) === $checkout->total_amount_idr
                && ! array_key_exists('enabled_payments', $data)
                && ! str_contains(json_encode($data), self::SERVER_KEY);
        });
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'app.sandbox.midtrans.com/snap'));
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'api.midtrans.com'));
        Http::assertSentCount(1);
    }

    public function test_acquirer_is_omitted_when_not_configured(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        config(['services.midtrans.qris_acquirer' => '']);

        Http::fake([
            self::CHARGE_URL => Http::response($this->chargeResponse($checkout), 201),
        ]);

        $this->actingAs($buyer)->post(route('checkouts.pay.qris', $checkout))->assertRedirect();

        Http::assertSent(fn ($request) => ! array_key_exists('qris', $request->data()));
        $this->assertSame('pending', Payment::query()->firstOrFail()->status);
    }

    public function test_payment_page_embeds_official_midtrans_qr_without_snap_redirect(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->payWithQris($buyer, $checkout);

        $response = $this->actingAs($buyer)->get(route('checkouts.payment', $checkout))
            ->assertOk()
            ->assertSee('data-qris-panel', false)
            ->assertSee('https://api.sandbox.midtrans.com/v2/qris/midtrans-qris-tx-1/qr-code', false)
            ->assertSee('alt="Kode QRIS resmi Midtrans untuk pembayaran '.$checkout->checkout_number.'"', false)
            ->assertSee('Rp '.number_format($checkout->total_amount_idr, 0, ',', '.'))
            ->assertDontSee('Tampilkan Kode QRIS')
            ->assertDontSee('Lanjutkan Pembayaran');

        // Jalur QRIS tidak memakai Snap.js maupun redirect Snap.
        $this->assertStringNotContainsString('snap.js', strtolower($response->getContent()));
        $this->assertStringNotContainsString('app.sandbox.midtrans.com/snap', $response->getContent());
        $this->assertStringNotContainsString(self::SERVER_KEY, $response->getContent());
        $this->assertStringNotContainsString(self::SIGNATURE_SECRET, $response->getContent());
        $this->assertSame('pending_payment', $checkout->fresh()->status);
    }

    public function test_qris_creation_is_idempotent_and_reuses_existing_qr(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->payWithQris($buyer, $checkout);

        $this->actingAs($buyer)->post(route('checkouts.pay.qris', $checkout))->assertRedirect();

        Http::assertSentCount(1);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_second_qris_attempt_is_rejected_when_payment_already_exists(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->payWithQris($buyer, $checkout);

        // Percobaan kedua setelah QR tersimpan tetap tidak membuat charge baru.
        $this->actingAs($buyer)->post(route('checkouts.pay.qris', $checkout))->assertSessionHasNoErrors();
        Http::assertSentCount(1);
        $this->assertDatabaseCount('payments', 1);

        // Metode Snap tidak boleh menimpa pembayaran QRIS yang sudah ada.
        $this->actingAs($buyer)->from(route('checkouts.payment', $checkout))
            ->post(route('checkouts.pay', $checkout))
            ->assertSessionHasErrors('payment');
        Http::assertSentCount(1);
    }

    public function test_missing_or_untrusted_qr_action_is_rejected_without_storing_payment(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');

        $response = $this->chargeResponse($checkout);
        $response['actions'] = [
            ['name' => 'generate-qr-code', 'method' => 'GET', 'url' => 'https://evil.example.com/v2/qris/tx/qr-code'],
            ['name' => 'other-action', 'method' => 'GET', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/tx/qr-code'],
        ];

        Http::fake([self::CHARGE_URL => Http::response($response, 201)]);

        $this->actingAs($buyer)->from(route('checkouts.payment', $checkout))
            ->post(route('checkouts.pay.qris', $checkout))
            ->assertRedirect(route('checkouts.payment', $checkout))
            ->assertSessionHasErrors('payment');

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('creating', $payment->status);
        $this->assertNull($payment->qr_code_url);
        $this->assertSame('pending_payment', $checkout->fresh()->status);

        // Halaman pembayaran tidak pernah menampilkan QR yang tidak valid.
        $this->actingAs($buyer)->get(route('checkouts.payment', $checkout))
            ->assertOk()
            ->assertSee('Kode QRIS belum dapat ditampilkan')
            ->assertDontSee('evil.example.com', false)
            ->assertDontSee('Tampilkan Kode QRIS');
    }

    public function test_production_qr_url_is_rejected_in_sandbox_mode(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');

        $response = $this->chargeResponse($checkout);
        $response['actions'][0]['url'] = 'https://api.midtrans.com/v2/qris/midtrans-qris-tx-1/qr-code';

        Http::fake([self::CHARGE_URL => Http::response($response, 201)]);

        $this->actingAs($buyer)->from(route('checkouts.payment', $checkout))
            ->post(route('checkouts.pay.qris', $checkout))
            ->assertSessionHasErrors('payment');

        $this->assertNull(Payment::query()->firstOrFail()->qr_code_url);
    }

    public function test_charge_response_with_mismatched_amount_is_rejected(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');

        $response = $this->chargeResponse($checkout);
        $response['gross_amount'] = '1000.00';

        Http::fake([self::CHARGE_URL => Http::response($response, 201)]);

        $this->actingAs($buyer)->from(route('checkouts.payment', $checkout))
            ->post(route('checkouts.pay.qris', $checkout))
            ->assertSessionHasErrors('payment');

        $this->assertSame('creating', Payment::query()->firstOrFail()->status);
        $this->assertNull(Payment::query()->firstOrFail()->qr_code_url);
    }

    public function test_client_error_from_charge_closes_checkout_and_releases_reservation(): void
    {
        [$buyer, $product, $checkout, $cartItem] = $this->createReadyToPayCheckout('Tomat');

        Http::fake([
            self::CHARGE_URL => Http::response([
                'status_code' => '401',
                'status_message' => 'Unauthorized. Please ensure you have the correct server key.',
            ], 401),
        ]);

        $this->actingAs($buyer)->from(route('checkouts.payment', $checkout))
            ->post(route('checkouts.pay.qris', $checkout))
            ->assertRedirect(route('checkouts.payment', $checkout))
            ->assertSessionHasErrors('payment');

        $this->assertSame('closed_unpaid', $checkout->fresh()->status);
        $this->assertSame('failed', $checkout->fresh()->payment->status);
        $this->assertSame('released', StockReservation::query()->firstOrFail()->status);
        $this->assertSame(10.0, (float) $product->fresh()->stock_quantity);
        $this->assertNull($cartItem->fresh()->active_checkout_transaction_id);
        $this->assertStringNotContainsString(self::SERVER_KEY, json_encode(session('errors')?->all() ?? []));
    }

    public function test_charge_5xx_keeps_payment_creating_and_prevents_duplicate_charge(): void
    {
        [$buyer, $product, $checkout] = $this->createReadyToPayCheckout('Tomat');

        Http::fake([
            self::CHARGE_URL => Http::response(['status_code' => '500', 'status_message' => 'Internal error'], 500),
        ]);

        $this->actingAs($buyer)->from(route('checkouts.payment', $checkout))
            ->post(route('checkouts.pay.qris', $checkout))
            ->assertSessionHasErrors('payment');

        $this->assertSame('creating', Payment::query()->firstOrFail()->status);
        $this->assertSame('pending_payment', $checkout->fresh()->status);
        $this->assertSame(10.0, (float) $product->fresh()->stock_quantity);

        $this->actingAs($buyer)->from(route('checkouts.payment', $checkout))
            ->post(route('checkouts.pay.qris', $checkout))
            ->assertSessionHasErrors('payment');

        Http::assertSentCount(1);
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_qris_charge_is_not_sent_when_server_key_missing_or_checkout_expired(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        config(['services.midtrans.server_key' => null]);

        $this->actingAs($buyer)->from(route('checkouts.payment', $checkout))
            ->post(route('checkouts.pay.qris', $checkout))
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseCount('payments', 0);

        config(['services.midtrans.server_key' => self::SERVER_KEY]);
        $checkout->update(['expires_at' => now()->subMinute()]);
        StockReservation::query()->update(['expires_at' => now()->subMinute()]);

        $this->actingAs($buyer)->from(route('checkouts.payment', $checkout))
            ->post(route('checkouts.pay.qris', $checkout))
            ->assertSessionHasErrors('checkout');

        $this->assertDatabaseCount('payments', 0);
        Http::assertNothingSent();
    }

    // ---------------------------------------------------------------------
    // Webhook, rekonsiliasi, dan stok untuk pembayaran QRIS Core
    // ---------------------------------------------------------------------

    public function test_webhook_marks_core_qris_payment_paid_once_and_consumes_stock(): void
    {
        [$buyer, $product, $checkout, $cartItem] = $this->createReadyToPayCheckout('Tomat');
        $this->payWithQris($buyer, $checkout);
        $payment = Payment::query()->firstOrFail();

        $payload = $this->settlementPayload($payment);
        $payload['signature_key'] = $this->signature($payload, self::SIGNATURE_SECRET);

        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();

        $this->assertSame('paid', $checkout->fresh()->status);
        $this->assertSame('successful', $payment->fresh()->status);
        $this->assertSame('qris', $payment->fresh()->payment_type);
        $this->assertSame('midtrans-tx-paid', $payment->fresh()->provider_transaction_id);
        $this->assertNotNull($payment->fresh()->paid_at);
        $this->assertSame(9.0, (float) $product->fresh()->stock_quantity);
        $this->assertSame('confirmed', StockReservation::query()->firstOrFail()->status);
        $this->assertDatabaseMissing('cart_items', ['id' => $cartItem->id]);
        $this->assertDatabaseCount('payment_transactions', 1);

        // Idempotensi: notifikasi yang sama tidak mengurangi stok dua kali.
        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();
        $this->assertSame(9.0, (float) $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('payment_transactions', 1);
    }

    public function test_webhook_rejects_invalid_signature_for_core_qris_payment(): void
    {
        [$buyer, $product, $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->payWithQris($buyer, $checkout);
        $payment = Payment::query()->firstOrFail();

        $payload = $this->settlementPayload($payment);
        $payload['signature_key'] = $this->signature($payload, self::SERVER_KEY);

        $this->postJson(route('midtrans.notifications'), $payload)->assertForbidden();

        $this->assertSame('pending_payment', $checkout->fresh()->status);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame(10.0, (float) $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('payment_transactions', 0);
    }

    public function test_webhook_expire_event_closes_core_qris_checkout_and_releases_stock(): void
    {
        [$buyer, $product, $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->payWithQris($buyer, $checkout);
        $payment = Payment::query()->firstOrFail();

        $payload = $this->settlementPayload($payment);
        $payload['transaction_status'] = 'expire';
        $payload['status_code'] = '202';
        $payload['fraud_status'] = 'accept';
        $payload['signature_key'] = $this->signature($payload, self::SIGNATURE_SECRET);

        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();

        $this->assertSame('expired', $checkout->fresh()->status);
        $this->assertSame('expired', $payment->fresh()->status);
        $this->assertSame('expired', StockReservation::query()->firstOrFail()->status);
        $this->assertSame(10.0, (float) $product->fresh()->stock_quantity);
    }

    public function test_check_status_reconciles_core_qris_through_status_api(): void
    {
        [$buyer, $product, $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->payWithQris($buyer, $checkout);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/'.$checkout->checkout_number.'/status' => Http::response([
                'order_id' => $checkout->checkout_number,
                'gross_amount' => number_format($checkout->total_amount_idr, 2, '.', ''),
                'transaction_status' => 'settlement',
                'status_code' => '200',
                'currency' => 'IDR',
                'transaction_id' => 'midtrans-qris-tx-1',
                'payment_type' => 'qris',
                'fraud_status' => 'accept',
            ]),
        ]);

        $this->actingAs($buyer)
            ->post(route('checkouts.status.check', $checkout))
            ->assertRedirect(route('checkouts.status', $checkout))
            ->assertSessionHas('payment_status');

        $this->assertSame('paid', $checkout->fresh()->status);
        $this->assertSame('successful', Payment::query()->firstOrFail()->status);
        $this->assertSame(9.0, (float) $product->fresh()->stock_quantity);
    }

    public function test_reconciliation_recovers_qr_url_when_charge_response_was_lost(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');

        // Simulasikan charge yang gagal di tengah jalan (status creating, belum ada QR).
        $checkout->payment()->create([
            'provider' => 'midtrans_core_qris',
            'provider_order_id' => $checkout->checkout_number,
            'status' => 'creating',
            'amount_idr' => $checkout->total_amount_idr,
            'currency' => 'IDR',
            'payment_type' => 'qris',
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/'.$checkout->checkout_number.'/status' => Http::response([
                'order_id' => $checkout->checkout_number,
                'gross_amount' => number_format($checkout->total_amount_idr, 2, '.', ''),
                'transaction_status' => 'pending',
                'status_code' => '201',
                'currency' => 'IDR',
                'transaction_id' => 'midtrans-qris-tx-1',
                'payment_type' => 'qris',
                'actions' => [
                    [
                        'name' => 'generate-qr-code',
                        'method' => 'GET',
                        'url' => 'https://api.sandbox.midtrans.com/v2/qris/midtrans-qris-tx-1/qr-code',
                    ],
                ],
            ]),
        ]);

        $this->actingAs($buyer)->post(route('checkouts.status.check', $checkout))->assertRedirect();

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertSame(
            'https://api.sandbox.midtrans.com/v2/qris/midtrans-qris-tx-1/qr-code',
            $payment->qr_code_url,
        );
        $this->assertSame('pending_payment', $checkout->fresh()->status);
    }

    // ---------------------------------------------------------------------
    // Integrasi Snap tetap terpisah
    // ---------------------------------------------------------------------

    public function test_snap_remains_available_as_separate_method_and_qris_is_untouched(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-abc',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-abc',
            ], 201),
        ]);

        $this->actingAs($buyer)
            ->post(route('checkouts.pay', $checkout))
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-abc');

        $payment = Payment::query()->firstOrFail();
        $this->assertSame('midtrans_snap', $payment->provider);
        $this->assertSame('snap-token-abc', $payment->snap_token);
        $this->assertNull($payment->qr_code_url);

        // QRIS Core tidak boleh membuat charge baru setelah pembayaran Snap ada.
        $this->actingAs($buyer)->from(route('checkouts.payment', $checkout))
            ->post(route('checkouts.pay.qris', $checkout))
            ->assertSessionHasErrors('payment');

        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/v2/charge'));
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_snap_payment_page_still_shows_snap_action_when_payment_is_pending(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-abc',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-abc',
            ], 201),
        ]);

        $this->actingAs($buyer)->post(route('checkouts.pay', $checkout))->assertRedirect();

        $this->actingAs($buyer)->get(route('checkouts.payment', $checkout))
            ->assertOk()
            ->assertSee('Buka Kembali Halaman Pembayaran Midtrans')
            ->assertDontSee('Tampilkan Kode QRIS')
            ->assertDontSee('data-qris-panel', false);
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    private function payWithQris(User $buyer, CheckoutTransaction $checkout): void
    {
        Http::fake([
            self::CHARGE_URL => Http::response($this->chargeResponse($checkout), 201),
        ]);

        $this->actingAs($buyer)
            ->post(route('checkouts.pay.qris', $checkout))
            ->assertRedirect(route('checkouts.payment', $checkout))
            ->assertSessionHasNoErrors();
    }

    private function chargeResponse(CheckoutTransaction $checkout): array
    {
        return [
            'status_code' => '201',
            'status_message' => 'QRIS transaction is created',
            'transaction_id' => 'midtrans-qris-tx-1',
            'order_id' => $checkout->checkout_number,
            'merchant_id' => self::MERCHANT_ID,
            'gross_amount' => number_format($checkout->total_amount_idr, 2, '.', ''),
            'currency' => 'IDR',
            'payment_type' => 'qris',
            'transaction_time' => now()->format('Y-m-d H:i:s'),
            'transaction_status' => 'pending',
            'fraud_status' => 'accept',
            'acquirer' => 'gopay',
            'actions' => [
                [
                    'name' => 'generate-qr-code',
                    'method' => 'GET',
                    'url' => 'https://api.sandbox.midtrans.com/v2/qris/midtrans-qris-tx-1/qr-code',
                ],
            ],
        ];
    }

    private function settlementPayload(Payment $payment): array
    {
        return [
            'order_id' => $payment->provider_order_id,
            'status_code' => '200',
            'gross_amount' => number_format($payment->amount_idr, 2, '.', ''),
            'currency' => 'IDR',
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-tx-paid',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'merchant_id' => self::MERCHANT_ID,
        ];
    }

    private function signature(array $payload, string $secret): string
    {
        return hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$secret,
        );
    }

    private function seedMarketplace(): void
    {
        $this->seed(RoleSeeder::class);
        $this->seed(CategorySeeder::class);
    }

    private function createBuyer(): User
    {
        $buyer = User::factory()->create();
        $buyer->roles()->attach(Role::query()->where('slug', 'buyer')->firstOrFail());
        UserProfile::create(['user_id' => $buyer->id, 'address' => 'Jl. Kebun Raya No. 10, Bandung']);

        return $buyer;
    }

    /**
     * @return array{0: User, 1: Product}
     */
    private function createFarmerProduct(string $name): array
    {
        $seller = User::factory()->create();
        $seller->roles()->attach(Role::query()->where('slug', 'farmer')->firstOrFail());
        $farmer = FarmerProfile::create([
            'user_id' => $seller->id,
            'farm_name' => 'Kebun '.$name,
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'review_status' => 'approved',
            'store_status' => 'active',
        ]);
        $product = Product::create([
            'farmer_profile_id' => $farmer->id,
            'category_id' => Category::query()->where('slug', 'sayuran')->firstOrFail()->id,
            'name' => $name,
            'description' => 'Produk uji pembayaran QRIS.',
            'unit_code' => 'kg',
            'price_idr' => 15000,
            'stock_quantity' => 10,
            'minimum_purchase_quantity' => 1,
            'status' => 'published',
            'moderation_status' => 'approved',
            'published_at' => now()->subMinute(),
            'expires_at' => now()->addDays(7),
        ]);

        return [$seller, $product];
    }

    /**
     * @return array{0: User, 1: Product, 2: CheckoutTransaction, 3: CartItem}
     */
    private function createReadyToPayCheckout(string $productName): array
    {
        $this->seedMarketplace();
        $buyer = $this->createBuyer();
        [$seller, $product] = $this->createFarmerProduct($productName);
        $cart = Cart::create(['user_id' => $buyer->id]);
        $cartItem = $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($buyer)->post(route('checkouts.cart.store'))->assertRedirect();
        $checkout = CheckoutTransaction::query()->latest('id')->firstOrFail();
        $order = $checkout->orders()->firstOrFail();
        $this->actingAs($seller)
            ->post(route('checkouts.shipping.confirm', [$checkout, $order]), [
                'shipping_method' => 'Kurir toko',
                'shipping_fee_idr' => 500,
                'estimated_delivery' => 'Besok',
            ])
            ->assertRedirect();

        return [$buyer, $product, $checkout->fresh(), $cartItem->fresh()];
    }
}
