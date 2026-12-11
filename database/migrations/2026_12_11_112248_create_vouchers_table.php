<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->text('deskripsi')->nullable();
            $table->string('tipe');
            $table->unsignedTinyInteger('diskon_persen');
            $table->bigInteger('maksimal_diskon')->nullable();
            $table->bigInteger('minimal_transaksi')->default(0);
            $table->unsignedInteger('syarat_jumlah_transaksi')->nullable();
            $table->boolean('berulang')->default(true);
            $table->json('syarat_metode_pembayaran')->nullable();
            $table->unsignedInteger('kuota')->nullable();
            $table->unsignedInteger('terpakai')->default(0);
            $table->timestamp('berlaku_mulai')->nullable();
            $table->timestamp('berlaku_sampai')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->index(['aktif', 'tipe']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
