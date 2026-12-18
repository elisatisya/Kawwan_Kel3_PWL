<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Spesialis extends Model
{
    use HasFactory;

    protected $table = 'spesialis';

    protected $fillable = [
        'nama',
        'deskripsi',
        'keywords',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'keywords' => 'array',
            'aktif' => 'boolean',
        ];
    }

    public function dokter(): HasMany
    {
        return $this->hasMany(User::class, 'spesialis_id')
            ->whereIn('role', [User::ROLE_DOKTER, 'dokter']);
    }

    public function dokterProfil(): HasMany
    {
        return $this->hasMany(Dokter::class, 'spesialis_id');
    }
}
