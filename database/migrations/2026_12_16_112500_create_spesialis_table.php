<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('spesialis')) {
            Schema::create('spesialis', function (Blueprint $table) {
                $table->id();
                $table->string('nama', 120)->unique();
                $table->text('deskripsi')->nullable();
                $table->json('keywords')->nullable();
                $table->boolean('aktif')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('users', 'spesialis_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('spesialis_id')
                    ->nullable()
                    ->after('gelar_belakang')
                    ->constrained('spesialis')
                    ->nullOnDelete();
            });
        }

        // Seed 9 spesialis bawaan agar langsung tersedia di tabel spesialis
        $now = now();
        foreach (User::SPESIALIS_DOKTER as $nama => $info) {
            $exists = DB::table('spesialis')->where('nama', $nama)->exists();
            if (! $exists) {
                DB::table('spesialis')->insert([
                    'nama' => $nama,
                    'deskripsi' => $info['deskripsi'] ?? null,
                    'keywords' => json_encode($info['keywords'] ?? []),
                    'aktif' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // Backfill spesialis_id untuk dokter yang sudah punya string spesialis sebelumnya
        $usersWithSpesialis = DB::table('users')
            ->whereNotNull('spesialis')
            ->where('spesialis', '!=', '')
            ->get(['id', 'spesialis']);

        foreach ($usersWithSpesialis as $u) {
            $spId = DB::table('spesialis')->where('nama', $u->spesialis)->value('id');
            if (! $spId) {
                $spId = DB::table('spesialis')->insertGetId([
                    'nama' => $u->spesialis,
                    'deskripsi' => null,
                    'keywords' => json_encode([]),
                    'aktif' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('users')->where('id', $u->id)->update(['spesialis_id' => $spId]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'spesialis_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropConstrainedForeignId('spesialis_id');
            });
        }

        Schema::dropIfExists('spesialis');
    }
};
