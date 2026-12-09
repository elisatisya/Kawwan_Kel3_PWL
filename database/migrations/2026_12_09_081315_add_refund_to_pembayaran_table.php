<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->bigInteger('refund_jumlah')->nullable()->after('bukti_pembayaran');
            $table->string('refund_metode')->nullable()->after('refund_jumlah');
            $table->date('refund_tanggal')->nullable()->after('refund_metode');
            $table->text('refund_catatan')->nullable()->after('refund_tanggal');
        });
    }

    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropColumn(['refund_jumlah', 'refund_metode', 'refund_tanggal', 'refund_catatan']);
        });
    }
};