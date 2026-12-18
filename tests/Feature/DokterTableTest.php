<?php

namespace Tests\Feature;

use App\Models\Antrean;
use App\Models\Dokter;
use App\Models\Hewan;
use App\Models\JadwalPelayanan;
use App\Models\Pemesanan;
use App\Models\Spesialis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DokterTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creating_and_updating_doctor_syncs_dokter_table(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_AKTIF,
        ]);

        $spesialis = Spesialis::firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.pengguna.store'), [
                'name' => 'drh. Ibnu Dokter',
                'email' => 'ibnu.dokter@example.test',
                'nomor_telepon' => '081234567890',
                'role' => User::ROLE_DOKTER,
                'spesialis_id' => $spesialis->id,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertRedirect();

        $dokterUser = User::where('email', 'ibnu.dokter@example.test')->firstOrFail();
        $dokterProfil = Dokter::where('user_id', $dokterUser->id)->first();

        $this->assertNotNull($dokterProfil);
        $this->assertSame($spesialis->id, $dokterProfil->spesialis_id);
        $this->assertSame(0, $dokterProfil->jumlah_pasien_ditangani);

        // Ubah role menjadi kader -> data di tabel dokter ikut terhapus
        $this->actingAs($admin)
            ->patch(route('admin.pengguna.role', $dokterUser), [
                'role' => User::ROLE_KADER,
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('dokter', ['user_id' => $dokterUser->id]);

        // Kembalikan role menjadi dokter_hewan -> data di tabel dokter dibuat kembali
        $this->actingAs($admin)
            ->patch(route('admin.pengguna.role', $dokterUser), [
                'role' => User::ROLE_DOKTER,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('dokter', ['user_id' => $dokterUser->id]);
    }

    public function test_completing_pemeriksaan_updates_jumlah_pasien_ditangani_and_shows_on_profil(): void
    {
        $dokterUser = User::factory()->create([
            'role' => User::ROLE_DOKTER,
            'status' => User::STATUS_AKTIF,
            'gelar_depan' => 'drh.',
        ]);
        $dokterUser->syncDokterProfil();

        $pemilik = User::factory()->create([
            'role' => User::ROLE_PEMILIK,
            'status' => User::STATUS_AKTIF,
        ]);

        $hewan = Hewan::create([
            'user_id' => $pemilik->id,
            'nama' => 'Milo',
            'jenis' => 'Kucing',
            'ras' => 'Persia',
            'umur' => 2,
            'jenis_kelamin' => 'Jantan',
        ]);

        $jadwal = JadwalPelayanan::create([
            'dokter_id' => $dokterUser->id,
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => '08:00',
            'waktu_selesai' => '12:00',
            'kuota' => 10,
            'status' => 'aktif',
        ]);

        $pemesanan = Pemesanan::create([
            'user_id' => $pemilik->id,
            'hewan_id' => $hewan->id,
            'jadwal_pelayanan_id' => $jadwal->id,
            'status' => 'sedang_dilayani',
        ]);

        $antrean = Antrean::create([
            'pemesanan_id' => $pemesanan->id,
            'dokter_id' => $dokterUser->id,
            'tanggal' => now()->toDateString(),
            'nomor_antrean' => 1,
            'status' => 'sedang_dilayani',
        ]);

        $this->actingAs($dokterUser)
            ->post(route('dokter.pemeriksaan.simpan', $antrean), [
                'keluhan' => 'Demam ringan',
                'hasil_pemeriksaan' => 'Infeksi ringan',
                'tindakan' => 'Pemberian vitamin dan obat penurun panas',
                'catatan' => 'Vitamin B Kompleks 1x1',
            ])
            ->assertRedirect(route('dokter.pemeriksaan.index'));

        $this->assertDatabaseHas('dokter', [
            'user_id' => $dokterUser->id,
            'jumlah_pasien_ditangani' => 1,
        ]);

        $this->actingAs($dokterUser)
            ->get(route('dokter.profil'))
            ->assertOk()
            ->assertSee('Pasien Ditangani:')
            ->assertSee('1');
    }
}
