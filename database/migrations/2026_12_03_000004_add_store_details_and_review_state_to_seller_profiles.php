<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['farmer_profiles', 'reseller_profiles'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->text('description')->nullable();
                $table->string('contact_email')->nullable();
                $table->string('profile_image_path')->nullable();
                $table->json('operating_days')->nullable();
                $table->time('opening_time')->nullable();
                $table->time('closing_time')->nullable();
                $table->string('review_status', 20)->default('approved');
                $table->timestamp('reviewed_at')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('review_note')->nullable();

                $table->index(['review_status', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        foreach (['farmer_profiles', 'reseller_profiles'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['reviewed_by']);
                $table->dropIndex(['review_status', 'created_at']);
                $table->dropColumn([
                    'description',
                    'contact_email',
                    'profile_image_path',
                    'operating_days',
                    'opening_time',
                    'closing_time',
                    'review_status',
                    'reviewed_at',
                    'reviewed_by',
                    'review_note',
                ]);
            });
        }
    }
};
