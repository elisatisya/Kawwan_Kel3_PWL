<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_DOKTER = 'dokter_hewan';

    public const ROLE_KADER = 'kader';

    public const ROLE_PEMILIK = 'pemilik_hewan';

    public const STATUS_MENUNGGU = 'menunggu_verifikasi';

    public const STATUS_AKTIF = 'aktif';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_NONAKTIF = 'nonaktif';

    public const SPESIALIS_DOKTER = [
        'Dokter Hewan Umum (General Practitioner)' => [
            'deskripsi' => 'Menangani pemeriksaan rutin, vaksinasi, obat cacing, dan keluhan kesehatan dasar.',
            'keywords' => ['umum', 'vaksin', 'vitamin', 'konsultasi', 'pengobatan'],
        ],
        'Bedah (Veterinary Surgery)' => [
            'deskripsi' => 'Menangani operasi jaringan lunak (sterilisasi/kastrasi, tumor) maupun ortopedi (patah tulang).',
            'keywords' => ['steril', 'bedah', 'operasi'],
        ],
        'Penyakit Dalam (Internal Medicine)' => [
            'deskripsi' => 'Fokus pada gangguan organ dalam seperti jantung, ginjal, hati, pencernaan, dan endokrin (misalnya diabetes pada hewan).',
            'keywords' => ['pengobatan', 'pemeriksaan', 'konsultasi'],
        ],
        'Dermatologi (Veterinary Dermatology)' => [
            'deskripsi' => 'Menangani masalah kulit, bulu, alergi, jamur (ringworm), kutu, dan infeksi telinga.',
            'keywords' => ['pengobatan', 'pemeriksaan', 'konsultasi'],
        ],
        'Gigi dan Mulut (Veterinary Dentistry)' => [
            'deskripsi' => 'Fokus pada pembersihan karang gigi (scaling), pencabutan gigi, dan infeksi rongga mulut.',
            'keywords' => ['gigi', 'pemeriksaan', 'pengobatan'],
        ],
        'Oftalmologi (Veterinary Ophthalmology)' => [
            'deskripsi' => 'Menangani gangguan mata seperti katarak, glaukoma, atau infeksi kornea.',
            'keywords' => ['mata', 'pemeriksaan', 'pengobatan'],
        ],
        'Reproduksi & Kebidanan (Theriogenology)' => [
            'deskripsi' => 'Fokus pada kehamilan, proses melahirkan (caesar), dan kesuburan hewan.',
            'keywords' => ['steril', 'reproduksi', 'pemeriksaan', 'konsultasi'],
        ],
        'Gawat Darurat & Perawatan Intensif (Emergency & Critical Care)' => [
            'deskripsi' => 'Menangani kasus kecelakaan, keracunan, atau kondisi kritis yang butuh penanganan cepat.',
            'keywords' => ['darurat', 'pengobatan', 'pemeriksaan'],
        ],
        'Radiologi & Pencitraan (Diagnostic Imaging)' => [
            'deskripsi' => 'Fokus pada pembacaan hasil USG, X-Ray (Rontgen), atau CT-Scan.',
            'keywords' => ['radiologi', 'usg', 'pemeriksaan', 'konsultasi'],
        ],
    ];

    protected $fillable = [
        'name',
        'gelar_depan',
        'gelar_belakang',
        'spesialis_id',
        'spesialis',
        'email',
        'nik',
        'nomor_telepon',
        'alamat',
        'foto',
        'password',
        'role',
        'status',
        'catatan_verifikasi',
        'verified_at',
        'verified_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function setEmailAttribute($value): void
    {
        $this->attributes['email'] = $value !== null
            ? Str::lower(trim((string) $value))
            : null;
    }

    public function setRoleAttribute($value): void
    {
        $this->attributes['role'] = match ($value) {
            'dokter' => self::ROLE_DOKTER,
            'pemilik' => self::ROLE_PEMILIK,
            default => $value,
        };
    }

    public function hewan(): HasMany
    {
        return $this->hasMany(Hewan::class, 'user_id');
    }

    public function pemesanan(): HasMany
    {
        return $this->hasMany(Pemesanan::class, 'user_id');
    }

    public function userVouchers(): HasMany
    {
        return $this->hasMany(UserVoucher::class, 'user_id');
    }

    /**
     * Kirim notifikasi pengaturan ulang kata sandi dengan template KAWWAN.
     */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function layananDokter(): BelongsToMany
    {
        return $this->belongsToMany(
            Layanan::class,
            'dokter_layanan',
            'dokter_id',
            'layanan_id'
        )->withTimestamps();
    }

    public function antreanDokter(): HasMany
    {
        return $this->hasMany(Antrean::class, 'dokter_id');
    }

    public function artikel(): HasMany
    {
        return $this->hasMany(Artikel::class, 'user_id');
    }

    public function spesialisRelasi(): BelongsTo
    {
        return $this->belongsTo(Spesialis::class, 'spesialis_id');
    }

    public function dokterProfil(): HasOne
    {
        return $this->hasOne(Dokter::class, 'user_id');
    }

    public function syncDokterProfil(): ?Dokter
    {
        if (! $this->hasRole('dokter')) {
            Dokter::where('user_id', $this->id)->delete();

            return null;
        }

        $jumlahDitangani = (int) Antrean::where('dokter_id', $this->id)
            ->where('status', 'selesai')
            ->count();

        return Dokter::updateOrCreate(
            ['user_id' => $this->id],
            [
                'spesialis_id' => $this->spesialis_id,
                'gelar_depan' => $this->gelar_depan,
                'gelar_belakang' => $this->gelar_belakang,
                'jumlah_pasien_ditangani' => $jumlahDitangani,
            ]
        );
    }

    public function getSpesialisDeskripsiAttribute(): ?string
    {
        if ($this->spesialisRelasi?->deskripsi) {
            return $this->spesialisRelasi->deskripsi;
        }

        if (! $this->spesialis) {
            return null;
        }

        return self::SPESIALIS_DOKTER[$this->spesialis]['deskripsi'] ?? null;
    }

    public function syncLayananBySpesialis(): void
    {
        if (! $this->hasRole('dokter')) {
            $this->layananDokter()->detach();

            return;
        }

        $keywords = $this->spesialisRelasi?->keywords;
        if (empty($keywords) && $this->spesialis && isset(self::SPESIALIS_DOKTER[$this->spesialis])) {
            $keywords = self::SPESIALIS_DOKTER[$this->spesialis]['keywords'];
        }

        if (empty($keywords) || ! is_array($keywords)) {
            return;
        }

        $matchedIds = Layanan::all()
            ->filter(function ($layanan) use ($keywords) {
                $nama = Str::lower($layanan->nama);
                foreach ($keywords as $kw) {
                    $kw = Str::lower(trim((string) $kw));
                    if ($kw !== '' && Str::contains($nama, $kw)) {
                        return true;
                    }
                }

                return false;
            })
            ->pluck('id')
            ->all();

        if (! empty($matchedIds)) {
            $this->layananDokter()->sync($matchedIds);
        }
    }

    public function hasRole(string $role): bool
    {
        if ($role === 'dokter' || $role === 'dokter_hewan') {
            return $this->isDokter();
        }

        if ($role === 'pemilik' || $role === 'pemilik_hewan') {
            return $this->isPemilik();
        }

        return $this->role === $role;
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isDokter(): bool
    {
        return in_array($this->role, [self::ROLE_DOKTER, 'dokter'], true);
    }

    public function isKader(): bool
    {
        return $this->role === self::ROLE_KADER;
    }

    public function isPemilik(): bool
    {
        return in_array($this->role, [self::ROLE_PEMILIK, 'pemilik'], true);
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'verified_by');
    }

    public function verifiedUsers(): HasMany
    {
        return $this->hasMany(self::class, 'verified_by');
    }

    public function isAktif(): bool
    {
        return $this->status === self::STATUS_AKTIF;
    }

    /**
     * Pesan penolakan akses jika status akun belum aktif.
     */
    public function pesanStatusTidakAktif(): ?string
    {
        return match ($this->status) {
            self::STATUS_MENUNGGU => 'Akun Anda masih menunggu verifikasi oleh Administrator.',
            self::STATUS_DITOLAK => 'Pendaftaran akun Anda ditolak'
                .($this->catatan_verifikasi ? ': '.$this->catatan_verifikasi : '.'),
            self::STATUS_NONAKTIF => 'Akun Anda telah dinonaktifkan oleh Administrator.',
            self::STATUS_AKTIF => null,
            default => 'Akun Anda belum aktif.',
        };
    }

    public function isMenungguVerifikasi(): bool
    {
        return $this->status === self::STATUS_MENUNGGU;
    }

    public function isDitolak(): bool
    {
        return $this->status === self::STATUS_DITOLAK;
    }

    public function isNonaktif(): bool
    {
        return $this->status === self::STATUS_NONAKTIF;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_MENUNGGU => 'Menunggu Verifikasi',
            self::STATUS_AKTIF => 'Aktif',
            self::STATUS_DITOLAK => 'Ditolak',
            self::STATUS_NONAKTIF => 'Nonaktif',
            default => ucfirst(str_replace('_', ' ', (string) $this->status)),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_MENUNGGU => 'status-badge-pending',
            self::STATUS_AKTIF => 'status-badge-active',
            self::STATUS_DITOLAK => 'status-badge-rejected',
            self::STATUS_NONAKTIF => 'status-badge-inactive',
            default => 'status-badge-default',
        };
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'Admin Sistem',
            self::ROLE_DOKTER, 'dokter' => 'Dokter Hewan',
            self::ROLE_KADER => 'Kader Puskesmas',
            self::ROLE_PEMILIK, 'pemilik' => 'Pemilik Hewan',
            default => ucfirst(str_replace('_', ' ', (string) $this->role)),
        };
    }

    public function jadwalPelayanan(): HasMany
    {
        return $this->hasMany(JadwalPelayanan::class, 'dokter_id');
    }
}
