<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('wholesale_price_idr')
                ->nullable()
                ->after('price_idr');
            $table->decimal('wholesale_minimum_quantity', 12, 3)
                ->unsigned()
                ->nullable()
                ->after('minimum_purchase_quantity');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['wholesale_price_idr', 'wholesale_minimum_quantity']);
        });
    }
};
