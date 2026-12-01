<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->unique()->after('email');

            $table->timestamp('phone_verified_at')
                ->nullable()
                ->after('email_verified_at');

            $table->timestamp('account_verified_at')
                ->nullable()
                ->after('phone_verified_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['phone']);

            $table->dropColumn([
                'phone',
                'phone_verified_at',
                'account_verified_at',
            ]);
        });
    }
};
