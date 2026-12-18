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
                $table->string('store_status', 20)->default('active');
                $table->text('holiday_note')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['farmer_profiles', 'reseller_profiles'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropColumn(['store_status', 'holiday_note']);
            });
        }
    }
};
