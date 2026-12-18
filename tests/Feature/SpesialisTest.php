<?php

namespace Tests\Feature;

use App\Models\Layanan;
use App\Models\Spesialis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpesialisTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_spesialis_and_non_admin_is_forbidden(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_AKTIF,
        ]);

        $pemilik = User::factory()->create([
            'role' => User::ROLE_PEMILIK,
            'status' => User::STATUS_AKTIF,
        ]);

        $this->actingAs($pemilik)->get(route('admin.spesialis.index'))->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.spesialis.index'))
            ->assertOk()
            ->assertSee('Kelola Spesialis Dokter')
            ->assertSee('Bedah (Veterinary Surgery)');

        $this->actingAs($admin)
            ->post(route('admin.spesialis.store'), [
                'nama' => 'Nutrisi & Diet Hewan',
                'deskripsi' => 'Konsultasi gizi dan pakan khusus.',
                'keywords_text' => 'vitamin, konsultasi',
                'aktif' => '1',
            ])
            ->assertRedirect(route('admin.spesialis.index'));

        $sp = Spesialis::where('nama', 'Nutrisi & Diet Hewan')->firstOrFail();
        $this->assertSame(['vitamin', 'konsultasi'], $sp->keywords);
        $this->assertTrue($sp->aktif);

        $this->actingAs($admin)
            ->put(route('admin.spesialis.update', $sp), [
                'nama' => 'Nutrisi Klinis Hewan',
                'deskripsi' => 'Penanganan diet klinis.',
                'keywords_text' => 'vitamin, nutrisi',
                'aktif' => '1',
            ])
            ->assertRedirect(route('admin.spesialis.index'));

        $sp->refresh();
        $this->assertSame('Nutrisi Klinis Hewan', $sp->nama);
        $this->assertSame(['vitamin', 'nutrisi'], $sp->keywords);

        $this->actingAs($admin)
            ->patch(route('admin.spesialis.status', $sp))
            ->assertRedirect();
        $this->assertFalse($sp->fresh()->aktif);

        $this->actingAs($admin)
            ->delete(route('admin.spesialis.destroy', $sp))
            ->assertRedirect();
        $this->assertDatabaseMissing('spesialis', ['id' => $sp->id]);
    }

    public function test_multiple_doctors_can_choose_same_spesialis_id_and_sync_layanan(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_AKTIF,
        ]);

        $layananBedah = Layanan::create([
            'nama' => 'Operasi Jaringan Lunak',
            'biaya' => 300000,
            'durasi_menit' => 60,
            'aktif' => true,
        ]);

        $layananVitamin = Layanan::create([
            'nama' => 'Pemberian Vitamin',
            'biaya' => 50000,
            'durasi_menit' => 15,
            'aktif' => true,
        ]);

        $spBedah = Spesialis::where('nama', 'Bedah (Veterinary Surgery)')->firstOrFail();

        // Buat 2 dokter berbeda memilih spesialis_id yang sama
        foreach (['drh. Pertama', 'drh. Kedua'] as $idx => $namaDokter) {
            $this->actingAs($admin)
                ->post(route('admin.pengguna.store'), [
                    'name' => $namaDokter,
                    'email' => "dokter{$idx}@kawwan.test",
                    'nomor_telepon' => '08123456789' . $idx,
                    'role' => User::ROLE_DOKTER,
                    'spesialis_id' => $spBedah->id,
                    'password' => 'password123',
                    'password_confirmation' => 'password123',
                ])
                ->assertSessionHas('success');
        }

        $dokter1 = User::where('email', 'dokter0@kawwan.test')->firstOrFail();
        $dokter2 = User::where('email', 'dokter1@kawwan.test')->firstOrFail();

        $this->assertSame($spBedah->id, $dokter1->spesialis_id);
        $this->assertSame($spBedah->id, $dokter2->spesialis_id);
        $this->assertSame($spBedah->nama, $dokter1->spesialis);
        $this->assertTrue($dokter1->layananDokter->contains($layananBedah));
        $this->assertFalse($dokter1->layananDokter->contains($layananVitamin));
        $this->assertTrue($dokter2->layananDokter->contains($layananBedah));

        // Spesialis yang masih dipakai dokter tidak boleh dihapus
        $this->actingAs($admin)
            ->delete(route('admin.spesialis.destroy', $spBedah))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('spesialis', ['id' => $spBedah->id]);

        // Mengubah nama/keyword spesialis otomatis memperbarui semua dokter terkait
        $this->actingAs($admin)
            ->put(route('admin.spesialis.update', $spBedah), [
                'nama' => 'Bedah & Vitamin Khusus',
                'deskripsi' => 'Update deskripsi',
                'keywords_text' => 'operasi, vitamin',
                'aktif' => '1',
            ])
            ->assertRedirect(route('admin.spesialis.index'));

        $this->assertSame('Bedah & Vitamin Khusus', $dokter1->fresh()->spesialis);
        $this->assertSame('Bedah & Vitamin Khusus', $dokter2->fresh()->spesialis);
        $this->assertTrue($dokter1->fresh()->layananDokter->contains($layananVitamin));
    }
}
