<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyimpan URL gambar QR resmi Midtrans (actions[name=generate-qr-code])
     * untuk pembayaran Core API QRIS. Kolom nullable dan aditif: data Snap yang
     * sudah ada tidak berubah.
     */
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->text('qr_code_url')->nullable()->after('redirect_url');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('qr_code_url');
        });
    }
};
