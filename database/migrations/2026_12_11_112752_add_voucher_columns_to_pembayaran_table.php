<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->foreignId('voucher_id')->nullable()->after('pemesanan_id')->constrained('vouchers')->nullOnDelete();
            $table->foreignId('user_voucher_id')->nullable()->after('voucher_id')->constrained('user_vouchers')->nullOnDelete();
            $table->string('kode_voucher')->nullable()->after('user_voucher_id');
            $table->bigInteger('nominal_awal')->nullable()->after('kode_voucher');
            $table->bigInteger('nominal_diskon')->default(0)->after('nominal_awal');
            $table->timestamp('voucher_dikembalikan_at')->nullable()->after('nominal_diskon');
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_voucher_id');
            $table->dropConstrainedForeignId('voucher_id');
            $table->dropColumn([
                'kode_voucher',
                'nominal_awal',
                'nominal_diskon',
                'voucher_dikembalikan_at',
            ]);
        });
    }
};
