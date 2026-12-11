<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Voucher extends Model
{
    use HasFactory;

    public const TIPE_PENGGUNA_BARU = 'pengguna_baru';

    public const TIPE_LOYALITAS = 'loyalitas_transaksi';

    public const TIPE_METODE_PEMBAYARAN = 'metode_pembayaran';

    public const TIPE_UMUM = 'umum';

    public const LABEL_TIPE = [
        self::TIPE_PENGGUNA_BARU => 'Pengguna Baru',
        self::TIPE_LOYALITAS => 'Transaksi Pelayanan (Loyalitas)',
        self::TIPE_METODE_PEMBAYARAN => 'Metode Pembayaran / Bank',
        self::TIPE_UMUM => 'Promo Umum',
    ];

    public const METODE_PEMBAYARAN = [
        'qris' => 'QRIS',
        'gopay' => 'GoPay',
        'ovo' => 'OVO',
        'dana' => 'DANA',
        'transfer_bca' => 'Transfer BCA',
        'transfer_bri' => 'Transfer BRI',
        'transfer_mandiri' => 'Transfer Mandiri',
        'transfer_bni' => 'Transfer BNI',
    ];

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'tipe',
        'diskon_persen',
        'maksimal_diskon',
        'minimal_transaksi',
        'syarat_jumlah_transaksi',
        'berulang',
        'syarat_metode_pembayaran',
        'kuota',
        'maksimal_pakai_per_user',
        'terpakai',
        'berlaku_mulai',
        'berlaku_sampai',
        'aktif',
        'maksimal_pakai_per_user',
    ];

    protected function casts(): array
    {
        return [
            'diskon_persen' => 'integer',
            'maksimal_diskon' => 'integer',
            'minimal_transaksi' => 'integer',
            'syarat_jumlah_transaksi' => 'integer',
            'maksimal_pakai_per_user' => 'integer',
            'berulang' => 'boolean',
            'syarat_metode_pembayaran' => 'array',
            'kuota' => 'integer',
            'maksimal_pakai_per_user' => 'integer',
            'terpakai' => 'integer',
            'berlaku_mulai' => 'datetime',
            'berlaku_sampai' => 'datetime',
            'aktif' => 'boolean',
        ];
    }

    public function setKodeAttribute(string $value): void
    {
        $this->attributes['kode'] = Str::upper(trim($value));
    }

    public function userVouchers(): HasMany
    {
        return $this->hasMany(UserVoucher::class);
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class);
    }

    public function getTipeLabelAttribute(): string
    {
        return self::LABEL_TIPE[$this->tipe] ?? ucfirst(str_replace('_', ' ', (string) $this->tipe));
    }

    public function getMetodeLabelsAttribute(): array
    {
        return collect($this->syarat_metode_pembayaran ?? [])
            ->map(fn (string $kode): string => self::METODE_PEMBAYARAN[$kode] ?? strtoupper($kode))
            ->values()
            ->all();
    }

    public function isDalamPeriode(): bool
    {
        $sekarang = now();

        if ($this->berlaku_mulai && $sekarang->lt($this->berlaku_mulai)) {
            return false;
        }

        if ($this->berlaku_sampai && $sekarang->gt($this->berlaku_sampai)) {
            return false;
        }

        return true;
    }

    public function masihPunyaKuota(): bool
    {
        return $this->kuota === null || $this->terpakai < $this->kuota;
    }

    public function isTersediaUntukDipakai(): bool
    {
        return $this->aktif && $this->isDalamPeriode() && $this->masihPunyaKuota();
    }
}
