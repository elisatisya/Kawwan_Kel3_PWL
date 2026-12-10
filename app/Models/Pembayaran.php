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
        'transfer_bca' => 'Transfer BCA',
        'transfer_bri' => 'Transfer BRI',
        'transfer_mandiri' => 'Transfer Mandiri',
        'transfer_bni' => 'Transfer BNI',
        'transfer_bank' => 'Transfer Bank Lainnya',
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
        'refund_tujuan_metode',
        'refund_nomor_rekening',
        'refund_atas_nama',
        'refund_tanggal',
        'refund_catatan',
        'refund_bukti',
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
