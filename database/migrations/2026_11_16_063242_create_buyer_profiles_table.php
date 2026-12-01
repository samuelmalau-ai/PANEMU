
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_profiles', function (Blueprint $table) {
            $table->id();

            // Relasi ke akun pengguna
            $table->foreignId('user_id')
                  ->unique()
                  ->constrained('users')
                  ->cascadeOnDelete();

            // Informasi usaha pembeli
            $table->string('business_name')->nullable();
            $table->string('buyer_type');
            $table->string('phone');

            // Lokasi pembeli
            $table->string('province');
            $table->string('city');
            $table->string('district')->nullable();
            $table->string('village')->nullable();
            $table->text('address')->nullable();

            // Koordinat lokasi
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buyer_profiles');
    }
};
