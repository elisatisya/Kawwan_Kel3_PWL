<?php

namespace Tests\Feature;

use App\Models\Antrean;
use App\Models\Hewan;
use App\Models\JadwalPelayanan;
use App\Models\Pembayaran;
use App\Models\Pemesanan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartialsConsistencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_dokter_pages_render_consistent_sidebar_and_topbar_partials(): void
    {
        $dokter = User::factory()->create([
            'name' => 'Budi Santoso',
            'gelar_depan' => 'drh.',
            'gelar_belakang' => 'M.Vet.',
            'role' => User::ROLE_DOKTER,
            'status' => User::STATUS_AKTIF,
        ]);

        $pemilik = User::factory()->create([
            'role' => User::ROLE_PEMILIK,
            'status' => User::STATUS_AKTIF,
        ]);

        $hewan = Hewan::create([
            'user_id' => $pemilik->id,
            'nama' => 'Milo',
            'jenis' => 'Kucing',
            'ras' => 'Persia',
            'jenis_kelamin' => 'jantan',
        ]);

        $jadwal = JadwalPelayanan::create([
            'dokter_id' => $dokter->id,
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => '08:00:00',
            'waktu_selesai' => '12:00:00',
            'kuota' => 10,
            'status' => 'tersedia',
        ]);

        $pemesanan = Pemesanan::create([
            'user_id' => $pemilik->id,
            'hewan_id' => $hewan->id,
            'jadwal_pelayanan_id' => $jadwal->id,
            'status' => 'dikonfirmasi',
        ]);

        $antrean = Antrean::create([
            'pemesanan_id' => $pemesanan->id,
            'dokter_id' => $dokter->id,
            'tanggal' => now()->toDateString(),
            'nomor_antrean' => 'D1-001',
            'status' => 'menunggu',
        ]);

        $pages = [
            ['url' => route('dokter.dashboard'), 'active' => route('dokter.dashboard'), 'title' => 'Dashboard Dokter Hewan'],
            ['url' => route('dokter.jadwal.index'), 'active' => route('dokter.jadwal.index'), 'title' => 'Jadwal Praktik Dokter'],
            ['url' => route('dokter.jadwal.create'), 'active' => route('dokter.jadwal.index'), 'title' => 'Tambah Jadwal'],
            ['url' => route('dokter.pemeriksaan.index'), 'active' => route('dokter.pemeriksaan.index'), 'title' => 'Pemeriksaan Pasien Hewan'],
            ['url' => route('dokter.pemeriksaan.show', $antrean), 'active' => route('dokter.pemeriksaan.index'), 'title' => 'Form Pemeriksaan'],
            ['url' => route('dokter.riwayat.index'), 'active' => route('dokter.riwayat.index'), 'title' => 'Riwayat Pemeriksaan Pasien'],
            ['url' => route('dokter.riwayat.show', $hewan), 'active' => route('dokter.riwayat.index'), 'title' => 'Catatan Pasien'],
            ['url' => route('dokter.profil'), 'active' => route('dokter.profil'), 'title' => 'Profil Dokter Hewan'],
        ];

        foreach ($pages as $page) {
            $response = $this->actingAs($dokter)->get($page['url']);

            $response->assertOk()
                ->assertSee('id="dokterSidebar"', false)
                ->assertSee('id="dokterBackdrop"', false)
                ->assertSee('id="dokterMenuToggle"', false)
                ->assertSee('class="topbar-title-group"', false)
                ->assertSee('Menu Dokter')
                ->assertSeeInOrder([
                    '<nav class="dokter-menu" aria-label="Navigasi dokter">',
                    'Dashboard',
                    'Jadwal Praktik',
                    'Pemeriksaan',
                    'Riwayat Pemeriksaan',
                    'Profil',
                    '</nav>',
                ], false)
                ->assertSee($page['title'])
                ->assertSee('drh. Budi Santoso, M.Vet.')
                ->assertSee('Dokter Hewan')
                ->assertSee("confirmLogout('dokter hewan')", false)
                ->assertSee('href="'.$page['active'].'" class="active"', false);
        }
    }

    public function test_all_kader_pages_render_consistent_sidebar_and_topbar_partials(): void
    {
        $kader = User::factory()->create([
            'name' => 'Siti Aminah',
            'role' => User::ROLE_KADER,
            'status' => User::STATUS_AKTIF,
        ]);

        $dokter = User::factory()->create([
            'role' => User::ROLE_DOKTER,
            'status' => User::STATUS_AKTIF,
        ]);

        $pemilik = User::factory()->create([
            'role' => User::ROLE_PEMILIK,
            'status' => User::STATUS_AKTIF,
        ]);

        $hewan = Hewan::create([
            'user_id' => $pemilik->id,
            'nama' => 'Oyen',
            'jenis' => 'Kucing',
            'ras' => 'Domestik',
            'jenis_kelamin' => 'jantan',
        ]);

        $jadwal = JadwalPelayanan::create([
            'dokter_id' => $dokter->id,
            'tanggal' => now()->toDateString(),
            'waktu_mulai' => '09:00:00',
            'waktu_selesai' => '15:00:00',
            'kuota' => 10,
            'status' => 'tersedia',
        ]);

        $pemesanan = Pemesanan::create([
            'user_id' => $pemilik->id,
            'hewan_id' => $hewan->id,
            'jadwal_pelayanan_id' => $jadwal->id,
            'status' => 'menunggu',
        ]);

        Pembayaran::create([
            'pemesanan_id' => $pemesanan->id,
            'jumlah' => 75000,
            'metode' => 'qris',
            'status' => 'menunggu_verifikasi',
        ]);

        $pages = [
            ['url' => route('kader.dashboard'), 'active' => route('kader.dashboard'), 'title' => 'Dashboard Kader Puskesmas'],
            ['url' => route('kader.jadwal.index'), 'active' => route('kader.jadwal.index'), 'title' => 'Jadwal Praktik Dokter'],
            ['url' => route('kader.pemesanan.index'), 'active' => route('kader.pemesanan.index'), 'title' => 'Pemesanan Pelayanan Hewan'],
            ['url' => route('kader.pemesanan.create'), 'active' => route('kader.pemesanan.index'), 'title' => 'Daftarkan Booking'],
            ['url' => route('kader.pembayaran.show', $pemesanan), 'active' => route('kader.pemesanan.index'), 'title' => 'Verifikasi Pembayaran'],
            ['url' => route('kader.layanan.index'), 'active' => route('kader.layanan.index'), 'title' => 'Pengelolaan Tarif Pelayanan'],
            ['url' => route('kader.layanan.create'), 'active' => route('kader.layanan.index'), 'title' => 'Tambah Layanan'],
            ['url' => route('kader.antrean.index'), 'active' => route('kader.antrean.index'), 'title' => 'Daftar Antrean Pelayanan'],
            ['url' => route('kader.artikel.index'), 'active' => route('kader.artikel.index'), 'title' => 'Kelola Artikel Kesehatan Hewan'],
            ['url' => route('kader.profil'), 'active' => route('kader.profil'), 'title' => 'Profil Saya'],
        ];

        foreach ($pages as $page) {
            $response = $this->actingAs($kader)->get($page['url']);

            $response->assertOk()
                ->assertSee('id="dokterSidebar"', false)
                ->assertSee('id="dokterBackdrop"', false)
                ->assertSee('id="dokterMenuToggle"', false)
                ->assertSee('class="topbar-title-group"', false)
                ->assertSee('Menu Kader Puskesmas')
                ->assertSeeInOrder([
                    '<nav class="dokter-menu" aria-label="Navigasi kader">',
                    'Dashboard',
                    'Jadwal Pelayanan',
                    'Booking &amp; Pembayaran',
                    'Layanan &amp; Harga',
                    'Antrean',
                    'Artikel',
                    'Profil',
                    '</nav>',
                ], false)
                ->assertSee($page['title'])
                ->assertSee('Siti Aminah')
                ->assertSee('Kader Puskesmas')
                ->assertSee("confirmLogout('kader puskesmas')", false)
                ->assertSee('href="'.$page['active'].'" class="active"', false);
        }
    }
}
