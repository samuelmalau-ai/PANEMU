<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farmer_profile_id')
                ->constrained()
                ->restrictOnDelete();
            $table->foreignId('category_id')
                ->constrained()
                ->restrictOnDelete();
            $table->string('name');
            $table->text('description');
            $table->string('unit_code', 20);
            $table->unsignedBigInteger('price_idr');
            $table->decimal('stock_quantity', 12, 3)->unsigned();
            $table->decimal('minimum_purchase_quantity', 12, 3)
                ->unsigned()
                ->default(1);
            $table->string('status', 32)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['category_id', 'status', 'expires_at']);
            $table->index(['farmer_profile_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
