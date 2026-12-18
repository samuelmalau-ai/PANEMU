<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reseller_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('store_name');
            $table->string('phone', 20);
            $table->string('province');
            $table->string('city');
            $table->string('district')->nullable();
            $table->string('village')->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['farmer_profile_id']);
            $table->unsignedBigInteger('farmer_profile_id')->nullable()->change();
            $table->foreign('farmer_profile_id')
                ->references('id')
                ->on('farmer_profiles')
                ->restrictOnDelete();
            $table->foreignId('reseller_profile_id')
                ->nullable()
                ->after('farmer_profile_id')
                ->constrained()
                ->restrictOnDelete();
            $table->index(['reseller_profile_id', 'status']);
        });
    }

    public function down(): void
    {
        if (DB::table('products')->whereNotNull('reseller_profile_id')->exists()) {
            throw new \RuntimeException(
                'Cannot roll back reseller product support while reseller products exist.'
            );
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['reseller_profile_id']);
            $table->dropIndex(['reseller_profile_id', 'status']);
            $table->dropColumn('reseller_profile_id');
            $table->dropForeign(['farmer_profile_id']);
            $table->unsignedBigInteger('farmer_profile_id')->nullable(false)->change();
            $table->foreign('farmer_profile_id')
                ->references('id')
                ->on('farmer_profiles')
                ->restrictOnDelete();
        });

        Schema::dropIfExists('reseller_profiles');
    }
};
