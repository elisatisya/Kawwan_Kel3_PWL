<?php

namespace Database\Seeders;

use App\Models\Voucher;
use Illuminate\Database\Seeder;

class VoucherSeeder extends Seeder
{
    public function run(): void
    {
        $vouchers = [
            [
                'kode' => 'BARU20',
                'nama' => 'Voucher Pengguna Baru 20%',
                'deskripsi' => 'Diskon 20% untuk transaksi pelayanan berbayar pertama pemilik hewan baru.',
                'tipe' => Voucher::TIPE_PENGGUNA_BARU,
                'diskon_persen' => 20,
                'maksimal_diskon' => null,
                'minimal_transaksi' => 0,
                'syarat_jumlah_transaksi' => null,
                'berulang' => false,
                'syarat_metode_pembayaran' => null,
                'kuota' => null,
                'aktif' => true,
            ],
            [
                'kode' => 'LOYAL20',
                'nama' => 'Voucher Loyalitas 3x Transaksi 20%',
                'deskripsi' => 'Hadiah otomatis diskon 20% setelah menyelesaikan setiap 3 kali transaksi pelayanan.',
                'tipe' => Voucher::TIPE_LOYALITAS,
                'diskon_persen' => 20,
                'maksimal_diskon' => null,
                'minimal_transaksi' => 0,
                'syarat_jumlah_transaksi' => 3,
                'berulang' => true,
                'syarat_metode_pembayaran' => null,
                'kuota' => null,
                'aktif' => true,
            ],
            [
                'kode' => 'BANK10',
                'nama' => 'Promo Transfer Bank BCA & BNI 10%',
                'deskripsi' => 'Diskon 10% khusus pembayaran melalui Transfer BCA atau Transfer BNI.',
                'tipe' => Voucher::TIPE_METODE_PEMBAYARAN,
                'diskon_persen' => 10,
                'maksimal_diskon' => null,
                'minimal_transaksi' => 0,
                'syarat_jumlah_transaksi' => null,
                'berulang' => true,
                'syarat_metode_pembayaran' => ['transfer_bca', 'transfer_bni'],
                'kuota' => null,
                'aktif' => true,
            ],
        ];

        foreach ($vouchers as $data) {
            Voucher::firstOrCreate(
                ['kode' => $data['kode']],
                $data
            );
        }
    }
}
