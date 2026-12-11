<?php

namespace App\Services;

use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\User;
use App\Models\UserVoucher;
use App\Models\Voucher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class VoucherService
{
    public function generateKodeUnik(string $prefix = 'KAW'): string
    {
        do {
            $kode = Str::upper($prefix).'-'.Str::upper(Str::random(6));
            $existsUserVoucher = UserVoucher::where('kode_unik', $kode)->exists();
            $existsVoucher = Voucher::where('kode', $kode)->exists();
        } while ($existsUserVoucher || $existsVoucher);

        return $kode;
    }

    public function jumlahTransaksiLoyalitas(User $user): int
    {
        return Pemesanan::where('user_id', $user->id)
            ->where('status', 'selesai')
            ->whereHas('pembayaran', fn ($q) => $q->where('status', 'lunas'))
            ->count();
    }

    public function sudahPernahTransaksiUntukPenggunaBaru(User $user, ?int $kecualiPemesananId = null): bool
    {
        $punyaTransaksiAktif = Pemesanan::where('user_id', $user->id)
            ->when($kecualiPemesananId, fn ($q) => $q->where('id', '!=', $kecualiPemesananId))
            ->whereNotIn('status', ['dibatalkan', 'tidak_hadir'])
            ->where(function ($q) {
                $q->where('status', 'selesai')
                    ->orWhereHas('pembayaran', fn ($p) => $p->whereIn('status', ['menunggu_verifikasi', 'lunas']));
            })
            ->exists();

        if ($punyaTransaksiAktif) {
            return true;
        }

        return UserVoucher::where('user_id', $user->id)
            ->where('status', UserVoucher::STATUS_TERPAKAI)
            ->whereHas('voucher', fn ($q) => $q->where('tipe', Voucher::TIPE_PENGGUNA_BARU))
            ->exists();
    }

    public function berikanVoucherPenggunaBaru(User $user): array
    {
        if (! $user->isPemilik() || $this->sudahPernahTransaksiUntukPenggunaBaru($user)) {
            return [];
        }

        $vouchers = Voucher::where('aktif', true)
            ->where('tipe', Voucher::TIPE_PENGGUNA_BARU)
            ->get()
            ->filter(fn (Voucher $v): bool => $v->isTersediaUntukDipakai());

        $dibuat = [];

        foreach ($vouchers as $voucher) {
            $sudahPunya = UserVoucher::where('user_id', $user->id)
                ->where('voucher_id', $voucher->id)
                ->exists();

            if ($sudahPunya) {
                continue;
            }

            $dibuat[] = UserVoucher::create([
                'user_id' => $user->id,
                'voucher_id' => $voucher->id,
                'kode_unik' => $this->generateKodeUnik('NEW'),
                'status' => UserVoucher::STATUS_TERSEDIA,
                'diperoleh_at' => now(),
            ]);
        }

        return $dibuat;
    }

    public function cekDanBerikanVoucherLoyalitas(User $user, Pemesanan $pemesanan): array
    {
        if (! $user->isPemilik() || $pemesanan->user_id !== $user->id || $pemesanan->status !== 'selesai') {
            return [];
        }

        $pembayaranLunas = $pemesanan->pembayaran()->where('status', 'lunas')->exists();
        if (! $pembayaranLunas) {
            return [];
        }

        $jumlahTransaksi = $this->jumlahTransaksiLoyalitas($user);
        if ($jumlahTransaksi <= 0) {
            return [];
        }

        $vouchers = Voucher::where('aktif', true)
            ->where('tipe', Voucher::TIPE_LOYALITAS)
            ->get()
            ->filter(fn (Voucher $v): bool => $v->isTersediaUntukDipakai());

        $dibuat = [];

        foreach ($vouchers as $voucher) {
            $target = max(1, (int) ($voucher->syarat_jumlah_transaksi ?? 3));

            if ($voucher->berulang) {
                if ($jumlahTransaksi % $target !== 0) {
                    continue;
                }
            } else {
                if ($jumlahTransaksi < $target) {
                    continue;
                }

                $sudahPernahDapat = UserVoucher::where('user_id', $user->id)
                    ->where('voucher_id', $voucher->id)
                    ->exists();

                if ($sudahPernahDapat) {
                    continue;
                }
            }

            $sudahDariPemesananIni = UserVoucher::where('user_id', $user->id)
                ->where('voucher_id', $voucher->id)
                ->where('pemesanan_sumber_id', $pemesanan->id)
                ->exists();

            if ($sudahDariPemesananIni) {
                continue;
            }

            $dibuat[] = UserVoucher::create([
                'user_id' => $user->id,
                'voucher_id' => $voucher->id,
                'kode_unik' => $this->generateKodeUnik('3X'),
                'pemesanan_sumber_id' => $pemesanan->id,
                'status' => UserVoucher::STATUS_TERSEDIA,
                'diperoleh_at' => now(),
            ]);
        }

        return $dibuat;
    }

    public function ringkasanLoyalitas(User $user): array
    {
        $jumlahTransaksi = $this->jumlahTransaksiLoyalitas($user);
        $voucherLoyal = Voucher::where('aktif', true)
            ->where('tipe', Voucher::TIPE_LOYALITAS)
            ->orderBy('syarat_jumlah_transaksi')
            ->first();

        $target = max(1, (int) ($voucherLoyal?->syarat_jumlah_transaksi ?? 3));
        $progres = $jumlahTransaksi % $target;

        if ($jumlahTransaksi > 0 && $progres === 0) {
            $progresDisplay = $target;
            $sisa = $target;
        } else {
            $progresDisplay = $progres;
            $sisa = $target - $progres;
        }

        return [
            'voucher' => $voucherLoyal,
            'jumlah_transaksi' => $jumlahTransaksi,
            'target' => $target,
            'progres' => $progresDisplay,
            'sisa' => $sisa,
            'persen' => (int) min(100, round(($progresDisplay / $target) * 100)),
        ];
    }

    public function jumlahDipakaiUser(User $user, Voucher $voucher): int
    {
        return Pembayaran::where('voucher_id', $voucher->id)
            ->whereNull('voucher_dikembalikan_at')
            ->where('status', '!=', 'ditolak')
            ->whereHas('pemesanan', fn ($q) => $q->where('user_id', $user->id))
            ->count();
    }

    public function hitungDiskon(Voucher $voucher, int $nominalAwal): int
    {
        if ($nominalAwal <= 0) {
            return 0;
        }

        $diskon = (int) floor(($nominalAwal * $voucher->diskon_persen) / 100);

        if ($voucher->maksimal_diskon !== null) {
            $diskon = min($diskon, $voucher->maksimal_diskon);
        }

        return max(0, min($diskon, $nominalAwal));
    }

    public function redeemKode(User $user, string $kodeInput): array
    {
        $kode = Str::upper(trim($kodeInput));

        if ($kode === '') {
            throw new RuntimeException('Masukkan kode voucher terlebih dahulu.');
        }

        $userVoucher = UserVoucher::with('voucher')
            ->where('kode_unik', $kode)
            ->first();

        if ($userVoucher) {
            if ($userVoucher->user_id !== $user->id) {
                throw new RuntimeException('Kode voucher pribadi ini bukan milik akun Anda.');
            }

            if ($userVoucher->status === UserVoucher::STATUS_TERPAKAI) {
                throw new RuntimeException('Voucher dengan kode ini sudah pernah digunakan.');
            }

            if ($userVoucher->status === UserVoucher::STATUS_KEDALUWARSA || ! $userVoucher->voucher?->isTersediaUntukDipakai()) {
                throw new RuntimeException('Voucher ini sudah kedaluwarsa atau tidak lagi aktif.');
            }

            return [
                'tipe' => 'wallet',
                'user_voucher' => $userVoucher,
                'voucher' => $userVoucher->voucher,
                'pesan' => "Voucher {$userVoucher->voucher->nama} sudah ada di dompet Anda dan siap dipilih saat pembayaran.",
            ];
        }

        $voucher = Voucher::where('kode', $kode)->first();

        if (! $voucher) {
            throw new RuntimeException('Kode voucher tidak ditemukan.');
        }

        $this->pastikanVoucherDasarAktif($voucher);

        if ($voucher->tipe === Voucher::TIPE_METODE_PEMBAYARAN) {
            $metodeLabel = implode(', ', $voucher->metode_labels);

            return [
                'tipe' => 'promo_metode',
                'user_voucher' => null,
                'voucher' => $voucher,
                'pesan' => "Kode promo {$voucher->kode} aktif! Gunakan langsung di modal pembayaran saat memilih metode {$metodeLabel} untuk diskon {$voucher->diskon_persen}%.",
            ];
        }

        if ($voucher->tipe === Voucher::TIPE_PENGGUNA_BARU) {
            if ($this->sudahPernahTransaksiUntukPenggunaBaru($user)) {
                throw new RuntimeException('Voucher pengguna baru hanya berlaku untuk akun yang belum pernah melakukan transaksi pelayanan.');
            }

            $existing = UserVoucher::where('user_id', $user->id)
                ->where('voucher_id', $voucher->id)
                ->first();

            if ($existing) {
                if ($existing->status === UserVoucher::STATUS_TERPAKAI) {
                    throw new RuntimeException('Anda sudah pernah menggunakan voucher pengguna baru ini.');
                }

                return [
                    'tipe' => 'wallet',
                    'user_voucher' => $existing,
                    'voucher' => $voucher,
                    'pesan' => "Voucher {$voucher->nama} sudah tersedia di dompet Anda dengan kode {$existing->kode_unik}.",
                ];
            }

            $baru = UserVoucher::create([
                'user_id' => $user->id,
                'voucher_id' => $voucher->id,
                'kode_unik' => $this->generateKodeUnik('NEW'),
                'status' => UserVoucher::STATUS_TERSEDIA,
                'diperoleh_at' => now(),
            ]);

            return [
                'tipe' => 'wallet',
                'user_voucher' => $baru,
                'voucher' => $voucher,
                'pesan' => "Voucher {$voucher->nama} berhasil di-redeem! Siap digunakan saat pembayaran.",
            ];
        }

        if ($voucher->tipe === Voucher::TIPE_LOYALITAS) {
            $target = max(1, (int) ($voucher->syarat_jumlah_transaksi ?? 3));
            $jumlahTransaksi = $this->jumlahTransaksiLoyalitas($user);

            if ($jumlahTransaksi < $target) {
                throw new RuntimeException("Voucher ini membutuhkan {$target}x transaksi pelayanan selesai dan lunas. Progres Anda: {$jumlahTransaksi}/{$target}.");
            }

            $tersedia = UserVoucher::where('user_id', $user->id)
                ->where('voucher_id', $voucher->id)
                ->where('status', UserVoucher::STATUS_TERSEDIA)
                ->first();

            if ($tersedia) {
                return [
                    'tipe' => 'wallet',
                    'user_voucher' => $tersedia,
                    'voucher' => $voucher,
                    'pesan' => "Voucher {$voucher->nama} sudah tersedia di dompet Anda dengan kode {$tersedia->kode_unik}.",
                ];
            }

            $totalDimiliki = UserVoucher::where('user_id', $user->id)
                ->where('voucher_id', $voucher->id)
                ->count();

            $hakMaksimal = $voucher->berulang ? intdiv($jumlahTransaksi, $target) : 1;

            if ($totalDimiliki >= $hakMaksimal) {
                if (! $voucher->berulang) {
                    throw new RuntimeException('Anda sudah pernah mengklaim dan menggunakan voucher loyalitas ini.');
                }

                $sisaLagi = $target - ($jumlahTransaksi % $target);
                throw new RuntimeException("Semua jatah voucher loyalitas Anda sudah diklaim. Selesaikan {$sisaLagi} transaksi lagi untuk mendapatkan voucher berikutnya.");
            }

            $baru = UserVoucher::create([
                'user_id' => $user->id,
                'voucher_id' => $voucher->id,
                'kode_unik' => $this->generateKodeUnik('3X'),
                'status' => UserVoucher::STATUS_TERSEDIA,
                'diperoleh_at' => now(),
            ]);

            return [
                'tipe' => 'wallet',
                'user_voucher' => $baru,
                'voucher' => $voucher,
                'pesan' => "Voucher {$voucher->nama} berhasil di-redeem ke dompet Anda!",
            ];
        }

        $existingUmum = UserVoucher::where('user_id', $user->id)
            ->where('voucher_id', $voucher->id)
            ->first();

        if ($existingUmum) {
            if ($existingUmum->status === UserVoucher::STATUS_TERPAKAI) {
                throw new RuntimeException('Anda sudah pernah menggunakan kode voucher ini.');
            }

            return [
                'tipe' => 'wallet',
                'user_voucher' => $existingUmum,
                'voucher' => $voucher,
                'pesan' => "Voucher {$voucher->nama} sudah tersedia di dompet Anda dengan kode {$existingUmum->kode_unik}.",
            ];
        }

        $baru = UserVoucher::create([
            'user_id' => $user->id,
            'voucher_id' => $voucher->id,
            'kode_unik' => $this->generateKodeUnik('PRM'),
            'status' => UserVoucher::STATUS_TERSEDIA,
            'diperoleh_at' => now(),
        ]);

        return [
            'tipe' => 'wallet',
            'user_voucher' => $baru,
            'voucher' => $voucher,
            'pesan' => "Voucher {$voucher->nama} berhasil di-redeem ke dompet Anda!",
        ];
    }

    public function daftarOpsiModalPembayaran(User $user): array
    {
        $opsi = [];
        $walletVoucherIds = [];

        $walletItems = UserVoucher::with('voucher')
            ->where('user_id', $user->id)
            ->where('status', UserVoucher::STATUS_TERSEDIA)
            ->latest('id')
            ->get();

        foreach ($walletItems as $uv) {
            $v = $uv->voucher;
            if (! $v || ! $v->isTersediaUntukDipakai()) {
                continue;
            }

            if ($v->tipe === Voucher::TIPE_PENGGUNA_BARU && $this->sudahPernahTransaksiUntukPenggunaBaru($user)) {
                continue;
            }

            $dipakaiUser = $this->jumlahDipakaiUser($user, $v);
            if ($v->maksimal_pakai_per_user !== null && $dipakaiUser >= $v->maksimal_pakai_per_user) {
                continue;
            }

            $walletVoucherIds[] = $v->id;
            $opsi[] = [
                'user_voucher_id' => $uv->id,
                'voucher_id' => $v->id,
                'kode' => $uv->kode_unik,
                'kode_master' => $v->kode,
                'nama' => $v->nama,
                'tipe' => $v->tipe,
                'tipe_label' => $v->tipe_label,
                'diskon_persen' => $v->diskon_persen,
                'maksimal_diskon' => $v->maksimal_diskon,
                'minimal_transaksi' => $v->minimal_transaksi,
                'maksimal_pakai_per_user' => $v->maksimal_pakai_per_user,
                'sisa_pakai_user' => $v->maksimal_pakai_per_user !== null ? max(0, $v->maksimal_pakai_per_user - $dipakaiUser) : null,
                'syarat_metode_pembayaran' => $v->syarat_metode_pembayaran ?? [],
                'metode_labels' => $v->metode_labels,
            ];
        }

        $promoLangsung = Voucher::where('aktif', true)
            ->whereIn('tipe', [
                Voucher::TIPE_METODE_PEMBAYARAN,
                Voucher::TIPE_PENGGUNA_BARU,
                Voucher::TIPE_UMUM,
            ])
            ->orderByDesc('diskon_persen')
            ->get();

        $sudahTransaksiBaru = null;
        $terpakaiVoucherIds = UserVoucher::where('user_id', $user->id)
            ->where('status', UserVoucher::STATUS_TERPAKAI)
            ->pluck('voucher_id')
            ->all();

        foreach ($promoLangsung as $v) {
            if (! $v->isTersediaUntukDipakai()) {
                continue;
            }

            if (in_array($v->id, $walletVoucherIds, true)) {
                continue;
            }

            $dipakaiUser = $this->jumlahDipakaiUser($user, $v);
            if ($v->maksimal_pakai_per_user !== null && $dipakaiUser >= $v->maksimal_pakai_per_user) {
                continue;
            }

            if ($v->tipe === Voucher::TIPE_PENGGUNA_BARU) {
                $sudahTransaksiBaru ??= $this->sudahPernahTransaksiUntukPenggunaBaru($user);
                if ($sudahTransaksiBaru || in_array($v->id, $terpakaiVoucherIds, true)) {
                    continue;
                }
            }

            if ($v->tipe === Voucher::TIPE_UMUM && $v->maksimal_pakai_per_user === null && in_array($v->id, $terpakaiVoucherIds, true)) {
                continue;
            }

            $opsi[] = [
                'user_voucher_id' => null,
                'voucher_id' => $v->id,
                'kode' => $v->kode,
                'kode_master' => $v->kode,
                'nama' => $v->nama,
                'tipe' => $v->tipe,
                'tipe_label' => $v->tipe_label,
                'diskon_persen' => $v->diskon_persen,
                'maksimal_diskon' => $v->maksimal_diskon,
                'minimal_transaksi' => $v->minimal_transaksi,
                'maksimal_pakai_per_user' => $v->maksimal_pakai_per_user,
                'sisa_pakai_user' => $v->maksimal_pakai_per_user !== null ? max(0, $v->maksimal_pakai_per_user - $dipakaiUser) : null,
                'syarat_metode_pembayaran' => $v->syarat_metode_pembayaran ?? [],
                'metode_labels' => $v->metode_labels,
            ];
        }

        return $opsi;
    }

    public function promoMetodeAktif(): Collection
    {
        return Voucher::where('aktif', true)
            ->whereIn('tipe', [Voucher::TIPE_METODE_PEMBAYARAN, Voucher::TIPE_UMUM])
            ->orderByDesc('diskon_persen')
            ->get()
            ->filter(fn (Voucher $v): bool => $v->isTersediaUntukDipakai())
            ->values();
    }

    public function validasiDanHitung(
        User $user,
        Pemesanan $pemesanan,
        ?string $metode,
        ?string $kodeVoucher = null,
        ?int $userVoucherId = null,
        bool $lockForUpdate = false
    ): array {
        $nominalAwal = (int) $pemesanan->pemesananLayanan()->sum('biaya');
        $kodeInput = $kodeVoucher !== null ? Str::upper(trim($kodeVoucher)) : '';

        if ($userVoucherId === null && $kodeInput === '') {
            return [
                'voucher' => null,
                'user_voucher' => null,
                'kode_voucher' => null,
                'nominal_awal' => $nominalAwal,
                'nominal_diskon' => 0,
                'nominal_akhir' => $nominalAwal,
            ];
        }

        if ($nominalAwal <= 0) {
            throw new RuntimeException('Voucher tidak dapat digunakan untuk pemesanan gratis (Rp 0).');
        }

        $userVoucher = null;
        $voucher = null;

        if ($userVoucherId !== null) {
            $uvQuery = UserVoucher::where('id', $userVoucherId)->where('user_id', $user->id);
            if ($lockForUpdate) {
                $uvQuery->lockForUpdate();
            }
            $userVoucher = $uvQuery->first();

            if (! $userVoucher) {
                throw new RuntimeException('Voucher yang dipilih tidak ditemukan pada akun Anda.');
            }

            if ($userVoucher->status !== UserVoucher::STATUS_TERSEDIA) {
                throw new RuntimeException('Voucher yang dipilih sudah digunakan atau tidak lagi tersedia.');
            }

            $vQuery = Voucher::where('id', $userVoucher->voucher_id);
            if ($lockForUpdate) {
                $vQuery->lockForUpdate();
            }
            $voucher = $vQuery->first();
        } else {
            $uvQuery = UserVoucher::where('user_id', $user->id)->where('kode_unik', $kodeInput);
            if ($lockForUpdate) {
                $uvQuery->lockForUpdate();
            }
            $userVoucher = $uvQuery->first();

            if ($userVoucher) {
                if ($userVoucher->status !== UserVoucher::STATUS_TERSEDIA) {
                    throw new RuntimeException('Kode voucher ini sudah pernah dipakai atau kedaluwarsa.');
                }

                $vQuery = Voucher::where('id', $userVoucher->voucher_id);
                if ($lockForUpdate) {
                    $vQuery->lockForUpdate();
                }
                $voucher = $vQuery->first();
            } else {
                $vQuery = Voucher::where('kode', $kodeInput);
                if ($lockForUpdate) {
                    $vQuery->lockForUpdate();
                }
                $voucher = $vQuery->first();

                if (! $voucher) {
                    throw new RuntimeException('Kode voucher tidak ditemukan.');
                }

                $uvMilikUserQuery = UserVoucher::where('user_id', $user->id)
                    ->where('voucher_id', $voucher->id)
                    ->where('status', UserVoucher::STATUS_TERSEDIA);
                if ($lockForUpdate) {
                    $uvMilikUserQuery->lockForUpdate();
                }
                $userVoucher = $uvMilikUserQuery->first();
            }
        }

        if (! $voucher) {
            throw new RuntimeException('Data voucher tidak valid.');
        }

        $this->pastikanVoucherDasarAktif($voucher);

        if ($voucher->maksimal_pakai_per_user !== null) {
            $dipakaiUser = $this->jumlahDipakaiUser($user, $voucher);
            if ($dipakaiUser >= $voucher->maksimal_pakai_per_user) {
                throw new RuntimeException(
                    "Batas pemakaian voucher {$voucher->kode} sudah tercapai (maksimal {$voucher->maksimal_pakai_per_user}x per akun)."
                );
            }
        }

        if ($nominalAwal < $voucher->minimal_transaksi) {
            $minLabel = 'Rp '.number_format($voucher->minimal_transaksi, 0, ',', '.');
            throw new RuntimeException("Minimal total layanan untuk voucher {$voucher->kode} adalah {$minLabel}.");
        }

        if ($voucher->tipe === Voucher::TIPE_PENGGUNA_BARU) {
            if ($this->sudahPernahTransaksiUntukPenggunaBaru($user, $pemesanan->id)) {
                throw new RuntimeException('Voucher pengguna baru hanya berlaku untuk transaksi berbayar pertama Anda.');
            }

            $sudahDipakaiVoucherIni = UserVoucher::where('user_id', $user->id)
                ->where('voucher_id', $voucher->id)
                ->where('status', UserVoucher::STATUS_TERPAKAI)
                ->exists();

            if ($sudahDipakaiVoucherIni) {
                throw new RuntimeException('Anda sudah pernah menggunakan voucher pengguna baru ini.');
            }
        } elseif ($voucher->tipe === Voucher::TIPE_LOYALITAS) {
            if (! $userVoucher) {
                $target = max(1, (int) ($voucher->syarat_jumlah_transaksi ?? 3));
                $jumlahTransaksi = $this->jumlahTransaksiLoyalitas($user);
                if ($jumlahTransaksi < $target) {
                    throw new RuntimeException("Voucher {$voucher->kode} hanya untuk pelanggan yang telah menyelesaikan minimal {$target}x transaksi pelayanan.");
                }

                $totalDimiliki = UserVoucher::where('user_id', $user->id)
                    ->where('voucher_id', $voucher->id)
                    ->count();
                $hakMaksimal = $voucher->berulang ? intdiv($jumlahTransaksi, $target) : 1;

                if ($totalDimiliki >= $hakMaksimal) {
                    throw new RuntimeException('Anda belum memiliki jatah voucher loyalitas yang tersedia untuk dipakai.');
                }
            }
        } elseif ($voucher->tipe === Voucher::TIPE_UMUM && $voucher->maksimal_pakai_per_user === null) {
            $sudahPakaiUmum = UserVoucher::where('user_id', $user->id)
                ->where('voucher_id', $voucher->id)
                ->where('status', UserVoucher::STATUS_TERPAKAI)
                ->exists();

            if ($sudahPakaiUmum) {
                throw new RuntimeException('Anda sudah pernah menggunakan kode voucher ini.');
            }
        } elseif ($voucher->tipe === Voucher::TIPE_METODE_PEMBAYARAN) {
            $metodeDiizinkan = $voucher->syarat_metode_pembayaran ?? [];
            if (! $metode) {
                throw new RuntimeException('Pilih metode pembayaran terlebih dahulu untuk memakai voucher bank/metode.');
            }

            if (! in_array($metode, $metodeDiizinkan, true)) {
                $labelMetode = implode(', ', $voucher->metode_labels);
                throw new RuntimeException("Voucher {$voucher->kode} hanya berlaku untuk metode pembayaran: {$labelMetode}.");
            }
        }

        $diskon = $this->hitungDiskon($voucher, $nominalAwal);

        return [
            'voucher' => $voucher,
            'user_voucher' => $userVoucher,
            'kode_voucher' => $userVoucher?->kode_unik ?? $voucher->kode,
            'nominal_awal' => $nominalAwal,
            'nominal_diskon' => $diskon,
            'nominal_akhir' => max(0, $nominalAwal - $diskon),
        ];
    }

    public function tandaiTerpakai(
        Voucher $voucher,
        ?UserVoucher $userVoucher,
        Pemesanan $pemesanan,
        User $user
    ): ?UserVoucher {
        $voucher->increment('terpakai');

        if ($userVoucher) {
            $userVoucher->update([
                'status' => UserVoucher::STATUS_TERPAKAI,
                'pemesanan_pakai_id' => $pemesanan->id,
                'dipakai_at' => now(),
            ]);

            return $userVoucher;
        }

        if (in_array($voucher->tipe, [
            Voucher::TIPE_PENGGUNA_BARU,
            Voucher::TIPE_LOYALITAS,
            Voucher::TIPE_UMUM,
        ], true)) {
            $prefix = match ($voucher->tipe) {
                Voucher::TIPE_PENGGUNA_BARU => 'NEW',
                Voucher::TIPE_LOYALITAS => '3X',
                default => 'PRM',
            };

            return UserVoucher::create([
                'user_id' => $user->id,
                'voucher_id' => $voucher->id,
                'kode_unik' => $this->generateKodeUnik($prefix),
                'pemesanan_pakai_id' => $pemesanan->id,
                'status' => UserVoucher::STATUS_TERPAKAI,
                'diperoleh_at' => now(),
                'dipakai_at' => now(),
            ]);
        }

        return null;
    }

    public function kembalikanVoucher(Pembayaran $pembayaran): void
    {
        DB::transaction(function () use ($pembayaran) {
            $locked = Pembayaran::where('id', $pembayaran->id)->lockForUpdate()->first();

            if (! $locked || ! $locked->voucher_id || $locked->voucher_dikembalikan_at !== null) {
                return;
            }

            if ($locked->user_voucher_id) {
                $uv = UserVoucher::where('id', $locked->user_voucher_id)->lockForUpdate()->first();
                if ($uv && $uv->status === UserVoucher::STATUS_TERPAKAI) {
                    $uv->update([
                        'status' => UserVoucher::STATUS_TERSEDIA,
                        'pemesanan_pakai_id' => null,
                        'dipakai_at' => null,
                    ]);
                }
            }

            $voucher = Voucher::where('id', $locked->voucher_id)->lockForUpdate()->first();
            if ($voucher && $voucher->terpakai > 0) {
                $voucher->decrement('terpakai');
            }

            $locked->update([
                'voucher_dikembalikan_at' => now(),
            ]);
        });
    }

    private function pastikanVoucherDasarAktif(Voucher $voucher): void
    {
        if (! $voucher->aktif) {
            throw new RuntimeException('Voucher ini sedang tidak aktif.');
        }

        if (! $voucher->isDalamPeriode()) {
            throw new RuntimeException('Masa berlaku voucher ini belum dimulai atau sudah berakhir.');
        }

        if (! $voucher->masihPunyaKuota()) {
            throw new RuntimeException('Kuota voucher ini sudah habis.');
        }
    }
}
