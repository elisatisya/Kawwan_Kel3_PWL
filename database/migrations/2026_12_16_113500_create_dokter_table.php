<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dokter')) {
            Schema::create('dokter', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->foreignId('spesialis_id')->nullable()->constrained('spesialis')->nullOnDelete();
                $table->string('gelar_depan', 50)->nullable();
                $table->string('gelar_belakang', 50)->nullable();
                $table->unsignedInteger('jumlah_pasien_ditangani')->default(0);
                $table->timestamps();
            });
        }

        // Backfill data dokter dari users yang ber-role dokter_hewan / dokter
        $dokterUsers = DB::table('users')
            ->whereIn('role', ['dokter_hewan', 'dokter'])
            ->get(['id', 'spesialis_id', 'gelar_depan', 'gelar_belakang', 'created_at', 'updated_at']);

        $now = now();

        foreach ($dokterUsers as $user) {
            $jumlahDitangani = (int) DB::table('antrean')
                ->where('dokter_id', $user->id)
                ->where('status', 'selesai')
                ->count();

            DB::table('dokter')->updateOrInsert(
                ['user_id' => $user->id],
                [
                    'spesialis_id' => $user->spesialis_id,
                    'gelar_depan' => $user->gelar_depan,
                    'gelar_belakang' => $user->gelar_belakang,
                    'jumlah_pasien_ditangani' => $jumlahDitangani,
                    'created_at' => $user->created_at ?? $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('dokter');
    }
};
