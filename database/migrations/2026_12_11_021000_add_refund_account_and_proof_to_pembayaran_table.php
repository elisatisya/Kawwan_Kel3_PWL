<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->string('refund_tujuan_metode')->nullable()->after('refund_metode');
            $table->string('refund_nomor_rekening')->nullable()->after('refund_tujuan_metode');
            $table->string('refund_atas_nama')->nullable()->after('refund_nomor_rekening');
            $table->string('refund_bukti')->nullable()->after('refund_catatan');
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropColumn([
                'refund_tujuan_metode',
                'refund_nomor_rekening',
                'refund_atas_nama',
                'refund_bukti',
            ]);
        });
    }
};
