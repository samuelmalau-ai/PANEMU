<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkout_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('checkout_number', 50)->unique();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('cart_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('purchase_request_id')
                ->nullable()
                ->constrained()
                ->restrictOnDelete();
            $table->foreignId('source_conversation_offer_id')
                ->nullable()
                ->constrained('conversation_offers')
                ->restrictOnDelete();
            $table->string('source_type', 20);
            $table->string('status', 32)->default('awaiting_shipping_confirmation');
            $table->string('currency', 3)->default('IDR');
            $table->text('shipping_address_snapshot');
            $table->unsignedBigInteger('product_subtotal_idr')->default(0);
            $table->unsignedBigInteger('shipping_total_idr')->default(0);
            $table->unsignedBigInteger('total_amount_idr')->default(0);
            $table->dateTime('shipping_requested_at');
            $table->dateTime('shipping_deadline_at');
            $table->timestamp('finalized_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamps();

            $table->index(['buyer_id', 'status', 'created_at']);
            $table->index(['status', 'shipping_deadline_at']);
            $table->index(['status', 'expires_at']);
            $table->index(['source_conversation_offer_id', 'status']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checkout_transaction_id')
                ->constrained('checkout_transactions')
                ->restrictOnDelete();
            $table->foreignId('seller_user_id')->constrained('users')->restrictOnDelete();
            $table->string('seller_name_snapshot');
            $table->string('seller_type_snapshot', 20);
            $table->string('status', 32)->default('awaiting_shipping_confirmation');
            $table->string('shipping_status', 20)->default('pending');
            $table->string('shipping_method', 20)->nullable();
            $table->unsignedBigInteger('shipping_fee_idr')->nullable();
            $table->string('estimated_delivery', 120)->nullable();
            $table->text('shipping_confirmation_note')->nullable();
            $table->unsignedBigInteger('product_subtotal_idr')->default(0);
            $table->unsignedBigInteger('total_amount_idr')->default(0);
            $table->timestamp('shipping_confirmed_at')->nullable();
            $table->timestamps();

            $table->unique(
                ['checkout_transaction_id', 'seller_user_id', 'seller_type_snapshot'],
                'orders_checkout_seller_type_unique',
            );
            $table->index(['seller_user_id', 'status', 'created_at']);
            $table->index(['checkout_transaction_id', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('cart_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name_snapshot');
            $table->string('unit_code_snapshot', 20);
            $table->unsignedBigInteger('unit_price_idr');
            $table->decimal('quantity', 12, 3)->unsigned();
            $table->unsignedBigInteger('line_total_idr');
            $table->timestamps();

            $table->index(['order_id', 'product_id']);
            $table->index(['product_id', 'created_at']);
        });

        Schema::create('stock_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('quantity', 12, 3)->unsigned();
            $table->string('status', 20)->default('active');
            $table->dateTime('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'status', 'expires_at']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checkout_transaction_id')
                ->unique()
                ->constrained('checkout_transactions')
                ->restrictOnDelete();
            $table->string('provider', 30)->default('midtrans_snap');
            $table->string('provider_order_id', 50)->unique();
            $table->string('status', 20)->default('creating');
            $table->unsignedBigInteger('amount_idr');
            $table->string('currency', 3)->default('IDR');
            $table->string('snap_token')->nullable();
            $table->text('redirect_url')->nullable();
            $table->string('provider_transaction_id')->nullable();
            $table->string('payment_type', 40)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['provider', 'provider_transaction_id']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->string('event_fingerprint', 64)->unique();
            $table->string('provider_transaction_id')->nullable();
            $table->string('transaction_status', 30);
            $table->string('fraud_status', 30)->nullable();
            $table->string('payment_type', 40)->nullable();
            $table->unsignedBigInteger('gross_amount_idr');
            $table->timestamp('provider_transaction_at')->nullable();
            $table->json('safe_details')->nullable();
            $table->timestamps();

            $table->index(['payment_id', 'created_at']);
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 32)->nullable();
            $table->string('to_status', 32);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('stock_reservations');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('checkout_transactions');
    }
};
