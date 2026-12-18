<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversation_offers', function (Blueprint $table) {
            $table->foreignId('agreed_product_id')
                ->nullable()
                ->after('responded_at')
                ->constrained('products')
                ->restrictOnDelete();
            $table->foreignId('agreed_seller_user_id')
                ->nullable()
                ->after('agreed_product_id')
                ->constrained('users')
                ->restrictOnDelete();
            $table->string('agreed_unit_code', 20)->nullable()->after('agreed_seller_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('conversation_offers', function (Blueprint $table) {
            $table->dropForeign(['agreed_product_id']);
            $table->dropForeign(['agreed_seller_user_id']);
            $table->dropColumn(['agreed_product_id', 'agreed_seller_user_id', 'agreed_unit_code']);
        });
    }
};
