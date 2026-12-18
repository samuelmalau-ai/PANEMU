<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->string('status', 20)->default('pending');
            $table->unsignedBigInteger('total_amount_idr');
            $table->timestamps();

            $table->index(['seller_id', 'status', 'created_at']);
            $table->index(['buyer_id', 'status', 'created_at']);
        });

        Schema::create('purchase_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('product_name');
            $table->string('unit_code', 20);
            $table->unsignedBigInteger('unit_price_idr');
            $table->decimal('quantity', 12, 3)->unsigned();
            $table->unsignedBigInteger('line_total_idr');
            $table->timestamps();

            $table->index(['purchase_request_id', 'product_id']);
        });

        Schema::create('purchase_request_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(
                ['purchase_request_id', 'created_at'],
                'pr_status_history_request_created_idx',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_request_status_history');
        Schema::dropIfExists('purchase_request_items');
        Schema::dropIfExists('purchase_requests');
    }
};
