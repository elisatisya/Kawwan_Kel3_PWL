<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    use HasFactory;

    protected $table = 'pembayaran';

    public const METODE_REFUND = [
        'dana' => 'DANA',
        'gopay' => 'GoPay',
        'ovo' => 'OVO',
        'shopeepay' => 'ShopeePay',
        'transfer_bank' => 'Transfer Bank',
    ];

    protected $fillable = [
        'pemesanan_id',
        'dicatat_oleh',
        'jumlah',
        'metode',
        'status',
        'bukti_pembayaran',
        'catatan',
        'dibayar_at',
        'refund_jumlah',
        'refund_metode',
        'refund_tanggal',
        'refund_catatan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'dibayar_at' => 'datetime',
            'refund_jumlah' => 'integer',
            'refund_tanggal' => 'date',
        ];
    }

    public function pemesanan(): BelongsTo
    {
        return $this->belongsTo(Pemesanan::class);
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}