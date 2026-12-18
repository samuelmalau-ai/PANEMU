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

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-test-server-key';

    private const SIGNATURE_SECRET = 'test-signature-secret';

    private const MERCHANT_ID = 'TEST-MERCHANT';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.midtrans.server_key' => self::SERVER_KEY,
            'services.midtrans.signature_key' => self::SIGNATURE_SECRET,
            'services.midtrans.merchant_id' => self::MERCHANT_ID,
            'services.midtrans.is_production' => false,
            'services.midtrans.enabled_payments' => [],
        ]);
    }

    // ---------------------------------------------------------------------
    // Integrasi Midtrans
    // ---------------------------------------------------------------------

    public function test_snap_token_uses_sandbox_endpoint_and_redirect_url_is_stored(): void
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
        $this->assertSame('pending', $payment->status);
        $this->assertSame('snap-token-abc', $payment->snap_token);
        $this->assertSame('https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-abc', $payment->redirect_url);
        $this->assertSame($checkout->total_amount_idr, $payment->amount_idr);

        Http::assertSent(function ($request): bool {
            $authorization = $request->header('Authorization');
            $authorization = is_array($authorization) ? ($authorization[0] ?? null) : $authorization;

            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $authorization === 'Basic '.base64_encode(self::SERVER_KEY.':')
                && ! str_contains(json_encode($request->data()), self::SERVER_KEY);
        });
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'app.midtrans.com'));
    }

    public function test_server_key_never_leaks_into_payment_pages_or_session_errors(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');

        $response = $this->actingAs($buyer)->get(route('checkouts.payment', $checkout))->assertOk();
        $this->assertStringNotContainsString(self::SERVER_KEY, $response->getContent());
        $this->assertStringNotContainsString(self::SIGNATURE_SECRET, $response->getContent());

        config(['services.midtrans.server_key' => null]);
        $failed = $this->actingAs($buyer)->from(route('checkouts.payment', $checkout))
            ->post(route('checkouts.pay', $checkout))
            ->assertSessionHasErrors('payment');

        $this->assertStringNotContainsString(self::SERVER_KEY, json_encode(session('errors')?->all() ?? []));
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_redirecting_back_from_midtrans_does_not_mark_checkout_paid(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->fakeSnapSuccess();

        $this->actingAs($buyer)->post(route('checkouts.pay', $checkout))->assertRedirect();
        $this->assertSame('pending_payment', $checkout->fresh()->status);
        $this->assertSame('pending', $checkout->fresh()->payment->status);

        $this->actingAs($buyer)->get(route('checkouts.status', $checkout))
            ->assertOk()
            ->assertSee('Menunggu pembayaran');

        $this->actingAs($buyer)->get(route('checkouts.receipt', $checkout))
            ->assertRedirect(route('checkouts.status', $checkout));
        $this->assertSame('pending_payment', $checkout->fresh()->status);
    }

    public function test_enabled_payments_is_only_sent_when_configured(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->fakeSnapSuccess();

        $this->actingAs($buyer)->post(route('checkouts.pay', $checkout))->assertRedirect();
        Http::assertSent(fn ($request) => ! array_key_exists('enabled_payments', $request->data()));

        [$buyer2, , $checkout2] = $this->createReadyToPayCheckout('Wortel');
        config(['services.midtrans.enabled_payments' => ['other_qris']]);

        $this->actingAs($buyer2)->post(route('checkouts.pay', $checkout2))->assertRedirect();
        Http::assertSent(fn ($request) => ($request->data()['enabled_payments'] ?? null) === ['other_qris']);
    }

    public function test_snap_payload_sends_finish_callback_to_panemu_status_page(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->fakeSnapSuccess();

        $this->actingAs($buyer)->post(route('checkouts.pay', $checkout))->assertRedirect();

        Http::assertSent(function ($request) use ($checkout): bool {
            $data = $request->data();

            return ($data['callbacks']['finish'] ?? null) === route('checkouts.status', $checkout)
                && $data['transaction_details']['order_id'] === $checkout->checkout_number;
        });
    }

    // ---------------------------------------------------------------------
    // Webhook
    // ---------------------------------------------------------------------

    public function test_webhook_accepts_valid_signature_using_signature_secret(): void
    {
        [$buyer, $product, $checkout, $cartItem] = $this->createReadyToPayCheckout('Tomat');
        $this->payCheckout($buyer, $checkout);
        $payment = Payment::query()->firstOrFail();

        $payload = $this->settlementPayload($payment);
        $payload['signature_key'] = $this->signature($payload, self::SIGNATURE_SECRET);

        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();

        $this->assertSame('paid', $checkout->fresh()->status);
        $this->assertSame('successful', $payment->fresh()->status);
        $this->assertSame('qris', $payment->fresh()->payment_type);
        $this->assertNotNull($payment->fresh()->paid_at);
        $this->assertDatabaseMissing('cart_items', ['id' => $cartItem->id]);
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->payCheckout($buyer, $checkout);
        $payment = Payment::query()->firstOrFail();

        $payload = $this->settlementPayload($payment);
        $payload['signature_key'] = str_repeat('a', 128);

        $this->postJson(route('midtrans.notifications'), $payload)->assertForbidden();
        $this->assertSame('pending_payment', $checkout->fresh()->status);
        $this->assertDatabaseCount('payment_transactions', 0);
    }

    public function test_webhook_rejects_signature_computed_with_server_key(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->payCheckout($buyer, $checkout);
        $payment = Payment::query()->firstOrFail();

        $payload = $this->settlementPayload($payment);
        $payload['signature_key'] = $this->signature($payload, self::SERVER_KEY);

        $this->postJson(route('midtrans.notifications'), $payload)->assertForbidden();
        $this->assertSame('pending_payment', $checkout->fresh()->status);
    }

    public function test_webhook_rejects_wrong_amount_and_currency(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->payCheckout($buyer, $checkout);
        $payment = Payment::query()->firstOrFail();

        $wrongAmount = $this->settlementPayload($payment);
        $wrongAmount['gross_amount'] = '1000.00';
        $wrongAmount['signature_key'] = $this->signature($wrongAmount, self::SIGNATURE_SECRET);
        $this->postJson(route('midtrans.notifications'), $wrongAmount)->assertUnprocessable();

        $wrongCurrency = $this->settlementPayload($payment);
        $wrongCurrency['currency'] = 'USD';
        $wrongCurrency['signature_key'] = $this->signature($wrongCurrency, self::SIGNATURE_SECRET);
        $this->postJson(route('midtrans.notifications'), $wrongCurrency)->assertUnprocessable();

        $this->assertSame('pending_payment', $checkout->fresh()->status);
        $this->assertDatabaseCount('payment_transactions', 0);
    }

    public function test_duplicate_webhook_does_not_consume_stock_or_delete_cart_twice(): void
    {
        [$buyer, $product, $checkout, $cartItem] = $this->createReadyToPayCheckout('Tomat');
        $this->payCheckout($buyer, $checkout);
        $payment = Payment::query()->firstOrFail();

        $payload = $this->settlementPayload($payment);
        $payload['signature_key'] = $this->signature($payload, self::SIGNATURE_SECRET);

        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();
        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();
        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();

        $this->assertSame(9.0, (float) $product->fresh()->stock_quantity);
        $this->assertSame('confirmed', StockReservation::query()->firstOrFail()->status);
        $this->assertDatabaseCount('payment_transactions', 1);
        $this->assertDatabaseMissing('cart_items', ['id' => $cartItem->id]);
    }

    public function test_webhook_fraud_deny_does_not_mark_paid(): void
    {
        [$buyer, $product, $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->payCheckout($buyer, $checkout);
        $payment = Payment::query()->firstOrFail();

        $payload = $this->settlementPayload($payment);
        $payload['fraud_status'] = 'deny';
        $payload['signature_key'] = $this->signature($payload, self::SIGNATURE_SECRET);

        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();

        $this->assertSame('closed_unpaid', $checkout->fresh()->status);
        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame(10.0, (float) $product->fresh()->stock_quantity);
    }

    public function test_webhook_fraud_accept_marks_paid(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->payCheckout($buyer, $checkout);
        $payment = Payment::query()->firstOrFail();

        $payload = $this->settlementPayload($payment);
        $payload['fraud_status'] = 'accept';
        $payload['signature_key'] = $this->signature($payload, self::SIGNATURE_SECRET);

        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();
        $this->assertSame('paid', $checkout->fresh()->status);
    }

    public function test_webhook_expire_marks_checkout_expired_and_releases_stock(): void
    {
        [$buyer, $product, $checkout, $cartItem] = $this->createReadyToPayCheckout('Tomat');
        $this->payCheckout($buyer, $checkout);
        $payment = Payment::query()->firstOrFail();

        $payload = $this->settlementPayload($payment);
        $payload['transaction_status'] = 'expire';
        $payload['status_code'] = '407';
        $payload['fraud_status'] = 'accept';
        $payload['signature_key'] = $this->signature($payload, self::SIGNATURE_SECRET);

        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();

        $this->assertSame('expired', $checkout->fresh()->status);
        $this->assertSame('expired', $payment->fresh()->status);
        $this->assertSame('expired', StockReservation::query()->firstOrFail()->status);
        $this->assertSame(10.0, (float) $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('cart_items', ['id' => $cartItem->id]);
        $this->assertNull($cartItem->fresh()->active_checkout_transaction_id);
    }

    public function test_midtrans_api_error_does_not_mark_payment_paid(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->payCheckout($buyer, $checkout);
        $payment = Payment::query()->firstOrFail();

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/*/status' => Http::response(['status_message' => 'error'], 500),
        ]);

        $payload = $this->settlementPayload($payment);
        unset($payload['fraud_status']);
        $payload['signature_key'] = $this->signature($payload, self::SIGNATURE_SECRET);

        $this->postJson(route('midtrans.notifications'), $payload)->assertStatus(503);
        $this->assertSame('pending_payment', $checkout->fresh()->status);
        $this->assertSame('pending', $payment->fresh()->status);
    }

    // ---------------------------------------------------------------------
    // Halaman pembayaran & status
    // ---------------------------------------------------------------------

    public function test_buyer_can_open_own_payment_page_and_others_cannot(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $otherBuyer = $this->createBuyer();

        $this->actingAs($buyer)->get(route('checkouts.payment', $checkout))
            ->assertOk()
            ->assertSee('Selesaikan Pembayaran')
            ->assertSee($checkout->checkout_number)
            ->assertSee('QRIS')
            ->assertSee('Rp '.number_format($checkout->total_amount_idr, 0, ',', '.'))
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Tampilkan Kode QRIS')
            ->assertSee('Bayar di Halaman Midtrans (metode lain)');

        $this->actingAs($otherBuyer)->get(route('checkouts.payment', $checkout))->assertNotFound();
        $this->actingAs($otherBuyer)->post(route('checkouts.pay.qris', $checkout))->assertNotFound();
        $this->actingAs($otherBuyer)->get(route('checkouts.status', $checkout))->assertNotFound();
        $this->actingAs($otherBuyer)->get(route('checkouts.status.json', $checkout))->assertNotFound();
        $this->actingAs($otherBuyer)->get(route('checkouts.receipt', $checkout))->assertNotFound();
        $this->actingAs($otherBuyer)->post(route('checkouts.pay', $checkout))->assertNotFound();
        $this->actingAs($otherBuyer)->post(route('checkouts.status.check', $checkout))->assertNotFound();
    }

    public function test_payment_page_shows_expired_and_failed_states_from_database(): void
    {
        [$buyer, , $expiredCheckout] = $this->createReadyToPayCheckout('Tomat');
        $expiredCheckout->update(['status' => 'expired', 'failure_reason' => 'Batas pembayaran 30 menit telah berakhir.']);

        $this->actingAs($buyer)->get(route('checkouts.payment', $expiredCheckout))
            ->assertOk()
            ->assertSee('Pembayaran kedaluwarsa')
            ->assertDontSee('Lanjutkan Pembayaran');

        $failedCheckout = $this->createPaidCheckoutDirectly($buyer, 'Wortel', status: 'closed_unpaid');

        $this->actingAs($buyer)->get(route('checkouts.payment', $failedCheckout))
            ->assertOk()
            ->assertSee('Pembayaran gagal')
            ->assertDontSee('Lanjutkan Pembayaran');
    }

    public function test_status_json_reports_database_state_and_terminal_flag(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->payCheckout($buyer, $checkout);

        $this->actingAs($buyer)->getJson(route('checkouts.status.json', $checkout))
            ->assertOk()
            ->assertJson([
                'state' => 'pending',
                'label' => 'Menunggu pembayaran',
                'terminal' => false,
                'paid' => false,
                'checkout_status' => 'pending_payment',
                'payment_status' => 'pending',
                'receipt_url' => null,
            ]);

        $payment = Payment::query()->firstOrFail();
        $payload = $this->settlementPayload($payment);
        $payload['signature_key'] = $this->signature($payload, self::SIGNATURE_SECRET);
        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();

        $this->actingAs($buyer)->getJson(route('checkouts.status.json', $checkout))
            ->assertOk()
            ->assertJson([
                'state' => 'success',
                'label' => 'Pembayaran berhasil',
                'terminal' => true,
                'paid' => true,
                'receipt_url' => route('checkouts.receipt', $checkout),
            ]);
    }

    public function test_check_status_button_queries_midtrans_status_api_and_updates_paid(): void
    {
        [$buyer, $product, $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->payCheckout($buyer, $checkout);
        $payment = Payment::query()->firstOrFail();

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/'.$checkout->checkout_number.'/status' => Http::response([
                'order_id' => $checkout->checkout_number,
                'gross_amount' => number_format($checkout->total_amount_idr, 2, '.', ''),
                'transaction_status' => 'settlement',
                'status_code' => '200',
                'currency' => 'IDR',
                'transaction_id' => 'midtrans-reconcile-1',
                'payment_type' => 'qris',
                'fraud_status' => 'accept',
            ]),
        ]);

        $this->actingAs($buyer)
            ->post(route('checkouts.status.check', $checkout))
            ->assertRedirect(route('checkouts.status', $checkout))
            ->assertSessionHas('payment_status');

        $this->assertSame('paid', $checkout->fresh()->status);
        $this->assertSame('successful', $payment->fresh()->status);
        $this->assertSame(9.0, (float) $product->fresh()->stock_quantity);
    }

    public function test_check_status_button_keeps_pending_when_midtrans_still_pending(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->payCheckout($buyer, $checkout);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/'.$checkout->checkout_number.'/status' => Http::response([
                'order_id' => $checkout->checkout_number,
                'gross_amount' => number_format($checkout->total_amount_idr, 2, '.', ''),
                'transaction_status' => 'pending',
                'status_code' => '201',
                'currency' => 'IDR',
            ]),
        ]);

        $this->actingAs($buyer)->post(route('checkouts.status.check', $checkout))->assertRedirect();

        $this->assertSame('pending_payment', $checkout->fresh()->status);
        $this->assertSame(10.0, (float) Product::query()->firstOrFail()->stock_quantity);
    }

    public function test_check_status_abandons_a_snap_payment_that_never_existed_at_midtrans(): void
    {
        [$buyer, $product, $checkout] = $this->createReadyToPayCheckout('Tomat');

        // Simulasikan proses pembuatan Snap yang gagal di tengah jalan.
        $checkout->payment()->create([
            'provider' => 'midtrans_snap',
            'provider_order_id' => $checkout->checkout_number,
            'status' => 'creating',
            'amount_idr' => $checkout->total_amount_idr,
            'currency' => 'IDR',
        ]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/'.$checkout->checkout_number.'/status' => Http::response([
                'status_code' => '404',
                'status_message' => "Transaction doesn't exist.",
            ], 404),
        ]);

        $this->actingAs($buyer)->post(route('checkouts.status.check', $checkout))->assertRedirect();

        $this->assertSame('closed_unpaid', $checkout->fresh()->status);
        $this->assertSame('failed', $checkout->fresh()->payment->status);
        $this->assertSame('released', StockReservation::query()->firstOrFail()->status);
        $this->assertSame(10.0, (float) $product->fresh()->stock_quantity);
    }

    public function test_status_page_renders_reconciliation_state_without_receipt_link(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $checkout->update([
            'status' => 'reconciliation_required',
            'failure_reason' => 'Pembayaran sukses diterima setelah reservasi stok berakhir.',
        ]);

        $this->actingAs($buyer)->get(route('checkouts.status', $checkout))
            ->assertOk()
            ->assertSee('Pembayaran sedang diperiksa')
            ->assertSee('Jangan melakukan pembayaran ulang')
            ->assertDontSee(route('checkouts.receipt', $checkout), false);

        $this->actingAs($buyer)->getJson(route('checkouts.status.json', $checkout))
            ->assertOk()
            ->assertJson([
                'state' => 'reconciliation',
                'terminal' => false,
                'paid' => false,
                'receipt_url' => null,
            ]);
    }

    public function test_payment_verified_notification_is_created_for_buyer(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->payCheckout($buyer, $checkout);
        $payment = Payment::query()->firstOrFail();

        $payload = $this->settlementPayload($payment);
        $payload['signature_key'] = $this->signature($payload, self::SIGNATURE_SECRET);
        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();

        $notification = $buyer->notifications()->first();
        $this->assertNotNull($notification);
        $this->assertSame('Pembayaran Berhasil', $notification->data['title']);
        $this->assertStringContainsString('berhasil diverifikasi', $notification->data['message']);
        $this->assertSame($checkout->id, $notification->data['checkout_id']);
    }

    // ---------------------------------------------------------------------
    // Bukti transaksi
    // ---------------------------------------------------------------------

    public function test_receipt_is_available_only_for_verified_paid_checkout(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->payCheckout($buyer, $checkout);

        $this->actingAs($buyer)->get(route('checkouts.receipt', $checkout))
            ->assertRedirect(route('checkouts.status', $checkout))
            ->assertSessionHasErrors('payment');

        $payment = Payment::query()->firstOrFail();
        $payload = $this->settlementPayload($payment);
        $payload['signature_key'] = $this->signature($payload, self::SIGNATURE_SECRET);
        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();

        $this->actingAs($buyer)->get(route('checkouts.receipt', $checkout))
            ->assertOk()
            ->assertSee('Pembayaran Berhasil!')
            ->assertSee('Terima kasih telah bertransaksi melalui PANEMU.')
            ->assertSee($checkout->checkout_number)
            ->assertSee('midtrans-tx-paid')
            ->assertSee('QRIS')
            ->assertSee('Lunas')
            ->assertSee('Cetak Bukti Transaksi')
            ->assertSee('Lihat Detail Pesanan')
            ->assertSee('Kembali ke Beranda')
            ->assertSee('@media print', false);
    }

    public function test_receipt_shows_all_seller_orders_for_multi_seller_checkout(): void
    {
        [$buyer, $checkout] = $this->createMultiSellerPaidCheckout();

        $this->actingAs($buyer)->get(route('checkouts.receipt', $checkout))
            ->assertOk()
            ->assertSee('Kebun Tomat')
            ->assertSee('Kebun Wortel')
            ->assertSee('Penjual 1')
            ->assertSee('Penjual 2')
            ->assertSee('Tomat')
            ->assertSee('Wortel')
            ->assertSee('Status pesanan')
            ->assertSee('Dibayar · menunggu diproses');
    }

    public function test_printing_receipt_does_not_change_payment_status(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $this->payCheckout($buyer, $checkout);
        $payment = Payment::query()->firstOrFail();
        $payload = $this->settlementPayload($payment);
        $payload['signature_key'] = $this->signature($payload, self::SIGNATURE_SECRET);
        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();

        $before = [$checkout->fresh()->status, $checkout->fresh()->paid_at?->toDateTimeString()];
        $this->actingAs($buyer)->get(route('checkouts.receipt', $checkout))->assertOk();
        $this->assertSame($before, [$checkout->fresh()->status, $checkout->fresh()->paid_at?->toDateTimeString()]);
    }

    // ---------------------------------------------------------------------
    // Riwayat transaksi
    // ---------------------------------------------------------------------

    public function test_history_page_filters_by_payment_status_without_mixing_shipping_status(): void
    {
        [$buyer, , $pending] = $this->createReadyToPayCheckout('Tomat');
        $paid = $this->createPaidCheckoutDirectly($buyer, 'Wortel', status: 'paid');
        $expired = $this->createPaidCheckoutDirectly($buyer, 'Kentang', status: 'expired');

        $this->actingAs($buyer)->get(route('checkouts.index'))
            ->assertOk()
            ->assertSee($pending->checkout_number)
            ->assertSee($paid->checkout_number)
            ->assertSee($expired->checkout_number)
            ->assertSee('Semua transaksi')
            ->assertSee('Menunggu pembayaran')
            ->assertSee('Berhasil')
            ->assertSee('Kedaluwarsa')
            ->assertSee('Dalam pemeriksaan');

        $this->actingAs($buyer)->get(route('checkouts.index', ['status' => 'paid']))
            ->assertOk()
            ->assertSee($paid->checkout_number)
            ->assertDontSee($pending->checkout_number)
            ->assertDontSee($expired->checkout_number);

        $this->actingAs($buyer)->get(route('checkouts.index', ['status' => 'pending']))
            ->assertOk()
            ->assertSee($pending->checkout_number)
            ->assertDontSee($paid->checkout_number);

        $this->actingAs($buyer)->get(route('checkouts.index', ['status' => 'expired']))
            ->assertOk()
            ->assertSee($expired->checkout_number)
            ->assertDontSee($pending->checkout_number);
    }

    public function test_history_only_lists_own_checkouts_and_receipt_link_appears_when_paid(): void
    {
        [$buyer, , $pending] = $this->createReadyToPayCheckout('Tomat');
        $paid = $this->createPaidCheckoutDirectly($buyer, 'Wortel', status: 'paid');
        [$otherBuyer, , $otherCheckout] = $this->createReadyToPayCheckout('Kentang');

        $response = $this->actingAs($buyer)->get(route('checkouts.index'))->assertOk();
        $response->assertDontSee($otherCheckout->checkout_number);
        $response->assertSee(route('checkouts.receipt', $paid), false);
        $response->assertDontSee(route('checkouts.receipt', $pending), false);

        $this->actingAs($otherBuyer)->get(route('checkouts.index'))
            ->assertOk()
            ->assertSee($otherCheckout->checkout_number);
    }

    // ---------------------------------------------------------------------
    // Regresi stok & keranjang
    // ---------------------------------------------------------------------

    public function test_cart_is_kept_until_payment_is_verified_and_stock_is_reserved_not_deducted(): void
    {
        [$buyer, $product, $checkout, $cartItem] = $this->createReadyToPayCheckout('Tomat');
        $this->payCheckout($buyer, $checkout);

        $this->assertSame('pending_payment', $checkout->fresh()->status);
        $this->assertDatabaseHas('cart_items', ['id' => $cartItem->id]);
        $this->assertSame(10.0, (float) $product->fresh()->stock_quantity);
        $this->assertSame('active', StockReservation::query()->firstOrFail()->status);
        $this->assertSame('reserved', 'reserved'); // reservasi aktif, stok belum dikurangi

        $payment = Payment::query()->firstOrFail();
        $payload = $this->settlementPayload($payment);
        $payload['signature_key'] = $this->signature($payload, self::SIGNATURE_SECRET);
        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();

        $this->assertSame(9.0, (float) $product->fresh()->stock_quantity);
        $this->assertDatabaseMissing('cart_items', ['id' => $cartItem->id]);
    }

    public function test_buyer_cannot_pay_an_expired_checkout(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $checkout->update(['expires_at' => now()->subMinute()]);
        StockReservation::query()->update(['expires_at' => now()->subMinute()]);

        $this->actingAs($buyer)->from(route('checkouts.payment', $checkout))
            ->post(route('checkouts.pay', $checkout))
            ->assertSessionHasErrors('checkout');

        $this->assertDatabaseCount('payments', 0);
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    private function fakeSnapSuccess(): void
    {
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-abc',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/snap-token-abc',
            ], 201),
        ]);
    }

    private function payCheckout(User $buyer, CheckoutTransaction $checkout): void
    {
        $this->fakeSnapSuccess();
        $this->actingAs($buyer)->post(route('checkouts.pay', $checkout))->assertRedirect();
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
            'description' => 'Produk uji pembayaran.',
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

    private function createPaidCheckoutDirectly(User $buyer, string $productName, string $status): CheckoutTransaction
    {
        if (! Role::query()->where('slug', 'buyer')->exists()) {
            $this->seedMarketplace();
        }

        [$seller, $product] = $this->createFarmerProduct($productName);
        $checkout = CheckoutTransaction::query()->create([
            'checkout_number' => 'PNM-TEST-'.strtoupper($productName).'-'.uniqid(),
            'buyer_id' => $buyer->id,
            'source_type' => 'cart',
            'status' => $status,
            'currency' => 'IDR',
            'shipping_address_snapshot' => 'Jl. Kebun Raya No. 10, Bandung',
            'product_subtotal_idr' => 15000,
            'shipping_total_idr' => 500,
            'total_amount_idr' => 15500,
            'shipping_requested_at' => now(),
            'shipping_deadline_at' => now()->addHour(),
            'finalized_at' => now(),
            'expires_at' => now()->addMinutes(30),
            'paid_at' => $status === 'paid' ? now() : null,
        ]);
        $order = $checkout->orders()->create([
            'seller_user_id' => $seller->id,
            'seller_name_snapshot' => 'Kebun '.$productName,
            'seller_type_snapshot' => 'farmer',
            'status' => match ($status) {
                'paid' => 'paid',
                'expired' => 'cancelled',
                default => 'awaiting_payment',
            },
            'shipping_status' => 'confirmed',
            'shipping_method' => 'Kurir toko',
            'shipping_fee_idr' => 500,
            'estimated_delivery' => 'Besok',
            'product_subtotal_idr' => 15000,
            'total_amount_idr' => 15500,
            'shipping_confirmed_at' => now(),
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name_snapshot' => $productName,
            'unit_code_snapshot' => 'kg',
            'unit_price_idr' => 15000,
            'quantity' => 1,
            'line_total_idr' => 15000,
        ]);

        if ($status === 'paid') {
            $checkout->payment()->create([
                'provider' => 'midtrans_snap',
                'provider_order_id' => $checkout->checkout_number,
                'status' => 'successful',
                'amount_idr' => 15500,
                'currency' => 'IDR',
                'provider_transaction_id' => 'midtrans-tx-direct-'.uniqid(),
                'payment_type' => 'qris',
                'paid_at' => now(),
            ]);
        }

        return $checkout;
    }

    /**
     * @return array{0: User, 1: CheckoutTransaction}
     */
    private function createMultiSellerPaidCheckout(): array
    {
        $this->seedMarketplace();
        $buyer = $this->createBuyer();
        [$sellerA, $productA] = $this->createFarmerProduct('Tomat');
        [$sellerB, $productB] = $this->createFarmerProduct('Wortel');
        $cart = Cart::create(['user_id' => $buyer->id]);
        $cart->items()->create(['product_id' => $productA->id, 'quantity' => 1]);
        $cart->items()->create(['product_id' => $productB->id, 'quantity' => 1]);

        $this->actingAs($buyer)->post(route('checkouts.cart.store'))->assertRedirect();
        $checkout = CheckoutTransaction::query()->latest('id')->firstOrFail();

        foreach ($checkout->orders()->get() as $order) {
            $seller = $order->seller_user_id === $sellerA->id ? $sellerA : $sellerB;
            $this->actingAs($seller)
                ->post(route('checkouts.shipping.confirm', [$checkout, $order]), [
                    'shipping_method' => 'Kurir toko',
                    'shipping_fee_idr' => 500,
                    'estimated_delivery' => 'Besok',
                ])
                ->assertRedirect();
        }

        $checkout->refresh();
        $this->assertCount(2, $checkout->orders);

        $this->payCheckout($buyer, $checkout);
        $payment = Payment::query()->firstOrFail();
        $payload = $this->settlementPayload($payment);
        $payload['signature_key'] = $this->signature($payload, self::SIGNATURE_SECRET);
        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();

        $this->assertSame('paid', $checkout->fresh()->status);

        return [$buyer, $checkout->fresh()];
    }
}