<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')
            ->whereNull('moderation_status')
            ->where('status', 'draft')
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('product_images')
                    ->whereColumn('product_images.product_id', 'products.id');
            })
            ->update(['moderation_status' => 'pending_review']);
    }

    public function down(): void
    {
        // Keep recovered review state and any decisions made after this backfill.
    }
};
