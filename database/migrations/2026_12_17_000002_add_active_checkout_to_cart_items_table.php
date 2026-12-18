<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->foreignId('active_checkout_transaction_id')
                ->nullable()
                ->after('product_id')
                ->constrained('checkout_transactions')
                ->nullOnDelete();
            $table->index('active_checkout_transaction_id', 'cart_items_active_checkout_idx');
        });
    }

    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropForeign(['active_checkout_transaction_id']);
            $table->dropIndex('cart_items_active_checkout_idx');
            $table->dropColumn('active_checkout_transaction_id');
        });
    }
};
