<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dokter extends Model
{
    protected $table = 'dokter';

    protected $fillable = [
        'user_id',
        'spesialis_id',
        'gelar_depan',
        'gelar_belakang',
        'jumlah_pasien_ditangani',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_pasien_ditangani' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function spesialis(): BelongsTo
    {
        return $this->belongsTo(Spesialis::class, 'spesialis_id');
    }

    public function antrean(): HasMany
    {
        return $this->hasMany(Antrean::class, 'dokter_id', 'user_id');
    }

    public function jadwal(): HasMany
    {
        return $this->hasMany(JadwalPelayanan::class, 'dokter_id', 'user_id');
    }
}
