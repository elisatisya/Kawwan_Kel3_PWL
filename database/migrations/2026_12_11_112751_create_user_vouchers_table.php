<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_vouchers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
            $table->string('kode_unik')->unique();
            $table->foreignId('pemesanan_sumber_id')->nullable()->constrained('pemesanan')->nullOnDelete();
            $table->foreignId('pemesanan_pakai_id')->nullable()->constrained('pemesanan')->nullOnDelete();
            $table->string('status')->default('tersedia');
            $table->timestamp('diperoleh_at')->nullable();
            $table->timestamp('dipakai_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_vouchers');
    }
};
