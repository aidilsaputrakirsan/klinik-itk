<?php

namespace Tests\Feature;

use App\Mail\RekapScreeningPasienMail;
use App\Models\Anamnesis;
use App\Models\Pasien;
use App\Models\RekamMedis;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RekapScreeningTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Pasien $dosen;
    protected Pasien $tendik;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);
    }

    private function seedScreeningData(): void
    {
        $this->dosen = Pasien::create([
            'nomor_rm' => 'RM2026120001',
            'nama' => 'Dr. Budi Santoso',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1980-05-10',
            'tipe_pasien' => 'dosen',
            'email' => 'budi.santoso@lecturer.itk.ac.id',
        ]);

        $this->tendik = Pasien::create([
            'nomor_rm' => 'RM2026120002',
            'nama' => 'Siti Aminah',
            'jenis_kelamin' => 'P',
            'tanggal_lahir' => '1990-08-15',
            'tipe_pasien' => 'tendik',
            'email' => null,
        ]);

        // Screening 1: Dosen (Normal IMT: 70 / 1.75^2 = 22.86, TD: 120/80 Normal)
        $rm1 = RekamMedis::create([
            'nomor_kunjungan' => 'KNJ202612010001',
            'pasien_id' => $this->dosen->id,
            'tanggal_kunjungan' => '2026-12-01 09:00:00',
            'jenis_layanan' => 'screening',
            'status' => RekamMedis::STATUS_SELESAI,
        ]);
        Anamnesis::create([
            'rekam_medis_id' => $rm1->id,
            'perawat_id' => $this->admin->id,
            'tinggi_badan' => 175,
            'berat_badan' => 70,
            'lingkar_perut' => 85,
            'tekanan_darah' => '120/80',
            'gula_darah' => 100,
            'jenis_gula_darah' => 'puasa',
            'kolesterol' => 180,
            'asam_urat' => 5.5,
            'hemoglobin' => 14.0,
            'nadi' => 76,
            'suhu' => 36.5,
            'respirasi' => 18,
            'tindak_lanjut' => 'edukasi',
        ]);

        // Screening 2: Tendik (Obesitas 1 IMT: 70 / 1.60^2 = 27.34, TD: 140/90 Hipertensi Grade 1)
        $rm2 = RekamMedis::create([
            'nomor_kunjungan' => 'KNJ202612050001',
            'pasien_id' => $this->tendik->id,
            'tanggal_kunjungan' => '2026-12-05 10:30:00',
            'jenis_layanan' => 'screening',
            'status' => RekamMedis::STATUS_SELESAI,
        ]);
        Anamnesis::create([
            'rekam_medis_id' => $rm2->id,
            'perawat_id' => $this->admin->id,
            'tinggi_badan' => 160,
            'berat_badan' => 70,
            'lingkar_perut' => 88,
            'tekanan_darah' => '140/90',
            'gula_darah' => 220,
            'jenis_gula_darah' => 'sewaktu',
            'kolesterol' => 220,
            'asam_urat' => 6.5,
            'hemoglobin' => 11.0,
            'nadi' => 84,
            'suhu' => 36.7,
            'respirasi' => 20,
            'tindak_lanjut' => 'rujuk',
        ]);

        // Non-screening (should be excluded)
        RekamMedis::create([
            'nomor_kunjungan' => 'KNJ202612050002',
            'pasien_id' => $this->dosen->id,
            'tanggal_kunjungan' => '2026-12-05 11:00:00',
            'jenis_layanan' => 'berobat',
            'status' => RekamMedis::STATUS_SELESAI,
        ]);

        // Cancelled screening (should be excluded)
        RekamMedis::create([
            'nomor_kunjungan' => 'KNJ202612050003',
            'pasien_id' => $this->tendik->id,
            'tanggal_kunjungan' => '2026-12-05 12:00:00',
            'jenis_layanan' => 'screening',
            'status' => RekamMedis::STATUS_BATAL,
        ]);

        // Earlier screening for Dosen (November)
        $rmOld = RekamMedis::create([
            'nomor_kunjungan' => 'KNJ202611010001',
            'pasien_id' => $this->dosen->id,
            'tanggal_kunjungan' => '2026-11-01 09:00:00',
            'jenis_layanan' => 'screening',
            'status' => RekamMedis::STATUS_SELESAI,
        ]);
        Anamnesis::create([
            'rekam_medis_id' => $rmOld->id,
            'perawat_id' => $this->admin->id,
            'tinggi_badan' => 175,
            'berat_badan' => 76,
            'lingkar_perut' => 92,
            'tekanan_darah' => '130/85',
            'gula_darah' => 110,
            'jenis_gula_darah' => 'puasa',
            'kolesterol' => 210,
            'asam_urat' => 6.0,
            'hemoglobin' => 13.5,
        ]);
    }

    public function test_rekap_screening_aggregates_all_patient_types_within_date_range(): void
    {
        $this->seedScreeningData();

        $response = $this->actingAs($this->admin)->get(route('laporan.rekap-screening', [
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-10',
            'tipe_pasien' => 'semua',
        ]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Laporan/RekapScreening')
            ->where('mode', 'keseluruhan')
            ->where('summary.total_screening', 2)
            ->where('summary.total_pasien', 2)
            ->where('summary.laki_laki', 1)
            ->where('summary.perempuan', 1)
            ->where('summary.total_abnormal', 1)
            ->where('summary.persen_abnormal', 50)
            ->where('averages.imt.value', 25.1)
            ->where('averages.imt.count', 2)
            ->where('averages.tekanan_darah.formatted', '130/85')
            ->where('averages.tekanan_darah.count', 2)
            ->where('averages.gula_darah.value', 160)
            ->where('averages.kolesterol.value', 200)
            ->where('averages.asam_urat.value', 6)
            ->where('averages.hemoglobin.value', 12.5)
            ->has('byTipePasien', 4)
            ->has('trends', 2)
            ->has('pasienOptions', 2)
        );
    }

    public function test_rekap_screening_filters_by_tipe_pasien(): void
    {
        $this->seedScreeningData();

        $response = $this->actingAs($this->admin)->get(route('laporan.rekap-screening', [
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-10',
            'tipe_pasien' => 'dosen',
        ]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Laporan/RekapScreening')
            ->where('filters.tipe_pasien', 'dosen')
            ->where('tipePasienLabel', 'Dosen')
            ->where('summary.total_screening', 1)
            ->where('summary.total_pasien', 1)
            ->where('summary.total_abnormal', 0)
            ->where('averages.imt.value', 22.86)
            ->where('averages.tekanan_darah.formatted', '120/80')
            ->where('averages.kolesterol.value', 180)
            ->has('byTipePasien', 1)
            ->has('trends', 1)
        );
    }

    public function test_rekap_screening_per_pasien_mode_computes_history_trends_and_deltas(): void
    {
        $this->seedScreeningData();

        $response = $this->actingAs($this->admin)->get(route('laporan.rekap-screening', [
            'mode' => 'pasien',
            'pasien_id' => $this->dosen->id,
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-10',
        ]));

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Laporan/RekapScreening')
            ->where('mode', 'pasien')
            ->where('pasienRekap.pasien.id', $this->dosen->id)
            ->where('pasienRekap.summary.total_screening', 2)
            ->where('pasienRekap.comparison.tekanan_darah.first', '130/85')
            ->where('pasienRekap.comparison.tekanan_darah.latest', '120/80')
            ->where('pasienRekap.comparison.tekanan_darah.delta_label', '-10/-5')
            ->where('pasienRekap.comparison.kolesterol.first', 210)
            ->where('pasienRekap.comparison.kolesterol.latest', 180)
            ->where('pasienRekap.comparison.kolesterol.delta_label', '-30')
            ->has('pasienRekap.trends', 2)
            ->has('pasienRekap.history', 2)
        );
    }

    public function test_rekap_screening_pdf_export_succeeds_for_both_modes(): void
    {
        $this->seedScreeningData();

        $resAll = $this->actingAs($this->admin)->get(route('laporan.rekap-screening.pdf', [
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-10',
            'tipe_pasien' => 'tendik',
        ]));
        $resAll->assertStatus(200);
        $resAll->assertHeader('content-type', 'application/pdf');

        $resPasien = $this->actingAs($this->admin)->get(route('laporan.rekap-screening.pdf', [
            'mode' => 'pasien',
            'pasien_id' => $this->dosen->id,
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-10',
        ]));
        $resPasien->assertStatus(200);
        $resPasien->assertHeader('content-type', 'application/pdf');
    }

    public function test_rekap_screening_can_send_email_to_patient(): void
    {
        Mail::fake();
        $this->seedScreeningData();

        $response = $this->actingAs($this->admin)->post(route('laporan.rekap-screening.send-email'), [
            'pasien_id' => $this->dosen->id,
            'start_date' => '2026-11-01',
            'end_date' => '2026-12-10',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        Mail::assertSent(RekapScreeningPasienMail::class, function (RekapScreeningPasienMail $mail) {
            return $mail->hasTo($this->dosen->email)
                && count($mail->attachments()) === 1
                && $mail->rekapData['summary']['total_screening'] === 2;
        });
    }

    public function test_rekap_screening_send_email_rejects_missing_email_or_empty_period(): void
    {
        Mail::fake();
        $this->seedScreeningData();

        // Missing email (tendik)
        $resNoEmail = $this->actingAs($this->admin)->post(route('laporan.rekap-screening.send-email'), [
            'pasien_id' => $this->tendik->id,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-10',
        ]);
        $resNoEmail->assertRedirect();
        $resNoEmail->assertSessionHas('error');

        // Empty period for dosen
        $resEmpty = $this->actingAs($this->admin)->post(route('laporan.rekap-screening.send-email'), [
            'pasien_id' => $this->dosen->id,
            'start_date' => '2025-01-01',
            'end_date' => '2025-01-31',
        ]);
        $resEmpty->assertRedirect();
        $resEmpty->assertSessionHas('error');

        Mail::assertNothingSent();
    }

    public function test_guest_cannot_access_rekap_screening(): void
    {
        $response = $this->get(route('laporan.rekap-screening'));
        $response->assertRedirect(route('login'));
    }
}
