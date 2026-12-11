<?php

namespace Tests\Feature;

use App\Models\Antrean;
use App\Models\Hewan;
use App\Models\JadwalPelayanan;
use App\Models\Layanan;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\PemesananLayanan;
use App\Models\User;
use App\Models\UserVoucher;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VoucherTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_vouchers_and_non_admin_is_forbidden(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_AKTIF,
        ]);

        $pemilik = User::factory()->create([
            'role' => User::ROLE_PEMILIK,
            'status' => User::STATUS_AKTIF,
        ]);

        $this->get(route('admin.voucher.index'))->assertRedirect(route('login'));
        $this->actingAs($pemilik)->get(route('admin.voucher.index'))->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.voucher.index'))
            ->assertOk()
            ->assertSee('Kelola Voucher');

        $this->actingAs($admin)
            ->post(route('admin.voucher.store'), [
                'kode' => 'baru20',
                'nama' => 'Voucher Pengguna Baru',
                'tipe' => Voucher::TIPE_PENGGUNA_BARU,
                'diskon_persen' => 20,
                'aktif' => '1',
            ])
            ->assertRedirect(route('admin.voucher.index'));

        $this->assertDatabaseHas('vouchers', [
            'kode' => 'BARU20',
            'tipe' => Voucher::TIPE_PENGGUNA_BARU,
            'diskon_persen' => 20,
            'aktif' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.voucher.store'), [
                'kode' => 'bank10',
                'nama' => 'Promo Bank BCA & BNI',
                'tipe' => Voucher::TIPE_METODE_PEMBAYARAN,
                'diskon_persen' => 10,
                'syarat_metode_pembayaran' => ['transfer_bca', 'transfer_bni'],
                'aktif' => '1',
            ])
            ->assertRedirect(route('admin.voucher.index'));

        $bankVoucher = Voucher::where('kode', 'BANK10')->firstOrFail();
        $this->assertSame(['transfer_bca', 'transfer_bni'], $bankVoucher->syarat_metode_pembayaran);

        $this->actingAs($admin)
            ->put(route('admin.voucher.update', $bankVoucher), [
                'kode' => 'BANK10',
                'nama' => 'Promo Bank BCA & BNI Updated',
                'tipe' => Voucher::TIPE_METODE_PEMBAYARAN,
                'diskon_persen' => 15,
                'maksimal_diskon' => 25000,
                'syarat_metode_pembayaran' => ['transfer_bca'],
                'aktif' => '1',
            ])
            ->assertRedirect(route('admin.voucher.index'));

        $bankVoucher->refresh();
        $this->assertSame(15, $bankVoucher->diskon_persen);
        $this->assertSame(25000, $bankVoucher->maksimal_diskon);

        $this->actingAs($admin)
            ->patch(route('admin.voucher.status', $bankVoucher))
            ->assertRedirect();

        $this->assertFalse($bankVoucher->fresh()->aktif);

        $this->actingAs($admin)
            ->delete(route('admin.voucher.destroy', $bankVoucher))
            ->assertRedirect();

        $this->assertDatabaseMissing('vouchers', ['id' => $bankVoucher->id]);
    }

    public function test_admin_validation_requires_specific_fields_per_voucher_type(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_AKTIF,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.voucher.store'), [
                'kode' => 'BANK10',
                'nama' => 'Promo Bank',
                'tipe' => Voucher::TIPE_METODE_PEMBAYARAN,
                'diskon_persen' => 10,
            ])
            ->assertSessionHasErrors('syarat_metode_pembayaran');

        $this->actingAs($admin)
            ->post(route('admin.voucher.store'), [
                'kode' => 'LOYAL20',
                'nama' => 'Promo Loyal',
                'tipe' => Voucher::TIPE_LOYALITAS,
                'diskon_persen' => 20,
            ])
            ->assertSessionHasErrors('syarat_jumlah_transaksi');
    }

    public function test_new_user_receives_voucher_on_approval_and_can_use_it_only_once(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_AKTIF,
        ]);

        $pendingPemilik = User::factory()->create([
            'role' => User::ROLE_PEMILIK,
            'status' => User::STATUS_MENUNGGU,
        ]);

        $voucherBaru = Voucher::create([
            'kode' => 'BARU20',
            'nama' => 'Voucher Pengguna Baru 20%',
            'tipe' => Voucher::TIPE_PENGGUNA_BARU,
            'diskon_persen' => 20,
            'aktif' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.verifikasi.approve', $pendingPemilik))
            ->assertSessionHas('success');

        $pendingPemilik->refresh();

        $userVoucher = UserVoucher::where('user_id', $pendingPemilik->id)
            ->where('voucher_id', $voucherBaru->id)
            ->first();

        $this->assertNotNull($userVoucher);
        $this->assertSame(UserVoucher::STATUS_TERSEDIA, $userVoucher->status);

        [$pemesananPertama] = $this->buatPemesananDenganLayanan($pendingPemilik, 100000);

        $this->actingAs($pendingPemilik)
            ->post(route('pemilik.pemesanan.bayar', $pemesananPertama), [
                'metode' => 'qris',
                'jumlah' => 1000,
                'user_voucher_id' => $userVoucher->id,
            ])
            ->assertRedirect(route('pemilik.pemesanan.index'));

        $this->assertDatabaseHas('pembayaran', [
            'pemesanan_id' => $pemesananPertama->id,
            'voucher_id' => $voucherBaru->id,
            'user_voucher_id' => $userVoucher->id,
            'nominal_awal' => 100000,
            'nominal_diskon' => 20000,
            'jumlah' => 80000,
        ]);

        $this->assertSame(UserVoucher::STATUS_TERPAKAI, $userVoucher->fresh()->status);
        $this->assertSame(1, $voucherBaru->fresh()->terpakai);

        [$pemesananKedua] = $this->buatPemesananDenganLayanan($pendingPemilik, 100000, 2);

        $this->actingAs($pendingPemilik)
            ->post(route('pemilik.pemesanan.bayar', $pemesananKedua), [
                'metode' => 'qris',
                'kode_voucher' => 'BARU20',
            ])
            ->assertSessionHasErrors('pembayaran');
    }

    public function test_loyalty_voucher_is_awarded_automatically_every_three_completed_paid_transactions(): void
    {
        $dokter = User::factory()->create([
            'role' => User::ROLE_DOKTER,
            'status' => User::STATUS_AKTIF,
        ]);

        $pemilik = User::factory()->create([
            'role' => User::ROLE_PEMILIK,
            'status' => User::STATUS_AKTIF,
        ]);

        $voucherLoyal = Voucher::create([
            'kode' => 'LOYAL20',
            'nama' => 'Hadiah 3x Transaksi 20%',
            'tipe' => Voucher::TIPE_LOYALITAS,
            'diskon_persen' => 20,
            'syarat_jumlah_transaksi' => 3,
            'berulang' => true,
            'aktif' => true,
        ]);

        [$pemesananAwal] = $this->buatPemesananDenganLayanan($pemilik, 75000, 10, $dokter);

        $this->actingAs($pemilik)
            ->postJson(route('pemilik.pemesanan.cek-voucher', $pemesananAwal), [
                'metode' => 'qris',
                'kode_voucher' => 'LOYAL20',
            ])
            ->assertStatus(422)
            ->assertJson(['valid' => false]);

        for ($i = 1; $i <= 2; $i++) {
            $this->selesaikanTransaksiLayanan($pemilik, $dokter, 75000, $i);
        }

        $this->assertSame(0, UserVoucher::where('user_id', $pemilik->id)->where('voucher_id', $voucherLoyal->id)->count());

        $this->selesaikanTransaksiLayanan($pemilik, $dokter, 75000, 3);

        $this->assertSame(1, UserVoucher::where('user_id', $pemilik->id)->where('voucher_id', $voucherLoyal->id)->count());

        $this->selesaikanTransaksiLayanan($pemilik, $dokter, 75000, 4);
        $this->selesaikanTransaksiLayanan($pemilik, $dokter, 75000, 5);
        $this->assertSame(1, UserVoucher::where('user_id', $pemilik->id)->where('voucher_id', $voucherLoyal->id)->count());

        $this->selesaikanTransaksiLayanan($pemilik, $dokter, 75000, 6);
        $this->assertSame(2, UserVoucher::where('user_id', $pemilik->id)->where('voucher_id', $voucherLoyal->id)->count());

        $earnedVoucher = UserVoucher::where('user_id', $pemilik->id)
            ->where('voucher_id', $voucherLoyal->id)
            ->where('status', UserVoucher::STATUS_TERSEDIA)
            ->firstOrFail();

        [$pemesananKetujuh] = $this->buatPemesananDenganLayanan($pemilik, 150000, 7, $dokter);

        $this->actingAs($pemilik)
            ->post(route('pemilik.pemesanan.bayar', $pemesananKetujuh), [
                'metode' => 'transfer_mandiri',
                'kode_voucher' => $earnedVoucher->kode_unik,
            ])
            ->assertRedirect(route('pemilik.pemesanan.index'));

        $this->assertDatabaseHas('pembayaran', [
            'pemesanan_id' => $pemesananKetujuh->id,
            'user_voucher_id' => $earnedVoucher->id,
            'nominal_awal' => 150000,
            'nominal_diskon' => 30000,
            'jumlah' => 120000,
        ]);
    }

    public function test_bank_method_voucher_validates_selected_bank_and_caps_max_discount(): void
    {
        $pemilik = User::factory()->create([
            'role' => User::ROLE_PEMILIK,
            'status' => User::STATUS_AKTIF,
        ]);

        $voucherBank = Voucher::create([
            'kode' => 'BANK10',
            'nama' => 'Diskon Bank BCA & BNI 10%',
            'tipe' => Voucher::TIPE_METODE_PEMBAYARAN,
            'diskon_persen' => 10,
            'maksimal_diskon' => 20000,
            'syarat_metode_pembayaran' => ['transfer_bca', 'transfer_bni'],
            'aktif' => true,
        ]);

        [$pemesanan] = $this->buatPemesananDenganLayanan($pemilik, 250000);

        $this->actingAs($pemilik)
            ->postJson(route('pemilik.pemesanan.cek-voucher', $pemesanan), [
                'metode' => 'qris',
                'kode_voucher' => 'BANK10',
            ])
            ->assertStatus(422)
            ->assertJson([
                'valid' => false,
                'nominal_awal' => 250000,
                'nominal_diskon' => 0,
                'nominal_akhir' => 250000,
            ]);

        $this->actingAs($pemilik)
            ->postJson(route('pemilik.pemesanan.cek-voucher', $pemesanan), [
                'metode' => 'transfer_bca',
                'kode_voucher' => 'BANK10',
            ])
            ->assertOk()
            ->assertJson([
                'valid' => true,
                'voucher_kode' => 'BANK10',
                'nominal_awal' => 250000,
                'nominal_diskon' => 20000,
                'nominal_akhir' => 230000,
            ]);

        $this->actingAs($pemilik)
            ->post(route('pemilik.pemesanan.bayar', $pemesanan), [
                'metode' => 'transfer_bni',
                'kode_voucher' => 'BANK10',
                'jumlah' => 500,
            ])
            ->assertRedirect(route('pemilik.pemesanan.index'));

        $this->assertDatabaseHas('pembayaran', [
            'pemesanan_id' => $pemesanan->id,
            'voucher_id' => $voucherBank->id,
            'kode_voucher' => 'BANK10',
            'nominal_awal' => 250000,
            'nominal_diskon' => 20000,
            'jumlah' => 230000,
            'metode' => 'transfer_bni',
        ]);
    }

    public function test_voucher_is_restored_on_rejection_and_cancellation_and_refund_is_capped_to_paid_amount(): void
    {
        Storage::fake('public');

        $kader = User::factory()->create([
            'role' => User::ROLE_KADER,
            'status' => User::STATUS_AKTIF,
        ]);

        $pemilik = User::factory()->create([
            'role' => User::ROLE_PEMILIK,
            'status' => User::STATUS_AKTIF,
        ]);

        $voucherBaru = Voucher::create([
            'kode' => 'BARU20',
            'nama' => 'Voucher Pengguna Baru',
            'tipe' => Voucher::TIPE_PENGGUNA_BARU,
            'diskon_persen' => 20,
            'aktif' => true,
        ]);

        [$pemesanan] = $this->buatPemesananDenganLayanan($pemilik, 100000);

        $this->actingAs($pemilik)
            ->post(route('pemilik.pemesanan.bayar', $pemesanan), [
                'metode' => 'transfer_bca',
                'kode_voucher' => 'BARU20',
            ])
            ->assertRedirect(route('pemilik.pemesanan.index'));

        $userVoucher = UserVoucher::where('user_id', $pemilik->id)->firstOrFail();

        $this->assertSame(UserVoucher::STATUS_TERPAKAI, $userVoucher->fresh()->status);
        $this->assertSame(1, $voucherBaru->fresh()->terpakai);

        $this->actingAs($kader)
            ->patch(route('kader.pembayaran.tolak', $pemesanan), [
                'catatan' => 'Nominal buram',
            ])
            ->assertRedirect(route('kader.pemesanan.index'));

        $this->assertSame(UserVoucher::STATUS_TERSEDIA, $userVoucher->fresh()->status);
        $this->assertSame(0, $voucherBaru->fresh()->terpakai);
        $this->assertNotNull($pemesanan->pembayaran->fresh()->voucher_dikembalikan_at);

        $this->actingAs($pemilik)
            ->post(route('pemilik.pemesanan.bayar', $pemesanan), [
                'metode' => 'transfer_bca',
                'user_voucher_id' => $userVoucher->id,
            ])
            ->assertRedirect(route('pemilik.pemesanan.index'));

        $this->assertSame(UserVoucher::STATUS_TERPAKAI, $userVoucher->fresh()->status);
        $this->assertSame(1, $voucherBaru->fresh()->terpakai);
        $this->assertNull($pemesanan->pembayaran->fresh()->voucher_dikembalikan_at);

        $this->actingAs($pemilik)
            ->patch(route('pemilik.pemesanan.batal', $pemesanan), [
                'refund_tujuan_metode' => 'transfer_bca',
                'refund_nomor_rekening' => '1234567890',
                'refund_atas_nama' => $pemilik->name,
            ])
            ->assertRedirect(route('pemilik.pemesanan.index'));

        $this->assertSame(UserVoucher::STATUS_TERSEDIA, $userVoucher->fresh()->status);
        $this->assertSame(0, $voucherBaru->fresh()->terpakai);

        $this->actingAs($kader)
            ->patch(route('kader.pembayaran.refund', $pemesanan), [
                'refund_jumlah' => 100000,
                'refund_metode' => 'transfer_bca',
                'refund_nomor_rekening' => '1234567890',
                'refund_atas_nama' => $pemilik->name,
                'refund_tanggal' => now()->toDateString(),
                'refund_bukti' => UploadedFile::fake()->image('refund.jpg'),
            ])
            ->assertSessionHasErrors('pembayaran');

        $this->actingAs($kader)
            ->patch(route('kader.pembayaran.refund', $pemesanan), [
                'refund_jumlah' => 80000,
                'refund_metode' => 'transfer_bca',
                'refund_nomor_rekening' => '1234567890',
                'refund_atas_nama' => $pemilik->name,
                'refund_tanggal' => now()->toDateString(),
                'refund_bukti' => UploadedFile::fake()->image('refund.jpg'),
            ])
            ->assertRedirect(route('kader.pembayaran.refund.cetak', $pemesanan));

        $this->assertSame(0, $voucherBaru->fresh()->terpakai);
    }

    public function test_pemilik_voucher_page_is_removed_and_default_vouchers_appear_in_payment_modal(): void
    {
        $this->seed(\Database\Seeders\VoucherSeeder::class);

        $pemilik = User::factory()->create([
            'role' => User::ROLE_PEMILIK,
            'status' => User::STATUS_AKTIF,
        ]);

        $this->actingAs($pemilik)
            ->get('/pemilik/voucher')
            ->assertNotFound();

        $this->actingAs($pemilik)
            ->get(route('pemilik.dashboard'))
            ->assertOk()
            ->assertDontSee('Voucher &amp; Promo', false);

        [$pemesanan] = $this->buatPemesananDenganLayanan($pemilik, 100000);

        $this->actingAs($pemilik)
            ->get(route('pemilik.pemesanan.index'))
            ->assertOk()
            ->assertSee('BARU20')
            ->assertSee('BRI20');

        $this->actingAs($pemilik)
            ->postJson(route('pemilik.pemesanan.cek-voucher', $pemesanan), [
                'metode' => 'transfer_bri',
                'kode_voucher' => 'BRI20',
            ])
            ->assertOk()
            ->assertJson([
                'valid' => true,
                'voucher_kode' => 'BRI20',
                'diskon_persen' => 20,
                'nominal_awal' => 100000,
                'nominal_diskon' => 20000,
                'nominal_akhir' => 80000,
            ]);
    }

    public function test_voucher_cannot_be_deleted_once_used_and_free_booking_rejects_voucher(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_AKTIF,
        ]);

        $pemilik = User::factory()->create([
            'role' => User::ROLE_PEMILIK,
            'status' => User::STATUS_AKTIF,
        ]);

        $voucherBank = Voucher::create([
            'kode' => 'BANK10',
            'nama' => 'Diskon Bank BCA 10%',
            'tipe' => Voucher::TIPE_METODE_PEMBAYARAN,
            'diskon_persen' => 10,
            'syarat_metode_pembayaran' => ['transfer_bca'],
            'aktif' => true,
        ]);

        [$pemesananGratis] = $this->buatPemesananDenganLayanan($pemilik, 0, 1);

        $this->actingAs($pemilik)
            ->postJson(route('pemilik.pemesanan.cek-voucher', $pemesananGratis), [
                'metode' => 'transfer_bca',
                'kode_voucher' => 'BANK10',
            ])
            ->assertStatus(422)
            ->assertJson(['valid' => false]);

        [$pemesananBayar] = $this->buatPemesananDenganLayanan($pemilik, 80000, 2);

        $this->actingAs($pemilik)
            ->post(route('pemilik.pemesanan.bayar', $pemesananBayar), [
                'metode' => 'transfer_bca',
                'kode_voucher' => 'BANK10',
            ])
            ->assertRedirect(route('pemilik.pemesanan.index'));

        $this->actingAs($admin)
            ->delete(route('admin.voucher.destroy', $voucherBank))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('vouchers', ['id' => $voucherBank->id]);
    }

    public function test_admin_can_configure_per_user_usage_limit_for_vouchers(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_AKTIF,
        ]);

        $kader = User::factory()->create([
            'role' => User::ROLE_KADER,
            'status' => User::STATUS_AKTIF,
        ]);

        $pemilikA = User::factory()->create([
            'role' => User::ROLE_PEMILIK,
            'status' => User::STATUS_AKTIF,
        ]);

        $pemilikB = User::factory()->create([
            'role' => User::ROLE_PEMILIK,
            'status' => User::STATUS_AKTIF,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.voucher.store'), [
                'kode' => 'HEMAT3X',
                'nama' => 'Promo Umum Maks 3x Per Akun',
                'tipe' => Voucher::TIPE_UMUM,
                'diskon_persen' => 15,
                'maksimal_pakai_per_user' => 3,
                'aktif' => '1',
            ])
            ->assertRedirect(route('admin.voucher.index'));

        $voucher = Voucher::where('kode', 'HEMAT3X')->firstOrFail();
        $this->assertSame(3, $voucher->maksimal_pakai_per_user);

        for ($i = 1; $i <= 3; $i++) {
            [$pemesanan] = $this->buatPemesananDenganLayanan($pemilikA, 100000, $i);
            $this->actingAs($pemilikA)
                ->post(route('pemilik.pemesanan.bayar', $pemesanan), [
                    'metode' => 'qris',
                    'kode_voucher' => 'HEMAT3X',
                ])
                ->assertRedirect(route('pemilik.pemesanan.index'));
        }

        [$pemesananKeempat] = $this->buatPemesananDenganLayanan($pemilikA, 100000, 4);

        $this->actingAs($pemilikA)
            ->postJson(route('pemilik.pemesanan.cek-voucher', $pemesananKeempat), [
                'metode' => 'qris',
                'kode_voucher' => 'HEMAT3X',
            ])
            ->assertStatus(422)
            ->assertJson(['valid' => false]);

        $this->actingAs($pemilikA)
            ->post(route('pemilik.pemesanan.bayar', $pemesananKeempat), [
                'metode' => 'qris',
                'kode_voucher' => 'HEMAT3X',
            ])
            ->assertSessionHasErrors('pembayaran');

        // Akun pemilik lain tetap bisa memakai jatah 3x miliknya.
        [$pemesananB] = $this->buatPemesananDenganLayanan($pemilikB, 100000, 5);
        $this->actingAs($pemilikB)
            ->post(route('pemilik.pemesanan.bayar', $pemesananB), [
                'metode' => 'qris',
                'kode_voucher' => 'HEMAT3X',
            ])
            ->assertRedirect(route('pemilik.pemesanan.index'));

        // Jika transaksi ke-3 pemilikA ditolak kader, jatah ke-3 kembali bisa dipakai.
        $pemesananKetiga = Pemesanan::where('user_id', $pemilikA->id)->orderByDesc('id')->skip(1)->firstOrFail();
        $this->actingAs($kader)
            ->patch(route('kader.pembayaran.tolak', $pemesananKetiga), [
                'catatan' => 'Bukti kurang jelas',
            ])
            ->assertRedirect(route('kader.pemesanan.index'));

        $this->actingAs($pemilikA)
            ->post(route('pemilik.pemesanan.bayar', $pemesananKeempat), [
                'metode' => 'qris',
                'kode_voucher' => 'HEMAT3X',
            ])
            ->assertRedirect(route('pemilik.pemesanan.index'));
    }

    private function buatPemesananDenganLayanan(User $pemilik, int $biaya, int $dayOffset = 1, ?User $dokter = null): array
    {
        $dokter ??= User::factory()->create([
            'role' => User::ROLE_DOKTER,
            'status' => User::STATUS_AKTIF,
        ]);

        $hewan = Hewan::create([
            'user_id' => $pemilik->id,
            'nama' => 'Hewan '.$dayOffset,
            'jenis' => 'Kucing',
            'jenis_kelamin' => 'jantan',
        ]);

        $jadwal = JadwalPelayanan::create([
            'dokter_id' => $dokter->id,
            'tanggal' => now()->addDays($dayOffset)->toDateString(),
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '12:00:00',
            'kuota' => 10,
            'status' => 'tersedia',
        ]);

        $layanan = Layanan::create([
            'nama' => 'Layanan '.$dayOffset.' '.uniqid(),
            'biaya' => $biaya,
            'durasi_menit' => 30,
            'aktif' => true,
        ]);
        $layanan->dokter()->sync([$dokter->id]);

        $pemesanan = Pemesanan::create([
            'user_id' => $pemilik->id,
            'hewan_id' => $hewan->id,
            'jadwal_pelayanan_id' => $jadwal->id,
            'status' => 'menunggu',
        ]);

        PemesananLayanan::create([
            'pemesanan_id' => $pemesanan->id,
            'layanan_id' => $layanan->id,
            'dokter_id' => $dokter->id,
            'biaya' => $biaya,
        ]);

        return [$pemesanan, $dokter, $layanan];
    }

    private function selesaikanTransaksiLayanan(User $pemilik, User $dokter, int $biaya, int $dayOffset): Pemesanan
    {
        [$pemesanan] = $this->buatPemesananDenganLayanan($pemilik, $biaya, $dayOffset, $dokter);

        Pembayaran::create([
            'pemesanan_id' => $pemesanan->id,
            'nominal_awal' => $biaya,
            'nominal_diskon' => 0,
            'jumlah' => $biaya,
            'metode' => 'qris',
            'status' => 'lunas',
            'dibayar_at' => now(),
        ]);

        $pemesanan->update(['status' => 'dikonfirmasi']);

        $antrean = Antrean::create([
            'pemesanan_id' => $pemesanan->id,
            'dokter_id' => $dokter->id,
            'tanggal' => $pemesanan->jadwalPelayanan->tanggal,
            'nomor_antrean' => 'D'.$dokter->id.'-'.str_pad((string) $dayOffset, 3, '0', STR_PAD_LEFT),
            'status' => 'menunggu',
        ]);

        $this->actingAs($dokter)
            ->post(route('dokter.pemeriksaan.simpan', $antrean), [
                'keluhan' => 'Cek rutin',
                'hasil_pemeriksaan' => 'Sehat',
                'tindakan' => 'Vaksin',
            ])
            ->assertRedirect(route('dokter.pemeriksaan.index'));

        return $pemesanan->fresh();
    }
}
