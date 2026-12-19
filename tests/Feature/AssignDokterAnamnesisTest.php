<?php

namespace Tests\Feature;

use App\Models\Pasien;
use App\Models\RekamMedis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AssignDokterAnamnesisTest extends TestCase
{
    use RefreshDatabase;

    protected User $perawat;
    protected User $superadmin;
    protected User $dokterA;
    protected User $dokterB;
    protected Pasien $pasienA;
    protected Pasien $pasienB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->perawat = User::factory()->create(['role' => 'perawat', 'is_active' => true]);
        $this->superadmin = User::factory()->create(['role' => 'superadmin', 'is_active' => true]);
        $this->dokterA = User::factory()->create(['name' => 'dr. Andi', 'role' => 'dokter', 'is_active' => true]);
        $this->dokterB = User::factory()->create(['name' => 'dr. Citra', 'role' => 'dokter', 'is_active' => true]);

        $this->pasienA = Pasien::create([
            'nomor_rm' => 'RM2026120101',
            'nama' => 'Pasien Khusus Andi',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1995-01-01',
            'tipe_pasien' => 'mahasiswa',
        ]);

        $this->pasienB = Pasien::create([
            'nomor_rm' => 'RM2026120102',
            'nama' => 'Pasien Umum Semua Dokter',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1996-02-02',
            'tipe_pasien' => 'dosen',
        ]);
    }

    public function test_anamnesis_form_provides_active_doctors_only(): void
    {
        User::factory()->create(['name' => 'dr. Nonaktif', 'role' => 'dokter', 'is_active' => false]);

        $rm = RekamMedis::create([
            'nomor_kunjungan' => 'KNJ202612190001',
            'pasien_id' => $this->pasienA->id,
            'tanggal_kunjungan' => now(),
            'jenis_layanan' => 'berobat',
            'status' => RekamMedis::STATUS_MENUNGGU_PERAWAT,
        ]);

        $response = $this->actingAs($this->perawat)->get(route('perawat.anamnesis.form', $rm));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Perawat/AnamnesisForm')
            ->has('dokters', 2)
        );
    }

    public function test_assigning_specific_doctor_scopes_queue_and_pemeriksaan_access(): void
    {
        $rmAssigned = RekamMedis::create([
            'nomor_kunjungan' => 'KNJ202612190002',
            'pasien_id' => $this->pasienA->id,
            'tanggal_kunjungan' => now(),
            'jenis_layanan' => 'berobat',
            'status' => RekamMedis::STATUS_PROSES_ANAMNESIS,
        ]);

        $rmUnassigned = RekamMedis::create([
            'nomor_kunjungan' => 'KNJ202612190003',
            'pasien_id' => $this->pasienB->id,
            'tanggal_kunjungan' => now(),
            'jenis_layanan' => 'berobat',
            'status' => RekamMedis::STATUS_PROSES_ANAMNESIS,
        ]);

        // Assign pasienA to dokterA
        $res1 = $this->actingAs($this->perawat)->post(route('perawat.anamnesis.store'), [
            'rekam_medis_id' => $rmAssigned->id,
            'tekanan_darah_sistolik' => 120,
            'tekanan_darah_diastolik' => 80,
            'keluhan_utama' => 'Demam sejak kemarin',
            'dokter_id' => $this->dokterA->id,
            'action_type' => 'lanjut',
        ]);
        $res1->assertRedirect(route('perawat.antrian'));

        $rmAssigned->refresh();
        $this->assertEquals(RekamMedis::STATUS_SIAP_DOKTER, $rmAssigned->status);
        $this->assertEquals($this->dokterA->id, $rmAssigned->dokter_id);

        // Leave pasienB unassigned (all doctors)
        $res2 = $this->actingAs($this->perawat)->post(route('perawat.anamnesis.store'), [
            'rekam_medis_id' => $rmUnassigned->id,
            'tekanan_darah_sistolik' => 118,
            'tekanan_darah_diastolik' => 76,
            'keluhan_utama' => 'Batuk ringan',
            'dokter_id' => null,
            'action_type' => 'lanjut',
        ]);
        $res2->assertRedirect(route('perawat.antrian'));

        $rmUnassigned->refresh();
        $this->assertEquals(RekamMedis::STATUS_SIAP_DOKTER, $rmUnassigned->status);
        $this->assertNull($rmUnassigned->dokter_id);

        // Dokter A sees BOTH pasienA (assigned to A) and pasienB (unassigned)
        $this->actingAs($this->dokterA)->get(route('dokter.antrian'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dokter/Antrian')
                ->has('antrian', 2)
            );

        // Dokter B sees ONLY pasienB (unassigned), NOT pasienA
        $this->actingAs($this->dokterB)->get(route('dokter.antrian'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dokter/Antrian')
                ->has('antrian', 1)
                ->where('antrian.0.id', $rmUnassigned->id)
            );

        // Superadmin sees ALL patients (both)
        $this->actingAs($this->superadmin)->get(route('dokter.antrian'))
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dokter/Antrian')
                ->has('antrian', 2)
            );

        // Dokter B cannot open pemeriksaan form for pasienA (assigned to Dokter A)
        $this->actingAs($this->dokterB)->get(route('dokter.pemeriksaan.form', $rmAssigned))
            ->assertRedirect(route('dokter.antrian'))
            ->assertSessionHas('error');

        // Dokter A CAN open pemeriksaan form for pasienA
        $this->actingAs($this->dokterA)->get(route('dokter.pemeriksaan.form', $rmAssigned))
            ->assertStatus(200);
    }

    public function test_assigning_non_doctor_user_fails_validation(): void
    {
        $rm = RekamMedis::create([
            'nomor_kunjungan' => 'KNJ202612190004',
            'pasien_id' => $this->pasienA->id,
            'tanggal_kunjungan' => now(),
            'jenis_layanan' => 'berobat',
            'status' => RekamMedis::STATUS_PROSES_ANAMNESIS,
        ]);

        $response = $this->actingAs($this->perawat)->post(route('perawat.anamnesis.store'), [
            'rekam_medis_id' => $rm->id,
            'keluhan_utama' => 'Sakit kepala',
            'dokter_id' => $this->perawat->id,
            'action_type' => 'lanjut',
        ]);

        $response->assertSessionHasErrors('dokter_id');
    }
}
