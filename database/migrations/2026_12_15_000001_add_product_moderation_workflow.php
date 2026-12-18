<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('moderation_status', 32)
                ->nullable()
                ->default('pending_review')
                ->after('status');
            $table->index(['moderation_status', 'created_at']);
        });

        DB::table('products')
            ->whereIn('status', ['published', 'suspended', 'archived'])
            ->update(['moderation_status' => 'approved']);
        DB::table('products')
            ->where('status', 'rejected')
            ->update(['moderation_status' => 'rejected', 'status' => 'draft']);
        DB::table('products')
            ->where('status', 'pending_review')
            ->update(['moderation_status' => 'pending_review', 'status' => 'draft']);
        DB::table('products')
            ->where('status', 'draft')
            ->update(['moderation_status' => null]);

        Schema::create('product_moderation_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('admin_id')->constrained('users')->restrictOnDelete();
            $table->string('decision', 20);
            $table->text('reason')->nullable();
            $table->timestamp('decided_at');
            $table->timestamps();

            $table->index(['product_id', 'decided_at']);
        });
    }

    public function down(): void
    {
        DB::table('products')
            ->where('moderation_status', 'pending_review')
            ->where('status', 'draft')
            ->update(['status' => 'pending_review']);
        DB::table('products')
            ->where('moderation_status', 'rejected')
            ->where('status', 'draft')
            ->update(['status' => 'rejected']);

        Schema::dropIfExists('product_moderation_histories');

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['moderation_status', 'created_at']);
            $table->dropColumn('moderation_status');
        });
    }
};
