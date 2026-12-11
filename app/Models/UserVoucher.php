<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class UserVoucher extends Model
{
    use HasFactory;

    public const STATUS_TERSEDIA = 'tersedia';

    public const STATUS_TERPAKAI = 'terpakai';

    public const STATUS_KEDALUWARSA = 'kedaluwarsa';

    protected $fillable = [
        'user_id',
        'voucher_id',
        'kode_unik',
        'pemesanan_sumber_id',
        'pemesanan_pakai_id',
        'status',
        'diperoleh_at',
        'dipakai_at',
    ];

    protected function casts(): array
    {
        return [
            'diperoleh_at' => 'datetime',
            'dipakai_at' => 'datetime',
        ];
    }

    public function setKodeUnikAttribute(string $value): void
    {
        $this->attributes['kode_unik'] = Str::upper(trim($value));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class);
    }

    public function pemesananSumber(): BelongsTo
    {
        return $this->belongsTo(Pemesanan::class, 'pemesanan_sumber_id');
    }

    public function pemesananPakai(): BelongsTo
    {
        return $this->belongsTo(Pemesanan::class, 'pemesanan_pakai_id');
    }
}
