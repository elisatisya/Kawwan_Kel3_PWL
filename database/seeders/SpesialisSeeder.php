<?php

namespace Database\Seeders;

use App\Models\Spesialis;
use App\Models\User;
use Illuminate\Database\Seeder;

class SpesialisSeeder extends Seeder
{
    public function run(): void
    {
        foreach (User::SPESIALIS_DOKTER as $nama => $info) {
            Spesialis::firstOrCreate(
                ['nama' => $nama],
                [
                    'deskripsi' => $info['deskripsi'] ?? null,
                    'keywords' => $info['keywords'] ?? [],
                    'aktif' => true,
                ]
            );
        }
    }
}
