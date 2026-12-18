<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\CheckoutTransaction;
use App\Models\Conversation;
use App\Models\ConversationOffer;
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

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_multi_seller_cart_checkout_reserves_stock_only_after_every_seller_confirms_shipping(): void
    {
        $this->seedMarketplace();
        $buyer = $this->createBuyer();
        [$firstSeller, $firstProduct] = $this->createFarmerProduct('Tomat');
        [$secondSeller, $secondProduct] = $this->createFarmerProduct('Wortel');
        $cart = Cart::create(['user_id' => $buyer->id]);
        $firstCartItem = $cart->items()->create(['product_id' => $firstProduct->id, 'quantity' => 1]);
        $secondCartItem = $cart->items()->create(['product_id' => $secondProduct->id, 'quantity' => 1]);

        $this->actingAs($buyer)
            ->post(route('checkouts.cart.store'))
            ->assertRedirect();

        $checkout = CheckoutTransaction::query()->firstOrFail();
        $orders = $checkout->orders()->orderBy('id')->get();
        $this->assertCount(2, $orders);
        $this->assertSame('awaiting_shipping_confirmation', $checkout->status);
        $this->assertSame($checkout->id, $firstCartItem->fresh()->active_checkout_transaction_id);
        $this->assertSame($checkout->id, $secondCartItem->fresh()->active_checkout_transaction_id);
        $this->assertDatabaseCount('stock_reservations', 0);

        $firstOrder = $orders->firstWhere('seller_user_id', $firstSeller->id);
        $secondOrder = $orders->firstWhere('seller_user_id', $secondSeller->id);

        $this->actingAs($firstSeller)
            ->post(route('checkouts.shipping.confirm', [$checkout, $firstOrder]), [
                'shipping_method' => 'Kurir toko',
                'shipping_fee_idr' => 1000,
                'estimated_delivery' => '1 hari',
            ])
            ->assertRedirect();
        $this->assertSame('awaiting_shipping_confirmation', $checkout->fresh()->status);
        $this->assertDatabaseCount('stock_reservations', 0);

        $this->actingAs($secondSeller)
            ->post(route('checkouts.shipping.confirm', [$checkout, $secondOrder]), [
                'shipping_method' => 'Pickup',
                'shipping_fee_idr' => 0,
                'estimated_delivery' => 'Hari ini',
            ])
            ->assertRedirect();

        $checkout->refresh();
        $this->assertSame('pending_payment', $checkout->status);
        $this->assertSame(31000, $checkout->total_amount_idr);
        $this->assertSame(2, StockReservation::query()->where('status', 'active')->count());
        $this->assertTrue($checkout->expires_at->equalTo($checkout->finalized_at->copy()->addMinutes(30)));
    }

    public function test_expired_payment_checkout_releases_cart_item_for_update_and_new_checkout(): void
    {
        [$buyer, $product, $checkout] = $this->createReadyToPayCheckout('Tomat');
        $cartItem = CartItem::query()->where('cart_id', $checkout->cart_id)->firstOrFail();
        $reservation = StockReservation::query()
            ->whereHas('orderItem.order', fn ($query) => $query->where('checkout_transaction_id', $checkout->id))
            ->firstOrFail();

        $this->actingAs($buyer)
            ->from(route('cart.index'))
            ->put(route('cart.items.update', $cartItem), ['quantity' => '1'])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors('cart');

        $otherBuyer = $this->createBuyer();
        $otherCart = Cart::create(['user_id' => $otherBuyer->id]);
        $otherCart->items()->create(['product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs($otherBuyer)
            ->post(route('checkouts.cart.store'))
            ->assertRedirect();
        $otherCheckout = CheckoutTransaction::query()->where('buyer_id', $otherBuyer->id)->firstOrFail();
        $otherOrder = $otherCheckout->orders()->firstOrFail();
        $seller = User::query()->findOrFail($otherOrder->seller_user_id);
        $this->actingAs($seller)
            ->post(route('checkouts.shipping.confirm', [$otherCheckout, $otherOrder]), [
                'shipping_method' => 'Kurir toko',
                'shipping_fee_idr' => 500,
                'estimated_delivery' => 'Besok',
            ])
            ->assertRedirect();
        $otherReservation = StockReservation::query()
            ->whereHas('orderItem.order', fn ($query) => $query->where('checkout_transaction_id', $otherCheckout->id))
            ->firstOrFail();
        $otherCheckout->update(['expires_at' => now()->addHour()]);
        $otherReservation->update(['expires_at' => now()->addHour()]);

        $this->travel(31)->minutes();

        $this->assertSame('pending_payment', $checkout->fresh()->status);
        $this->assertSame('active', $reservation->fresh()->status);
        $this->assertSame($checkout->id, $cartItem->fresh()->active_checkout_transaction_id);
        $this->assertSame('active', $otherReservation->fresh()->status);

        $this->actingAs($buyer)
            ->put(route('cart.items.update', $cartItem), ['quantity' => '1'])
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('cart_items', ['id' => $cartItem->id]);
        $this->assertSame('expired', $checkout->fresh()->status);
        $this->assertSame('cancelled', $checkout->orders()->firstOrFail()->status);
        $this->assertSame('expired', $reservation->fresh()->status);
        $this->assertNotNull($reservation->fresh()->released_at);
        $this->assertSame('active', $otherReservation->fresh()->status);
        $this->assertNull($cartItem->fresh()->active_checkout_transaction_id);

        $this->actingAs($buyer)
            ->post(route('checkouts.cart.store'))
            ->assertRedirect();

        $newCheckout = CheckoutTransaction::query()
            ->where('buyer_id', $buyer->id)
            ->whereKeyNot($checkout->id)
            ->firstOrFail();
        $this->assertSame('awaiting_shipping_confirmation', $newCheckout->status);
        $this->assertSame($newCheckout->id, $cartItem->fresh()->active_checkout_transaction_id);

        $newOrder = $newCheckout->orders()->firstOrFail();
        $seller = User::query()->findOrFail($newOrder->seller_user_id);
        $this->actingAs($seller)
            ->post(route('checkouts.shipping.confirm', [$newCheckout, $newOrder]), [
                'shipping_method' => 'Kurir toko',
                'shipping_fee_idr' => 500,
                'estimated_delivery' => 'Besok',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('stock_reservations', [
            'order_item_id' => $newOrder->items()->firstOrFail()->id,
            'status' => 'active',
        ]);
        $this->assertSame(2, StockReservation::query()->where('status', 'active')->count());
        $this->assertSame(1, StockReservation::query()->where('status', 'expired')->count());
    }

    public function test_changed_cart_price_closes_checkout_without_creating_a_reservation(): void
    {
        $this->seedMarketplace();
        $buyer = $this->createBuyer();
        [$seller, $product] = $this->createFarmerProduct('Tomat');
        $cart = Cart::create(['user_id' => $buyer->id]);
        $item = $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($buyer)->post(route('checkouts.cart.store'))->assertRedirect();
        $checkout = CheckoutTransaction::query()->firstOrFail();
        $order = $checkout->orders()->firstOrFail();
        $product->update(['price_idr' => $product->price_idr + 1000]);

        $this->actingAs($seller)
            ->from(route('checkouts.show', $checkout))
            ->post(route('checkouts.shipping.confirm', [$checkout, $order]), [
                'shipping_method' => 'Kurir',
                'shipping_fee_idr' => 500,
                'estimated_delivery' => '2 hari',
            ])
            ->assertSessionHasErrors('price');

        $this->assertSame('closed_unpaid', $checkout->fresh()->status);
        $this->assertNull($item->fresh()->active_checkout_transaction_id);
        $this->assertDatabaseCount('stock_reservations', 0);
    }

    public function test_accepted_agreement_starts_one_shared_checkout_with_offer_snapshot(): void
    {
        $this->seedMarketplace();
        $buyer = $this->createBuyer();
        [$seller, $product] = $this->createFarmerProduct('Tomat');
        $conversation = Conversation::create([
            'product_id' => $product->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);
        $offer = ConversationOffer::create([
            'conversation_id' => $conversation->id,
            'sender_user_id' => $buyer->id,
            'price_idr' => 11000,
            'quantity' => 2,
            'status' => 'pending',
            'expires_at' => now()->addHours(24),
        ]);

        $this->actingAs($seller)
            ->post(route('conversations.offers.respond', [$conversation, $offer]), ['action' => 'accept'])
            ->assertRedirect();

        $offer->refresh();
        $this->assertSame($product->id, $offer->agreed_product_id);
        $this->assertSame($seller->id, $offer->agreed_seller_user_id);
        $this->assertSame('kg', $offer->agreed_unit_code);

        $this->actingAs($buyer)
            ->post(route('conversations.offers.checkout', [$conversation, $offer]))
            ->assertRedirect();
        $checkout = CheckoutTransaction::query()->firstOrFail();
        $this->assertSame('negotiation', $checkout->source_type);
        $this->assertSame($offer->id, $checkout->source_conversation_offer_id);
        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(11000, $checkout->orders()->firstOrFail()->items()->firstOrFail()->unit_price_idr);
        $this->assertDatabaseCount('stock_reservations', 0);

        $this->actingAs($buyer)
            ->post(route('conversations.offers.checkout', [$conversation, $offer]))
            ->assertRedirect(route('checkouts.show', $checkout));

        $this->assertDatabaseCount('checkout_transactions', 1);
        $this->assertDatabaseCount('orders', 1);

        $checkout->update(['status' => 'paid']);
        $this->actingAs($buyer)
            ->from(route('conversations.show', $conversation))
            ->post(route('conversations.offers.checkout', [$conversation, $offer]))
            ->assertSessionHasErrors('offer');

        $this->assertDatabaseCount('checkout_transactions', 1);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_negotiated_checkout_is_blocked_when_the_agreed_product_remains_in_the_cart(): void
    {
        $this->seedMarketplace();
        $buyer = $this->createBuyer();
        [$seller, $product] = $this->createFarmerProduct('Tomat');
        $conversation = Conversation::create([
            'product_id' => $product->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);
        $offer = ConversationOffer::create([
            'conversation_id' => $conversation->id,
            'sender_user_id' => $buyer->id,
            'price_idr' => 11000,
            'quantity' => 2,
            'status' => 'accepted',
            'expires_at' => now()->addHours(24),
            'responded_at' => now(),
            'agreed_product_id' => $product->id,
            'agreed_seller_user_id' => $seller->id,
            'agreed_unit_code' => $product->unit_code,
        ]);
        $cart = Cart::create(['user_id' => $buyer->id]);
        $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($buyer)
            ->from(route('conversations.show', $conversation))
            ->post(route('conversations.offers.checkout', [$conversation, $offer]))
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('checkout_transactions', 0);
    }

    public function test_verified_duplicate_midtrans_notification_uses_signature_secret_and_consumes_stock_once(): void
    {
        $this->seedMarketplace();
        $buyer = $this->createBuyer();
        [$seller, $product] = $this->createFarmerProduct('Tomat');
        $cart = Cart::create(['user_id' => $buyer->id]);
        $cartItem = $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($buyer)->post(route('checkouts.cart.store'))->assertRedirect();
        $checkout = CheckoutTransaction::query()->firstOrFail();
        $order = $checkout->orders()->firstOrFail();
        $this->actingAs($seller)
            ->post(route('checkouts.shipping.confirm', [$checkout, $order]), [
                'shipping_method' => 'Kurir toko',
                'shipping_fee_idr' => 500,
                'estimated_delivery' => 'Besok',
            ])
            ->assertRedirect();

        $serverKey = 'SB-test-key';
        $signatureSecret = 'test-signature-secret';
        config([
            'services.midtrans.server_key' => $serverKey,
            'services.midtrans.signature_key' => $signatureSecret,
            'services.midtrans.merchant_id' => 'TEST-MERCHANT',
        ]);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'sandbox-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/sandbox-token',
            ], 201),
        ]);

        $this->actingAs($buyer)
            ->post(route('checkouts.pay', $checkout))
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v2/vtweb/sandbox-token');

        $payment = Payment::query()->firstOrFail();
        $notification = [
            'order_id' => $payment->provider_order_id,
            'status_code' => '200',
            'gross_amount' => number_format($payment->amount_idr, 2, '.', ''),
            'currency' => 'IDR',
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-tx-1',
            'fraud_status' => 'accept',
            'payment_type' => 'bank_transfer',
            'merchant_id' => 'TEST-MERCHANT',
        ];
        $notification['signature_key'] = $this->midtransSignature($notification, $signatureSecret);

        $this->postJson(route('midtrans.notifications'), $notification)->assertOk();
        $this->assertSame('paid', $checkout->fresh()->status);
        $this->assertSame(9.0, (float) $product->fresh()->stock_quantity);
        $this->assertDatabaseMissing('cart_items', ['id' => $cartItem->id]);
        $this->assertDatabaseHas('stock_reservations', [
            'order_item_id' => $order->items()->firstOrFail()->id,
            'status' => 'confirmed',
        ]);

        $this->postJson(route('midtrans.notifications'), $notification)->assertOk();
        $this->assertSame(9.0, (float) $product->fresh()->stock_quantity);
        $this->assertDatabaseCount('payment_transactions', 1);
    }

    public function test_midtrans_webhook_rejects_signature_calculated_with_server_key_when_keys_differ(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $serverKey = 'SB-test-key';
        $signatureSecret = 'test-signature-secret';
        config([
            'services.midtrans.server_key' => $serverKey,
            'services.midtrans.signature_key' => $signatureSecret,
        ]);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'sandbox-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/sandbox-token',
            ], 201),
        ]);

        $this->actingAs($buyer)->post(route('checkouts.pay', $checkout))->assertRedirect();
        $payment = Payment::query()->firstOrFail();
        $notification = [
            'order_id' => $payment->provider_order_id,
            'status_code' => '200',
            'gross_amount' => number_format($payment->amount_idr, 2, '.', ''),
            'currency' => 'IDR',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
        ];
        $notification['signature_key'] = $this->midtransSignature($notification, $serverKey);

        $this->postJson(route('midtrans.notifications'), $notification)->assertForbidden();

        $this->assertSame('pending_payment', $checkout->fresh()->status);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertDatabaseCount('payment_transactions', 0);
    }

    public function test_settlement_without_fraud_status_is_verified_through_sandbox_get_status_api(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $serverKey = 'SB-test-key';
        $signatureSecret = 'test-signature-secret';
        config([
            'services.midtrans.server_key' => $serverKey,
            'services.midtrans.signature_key' => $signatureSecret,
            'services.midtrans.is_production' => false,
        ]);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'sandbox-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/sandbox-token',
            ], 201),
            'https://api.sandbox.midtrans.com/v2/'.$checkout->checkout_number.'/status' => Http::response([
                'order_id' => $checkout->checkout_number,
                'gross_amount' => number_format($checkout->total_amount_idr, 2, '.', ''),
                'transaction_status' => 'settlement',
                'status_code' => '200',
                'currency' => 'IDR',
            ]),
        ]);

        $this->actingAs($buyer)->post(route('checkouts.pay', $checkout))->assertRedirect();
        $payment = Payment::query()->firstOrFail();
        $notification = [
            'order_id' => $payment->provider_order_id,
            'status_code' => '200',
            'gross_amount' => number_format($payment->amount_idr, 2, '.', ''),
            'currency' => 'IDR',
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-tx-no-fraud-status',
        ];
        $notification['signature_key'] = $this->midtransSignature($notification, $signatureSecret);

        $this->postJson(route('midtrans.notifications'), $notification)->assertOk();

        $this->assertSame('paid', $checkout->fresh()->status);
        $this->assertSame('successful', $payment->fresh()->status);
        $this->assertDatabaseCount('payment_transactions', 1);
        Http::assertSent(function ($request) use ($serverKey, $checkout): bool {
            $authorization = $request->header('Authorization');
            $authorization = is_array($authorization) ? ($authorization[0] ?? null) : $authorization;

            return $request->method() === 'GET'
                && $request->url() === 'https://api.sandbox.midtrans.com/v2/'.$checkout->checkout_number.'/status'
                && $authorization === 'Basic '.base64_encode($serverKey.':');
        });
        Http::assertSentCount(2);
    }

    public function test_missing_fraud_status_is_not_applied_when_get_status_api_disagrees(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        $serverKey = 'SB-test-key';
        $signatureSecret = 'test-signature-secret';
        config([
            'services.midtrans.server_key' => $serverKey,
            'services.midtrans.signature_key' => $signatureSecret,
            'services.midtrans.is_production' => false,
        ]);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'sandbox-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/sandbox-token',
            ], 201),
            'https://api.sandbox.midtrans.com/v2/'.$checkout->checkout_number.'/status' => Http::response([
                'order_id' => $checkout->checkout_number,
                'gross_amount' => number_format($checkout->total_amount_idr, 2, '.', ''),
                'transaction_status' => 'pending',
                'status_code' => '200',
                'currency' => 'IDR',
            ]),
        ]);

        $this->actingAs($buyer)->post(route('checkouts.pay', $checkout))->assertRedirect();
        $payment = Payment::query()->firstOrFail();
        $notification = [
            'order_id' => $payment->provider_order_id,
            'status_code' => '200',
            'gross_amount' => number_format($payment->amount_idr, 2, '.', ''),
            'currency' => 'IDR',
            'transaction_status' => 'settlement',
        ];
        $notification['signature_key'] = $this->midtransSignature($notification, $signatureSecret);

        $this->postJson(route('midtrans.notifications'), $notification)->assertStatus(409);

        $this->assertSame('pending_payment', $checkout->fresh()->status);
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertDatabaseCount('payment_transactions', 0);
    }

    public function test_midtrans_fraud_denial_closes_checkout_and_releases_stock_reservation(): void
    {
        $this->seedMarketplace();
        $buyer = $this->createBuyer();
        [$seller, $product] = $this->createFarmerProduct('Tomat');
        $cart = Cart::create(['user_id' => $buyer->id]);
        $cartItem = $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($buyer)->post(route('checkouts.cart.store'))->assertRedirect();
        $checkout = CheckoutTransaction::query()->firstOrFail();
        $order = $checkout->orders()->firstOrFail();
        $this->actingAs($seller)
            ->post(route('checkouts.shipping.confirm', [$checkout, $order]), [
                'shipping_method' => 'Kurir toko',
                'shipping_fee_idr' => 500,
                'estimated_delivery' => 'Besok',
            ])
            ->assertRedirect();

        $serverKey = 'SB-test-key';
        $signatureSecret = 'test-signature-secret';
        config([
            'services.midtrans.server_key' => $serverKey,
            'services.midtrans.signature_key' => $signatureSecret,
        ]);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'sandbox-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/sandbox-token',
            ], 201),
        ]);
        $this->actingAs($buyer)->post(route('checkouts.pay', $checkout))->assertRedirect();

        $payment = Payment::query()->firstOrFail();
        $notification = [
            'order_id' => $payment->provider_order_id,
            'status_code' => '200',
            'gross_amount' => number_format($payment->amount_idr, 2, '.', ''),
            'currency' => 'IDR',
            'transaction_status' => 'capture',
            'transaction_id' => 'midtrans-tx-denied',
            'fraud_status' => 'deny',
        ];
        $notification['signature_key'] = $this->midtransSignature($notification, $signatureSecret);

        $this->postJson(route('midtrans.notifications'), $notification)->assertOk();

        $this->assertSame('closed_unpaid', $checkout->fresh()->status);
        $this->assertSame('failed', $payment->fresh()->status);
        $this->assertSame(10.0, (float) $product->fresh()->stock_quantity);
        $this->assertSame('released', StockReservation::query()->firstOrFail()->status);
        $this->assertNull($cartItem->fresh()->active_checkout_transaction_id);
    }

    public function test_missing_midtrans_server_key_does_not_lock_checkout_and_sandbox_redirection_works_once_configured(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat Panjang Sekali Untuk Pengujian Batas Nama Toko');
        config(['services.midtrans.server_key' => null]);

        $this->actingAs($buyer)
            ->from(route('checkouts.show', $checkout))
            ->post(route('checkouts.pay', $checkout))
            ->assertRedirect(route('checkouts.show', $checkout))
            ->assertSessionHasErrors('payment');

        $this->assertDatabaseCount('payments', 0);

        $checkout->update(['expires_at' => now()->addMinutes(2)]);
        config([
            'services.midtrans.server_key' => 'SB-test-key',
            'services.midtrans.is_production' => false,
        ]);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => '071e0c3d-dade-4148-a1b5-296ee8735b79',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/071e0c3d-dade-4148-a1b5-296ee8735b79',
            ], 201),
        ]);

        $this->actingAs($buyer)
            ->post(route('checkouts.pay', $checkout))
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/071e0c3d-dade-4148-a1b5-296ee8735b79');

        Http::assertSent(function ($request) use ($checkout): bool {
            $data = $request->data();
            $shippingItem = collect($data['item_details'])->firstWhere('id', 'shipping-order-'.$checkout->orders()->firstOrFail()->id);

            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $data['transaction_details']['order_id'] === $checkout->checkout_number
                && $data['transaction_details']['gross_amount'] === 15500
                && mb_strlen($shippingItem['name']) <= 50
                && ! array_key_exists('phone', $data['customer_details'])
                && $data['page_expiry']['duration'] >= 5;
        });

        $this->actingAs($buyer)
            ->post(route('checkouts.pay', $checkout))
            ->assertRedirect('https://app.sandbox.midtrans.com/snap/v4/redirection/071e0c3d-dade-4148-a1b5-296ee8735b79');
        Http::assertSentCount(1);
    }

    public function test_untrusted_or_production_snap_redirect_url_is_rejected_in_sandbox_mode(): void
    {
        [$buyer, , $checkout] = $this->createReadyToPayCheckout('Tomat');
        config([
            'services.midtrans.server_key' => 'SB-test-key',
            'services.midtrans.is_production' => false,
        ]);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => '071e0c3d-dade-4148-a1b5-296ee8735b79',
                'redirect_url' => 'https://app.midtrans.com/snap/v4/redirection/071e0c3d-dade-4148-a1b5-296ee8735b79',
            ], 201),
        ]);

        $this->actingAs($buyer)
            ->from(route('checkouts.show', $checkout))
            ->post(route('checkouts.pay', $checkout))
            ->assertRedirect(route('checkouts.show', $checkout))
            ->assertSessionHasErrors('payment');

        $this->assertSame('creating', Payment::query()->firstOrFail()->status);
    }

    public function test_midtrans_webhook_rejects_invalid_signature_or_amount_and_routes_late_payment_to_reconciliation(): void
    {
        [$buyer, $product, $checkout] = $this->createReadyToPayCheckout('Tomat');
        $serverKey = 'SB-test-key';
        $signatureSecret = 'test-signature-secret';
        config([
            'services.midtrans.server_key' => $serverKey,
            'services.midtrans.signature_key' => $signatureSecret,
            'services.midtrans.merchant_id' => 'TEST-MERCHANT',
        ]);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'sandbox-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v3/redirection/sandbox-token',
            ], 201),
        ]);

        $this->actingAs($buyer)->post(route('checkouts.pay', $checkout))->assertRedirect();
        $payment = Payment::query()->firstOrFail();

        $payload = [
            'order_id' => $payment->provider_order_id,
            'status_code' => '200',
            'gross_amount' => number_format($payment->amount_idr, 2, '.', ''),
            'currency' => 'IDR',
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-tx-late',
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'merchant_id' => 'TEST-MERCHANT',
            'signature_key' => 'invalid-signature',
        ];
        $this->postJson(route('midtrans.notifications'), $payload)->assertForbidden();

        $mismatchedAmount = $payload;
        $mismatchedAmount['gross_amount'] = '1000.00';
        $mismatchedAmount['signature_key'] = $this->midtransSignature($mismatchedAmount, $signatureSecret);
        $this->postJson(route('midtrans.notifications'), $mismatchedAmount)->assertUnprocessable();

        $checkout->update(['expires_at' => now()->subMinute()]);
        StockReservation::query()->update(['expires_at' => now()->subMinute()]);

        $payload['signature_key'] = $this->midtransSignature($payload, $signatureSecret);
        $this->postJson(route('midtrans.notifications'), $payload)->assertOk();

        $this->assertSame('reconciliation_required', $checkout->fresh()->status);
        $this->assertSame('payment_review', $checkout->orders()->firstOrFail()->status);
        $this->assertSame('expired', StockReservation::query()->firstOrFail()->status);
        $this->assertSame(10.0, (float) $product->fresh()->stock_quantity);
    }

    /**
     * @return array{0: User, 1: Product, 2: CheckoutTransaction}
     */
    private function createReadyToPayCheckout(string $productName): array
    {
        $this->seedMarketplace();
        $buyer = $this->createBuyer();
        [$seller, $product] = $this->createFarmerProduct($productName);
        $cart = Cart::create(['user_id' => $buyer->id]);
        $cart->items()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($buyer)->post(route('checkouts.cart.store'))->assertRedirect();
        $checkout = CheckoutTransaction::query()->firstOrFail();
        $order = $checkout->orders()->firstOrFail();
        $this->actingAs($seller)
            ->post(route('checkouts.shipping.confirm', [$checkout, $order]), [
                'shipping_method' => 'Kurir toko',
                'shipping_fee_idr' => 500,
                'estimated_delivery' => 'Besok',
            ])
            ->assertRedirect();

        return [$buyer, $product, $checkout->fresh()];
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
            'description' => 'Produk uji checkout.',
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

    private function midtransSignature(array $notification, string $secret): string
    {
        return hash(
            'sha512',
            $notification['order_id']
                .$notification['status_code']
                .$notification['gross_amount']
                .$secret,
        );
    }
}
