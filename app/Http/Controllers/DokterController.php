<?php

namespace App\Http\Controllers;

use App\Models\Obat;
use App\Models\Pemeriksaan;
use App\Models\RekamMedis;
use App\Models\ResepObat;
use App\Models\SuratDokter;
use App\Models\Tindakan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Carbon\Carbon;

class DokterController extends Controller
{
    public function antrian(Request $request)
    {
        /** @var User|null $user */
        $user = $request->user();

        // 1. Ambil antrian aktif (Siap Dokter & Sedang Diperiksa) - KHUSUS HARI INI
        $queryAntrian = RekamMedis::with(['pasien', 'anamnesis', 'anamnesis.perawat', 'dokter:id,name,specialization'])
            ->whereHas('pasien')
            ->whereIn('status', [RekamMedis::STATUS_SIAP_DOKTER, RekamMedis::STATUS_SEDANG_DIPERIKSA])
            ->whereDate('tanggal_kunjungan', Carbon::today())
            ->where('jenis_layanan', '!=', 'screening');

        if ($user instanceof User && $user->isDokter()) {
            $queryAntrian->where(function ($q) use ($user) {
                $q->where('dokter_id', $user->id)
                    ->orWhereNull('dokter_id');
            });
        }

        if ($request->filled('jenis_layanan') && $request->jenis_layanan !== 'semua') {
            $queryAntrian->where('jenis_layanan', $request->jenis_layanan);
        }

        if ($request->filled('tipe_pasien') && $request->tipe_pasien !== 'semua') {
            $queryAntrian->whereHas('pasien', function ($q) use ($request) {
                $q->where('tipe_pasien', $request->tipe_pasien);
            });
        }

        $antrian = $queryAntrian->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [RekamMedis::STATUS_SEDANG_DIPERIKSA])
            ->orderBy('updated_at', 'asc')
            ->get();

        // 2. Ambil data pendukung
        $obats = Obat::where('is_active', true)->where('stok', '>', 0)->orderBy('nama')->get();
        $tindakans = Tindakan::where('is_active', true)->orderBy('nama')->get();

        // 3. Ambil antrian terlewat jadwal
        $queryTerlewat = RekamMedis::with(['pasien', 'anamnesis', 'dokter:id,name,specialization'])
            ->whereHas('pasien')
            ->whereIn('status', [RekamMedis::STATUS_SIAP_DOKTER, RekamMedis::STATUS_SEDANG_DIPERIKSA])
            ->whereDate('tanggal_kunjungan', '<', today())
            ->where('jenis_layanan', '!=', 'screening');

        if ($user instanceof User && $user->isDokter()) {
            $queryTerlewat->where(function ($q) use ($user) {
                $q->where('dokter_id', $user->id)
                    ->orWhereNull('dokter_id');
            });
        }

        if ($request->filled('jenis_layanan') && $request->jenis_layanan !== 'semua') {
            $queryTerlewat->where('jenis_layanan', $request->jenis_layanan);
        }

        if ($request->filled('tipe_pasien') && $request->tipe_pasien !== 'semua') {
            $queryTerlewat->whereHas('pasien', function ($q) use ($request) {
                $q->where('tipe_pasien', $request->tipe_pasien);
            });
        }

        $antrian_terlewat = $queryTerlewat->orderBy('tanggal_kunjungan', 'desc')->get();

        // 4. Ambil riwayat pasien selesai - DEFAULT TAMPIL SEMUA (Kecuali Screening)
        $querySelesai = RekamMedis::with(['pasien', 'pemeriksaan', 'dokter', 'suratDokter', 'suratDokters'])
            ->whereHas('pasien')
            ->where('status', RekamMedis::STATUS_SELESAI)
            ->where('jenis_layanan', '!=', 'screening');

        // Filter hanya diterapkan jika ada parameter 'is_filtered'
        $isFiltered = $request->query('is_filtered') == '1';
        $filterSearch = $request->query('searchSelesai');
        $filterTanggal = $request->query('tanggal_selesai');

        if ($isFiltered) {
            if ($filterSearch) {
                $querySelesai->whereHas('pasien', function($q) use ($filterSearch) {
                    $q->where('nama', 'like', "%{$filterSearch}%")
                      ->orWhere('nomor_rm', 'like', "%{$filterSearch}%");
                });
            }

            if ($filterTanggal && $filterTanggal !== 'null' && $filterTanggal !== '') {
                $querySelesai->whereDate('updated_at', $filterTanggal);
            }
            
            if ($request->filled('jenis_layanan') && $request->jenis_layanan !== 'semua') {
                $querySelesai->where('jenis_layanan', $request->jenis_layanan);
            }
            
            if ($request->filled('tipe_pasien') && $request->tipe_pasien !== 'semua') {
                $querySelesai->whereHas('pasien', function ($q) use ($request) {
                    $q->where('tipe_pasien', $request->tipe_pasien);
                });
            }
        }


        $pasien_selesai = $querySelesai->orderBy('updated_at', 'desc')->get();


        return Inertia::render('Dokter/Antrian', [
            'antrian' => $antrian,
            'antrian_terlewat' => $antrian_terlewat,
            'obats' => $obats,
            'tindakans' => $tindakans,
            'pasien_selesai' => $pasien_selesai,
            'filters' => [
                'tanggal_selesai' => $filterTanggal,
                'searchSelesai' => $filterSearch,
                'is_filtered' => $isFiltered,
                'jenis_layanan' => $request->jenis_layanan ?? 'semua',
                'tipe_pasien' => $request->tipe_pasien ?? 'semua',
            ]

        ]);

    }

    public function pemeriksaanForm(Request $request, RekamMedis $rekamMedis)
    {
        /** @var User|null $user */
        $user = $request->user();
        if ($user instanceof User && $user->isDokter() && $rekamMedis->dokter_id !== null && (int) $rekamMedis->dokter_id !== (int) $user->id) {
            return redirect()->route('dokter.antrian')
                ->with('error', 'Pasien ini ditugaskan kepada dokter lain.');
        }

        if ($rekamMedis->getAttribute('status') === RekamMedis::STATUS_SIAP_DOKTER) {
            $update = ['status' => RekamMedis::STATUS_SEDANG_DIPERIKSA];
            if ($rekamMedis->dokter_id === null && $user instanceof User && $user->isDokter()) {
                $update['dokter_id'] = $user->id;
            }
            $rekamMedis->update($update);
        }

        $rekamMedis->load(['pasien', 'anamnesis', 'anamnesis.perawat']);

        $obats = Obat::where('is_active', true)->where('stok', '>', 0)->orderBy('nama')->get();
        $tindakans = Tindakan::where('is_active', true)->orderBy('nama')->get();

        // Riwayat 5 rekam medis / kunjungan terakhir pasien selain kunjungan saat ini
        $riwayatPasien = RekamMedis::with([
            'pasien',
            'anamnesis',
            'anamnesis.perawat',
            'pemeriksaan',
            'pemeriksaan.dokter',
            'pemeriksaan.tindakans',
            'pemeriksaan.resepObat.obat',
            'pemeriksaan.resepObats.obat',
            'perawat',
            'dokter'
        ])
            ->where('pasien_id', $rekamMedis->pasien_id)
            ->where('id', '!=', $rekamMedis->id)
            ->where(function ($q) {
                $q->whereHas('anamnesis')
                  ->orWhereHas('pemeriksaan');
            })
            ->orderBy('tanggal_kunjungan', 'desc')
            ->take(5)
            ->get();

        return Inertia::render('Dokter/Pemeriksaan', [
            'rekamMedis' => $rekamMedis,
            'obats' => $obats,
            'tindakans' => $tindakans,
            'riwayatPasien' => $riwayatPasien,
        ]);
    }

    public function storePemeriksaan(Request $request)
    {
        $validated = $request->validate([
            'rekam_medis_id' => 'required|exists:rekam_medis,id',
            'pemeriksaan_fisik' => 'nullable|string',
            'hasil_pemeriksaan' => 'nullable|string',
            'diagnosis_utama' => 'required|string',
            'diagnosis_sekunder' => 'nullable|string',
            'kode_icd10' => 'nullable|string|max:20',
            'prognosis' => 'nullable|string',
            'anjuran' => 'nullable|string',
            'penatalaksanaan_medis' => 'nullable|string',
            'selectedTindakans' => 'nullable|array',
            'selectedTindakans.*' => 'exists:tindakans,id',
            'resepObat' => 'nullable|array',
            'resepObat.*.obat_id' => 'required_with:resepObat|exists:obats,id',
            'resepObat.*.jumlah' => 'required_with:resepObat|integer|min:1',
            'resepObat.*.dosis' => 'nullable|string',
            'resepObat.*.aturan_pakai' => 'nullable|string',
            'resepObat.*.keterangan' => 'nullable|string',
            // Surat Keterangan Dokter
            'buat_surat' => 'nullable|boolean',
            'buat_surat_keterangan' => 'nullable|boolean',
            'buat_surat_rujukan' => 'nullable|boolean',
            'jenis_surat' => 'nullable|string|in:surat_sehat,surat_sakit,surat_rujukan,surat_berobat',
            'keperluan_surat' => 'nullable|string|max:255',
            'tujuan_rujukan' => 'nullable|string|max:255',
            'catatan_rujukan' => 'nullable|string|max:255',
            'jumlah_hari_istirahat' => 'nullable|integer|min:1|max:14',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
            'tanggal_berobat' => 'nullable|date',
            'jam_berobat' => 'nullable|string|max:20',
            
            // Fisik Surat Sehat
            'tinggi_badan' => 'nullable|numeric',
            'berat_badan' => 'nullable|numeric',
            'tekanan_darah' => 'nullable|string|max:50',
            'nadi' => 'nullable|integer',
            'suhu' => 'nullable|numeric',
            'golongan_darah' => 'nullable|string|max:20',
            'buta_warna' => 'nullable|string|max:50',
        ], [
            'diagnosis_utama.required' => 'Diagnosis utama wajib diisi',
        ]);

        DB::transaction(function () use ($validated) {
            // Simpan pemeriksaan
            $pemeriksaan = Pemeriksaan::create([
                'rekam_medis_id' => $validated['rekam_medis_id'],
                'dokter_id' => auth()->id(),
                'pemeriksaan_fisik' => $validated['pemeriksaan_fisik'] ?? null,
                'hasil_pemeriksaan' => $validated['hasil_pemeriksaan'] ?? null,
                'diagnosis_utama' => $validated['diagnosis_utama'],
                'diagnosis_sekunder' => $validated['diagnosis_sekunder'] ?? null,
                'kode_icd10' => $validated['kode_icd10'] ?? null,
                'prognosis' => $validated['prognosis'] ?? null,
                'anjuran' => $validated['anjuran'] ?? null,
                'penatalaksanaan_medis' => $validated['penatalaksanaan_medis'] ?? null,
            ]);

            // Simpan tindakan
            if (!empty($validated['selectedTindakans'])) {
                foreach ($validated['selectedTindakans'] as $tindakanId) {
                    $tindakan = Tindakan::find($tindakanId);
                    DB::table('pemeriksaan_tindakans')->insert([
                        'pemeriksaan_id' => $pemeriksaan->id,
                        'tindakan_id' => $tindakanId,
                        'biaya' => $tindakan->biaya,
                        'jumlah' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            // Simpan resep obat
            if (!empty($validated['resepObat'])) {
                foreach ($validated['resepObat'] as $resep) {
                    if (!empty($resep['obat_id']) && $resep['obat_id'] > 0) {
                        $obat = Obat::find($resep['obat_id']);

                        ResepObat::create([
                            'pemeriksaan_id' => $pemeriksaan->id,
                            'obat_id' => $resep['obat_id'],
                            'nama_obat' => $obat->nama,
                            'jumlah' => $resep['jumlah'],
                            'satuan' => $obat->satuan,
                            'dosis' => $resep['dosis'] ?? null,
                            'aturan_pakai' => $resep['aturan_pakai'] ?? null,
                            'keterangan' => $resep['keterangan'] ?? null,
                        ]);

                        // Kurangi stok obat
                        $obat->decrement('stok', $resep['jumlah']);
                    }
                }
            }

            // 1. Simpan Surat Rujukan Puskesmas jika dicentang
            if (!empty($validated['buat_surat_rujukan']) || (!empty($validated['buat_surat']) && ($validated['jenis_surat'] ?? '') === 'surat_rujukan')) {
                SuratDokter::create([
                    'nomor_surat' => null,
                    'rekam_medis_id' => $validated['rekam_medis_id'],
                    'dokter_id' => auth()->id(),
                    'jenis_surat' => SuratDokter::JENIS_RUJUKAN,
                    'tanggal_surat' => now(),
                    'keperluan' => !empty($validated['catatan_rujukan']) ? $validated['catatan_rujukan'] : (!empty($validated['keperluan_surat']) ? $validated['keperluan_surat'] : 'Mohon untuk dilakukan pemeriksaan/perawatan/penatalaksanaan lebih lanjut'),
                    'keterangan' => !empty($validated['tujuan_rujukan']) ? $validated['tujuan_rujukan'] : 'Puskesmas Karang Joang',
                ]);
            }

            // 2. Simpan Surat Keterangan (Sehat / Sakit / Berobat) jika dicentang
            $isBuatSuratKet = !empty($validated['buat_surat_keterangan']) || (!empty($validated['buat_surat']) && ($validated['jenis_surat'] ?? '') !== 'surat_rujukan' && !empty($validated['jenis_surat']));
            if ($isBuatSuratKet) {
                $jenisSurat = $validated['jenis_surat'] ?? 'surat_sakit';
                if ($jenisSurat !== 'surat_rujukan') {
                    $tanggalSurat = now();
                    if ($jenisSurat === 'surat_berobat' && !empty($validated['tanggal_berobat'])) {
                        $tanggalSurat = Carbon::parse($validated['tanggal_berobat'])->setTimezone(config('app.timezone'))->toDateString();
                    }

                    $keteranganSurat = null;
                    if ($jenisSurat === 'surat_berobat' && !empty($validated['jam_berobat'])) {
                        $keteranganSurat = $validated['jam_berobat'];
                    }

                    SuratDokter::create([
                        'nomor_surat' => null,
                        'rekam_medis_id' => $validated['rekam_medis_id'],
                        'dokter_id' => auth()->id(),
                        'jenis_surat' => $jenisSurat,
                        'tanggal_surat' => $tanggalSurat,
                        'keperluan' => $jenisSurat === 'surat_berobat' ? null : ($validated['keperluan_surat'] ?? null),
                        'keterangan' => $keteranganSurat,
                        'jumlah_hari_istirahat' => $jenisSurat === 'surat_sakit'
                            ? ($validated['jumlah_hari_istirahat'] ?? 1)
                            : null,
                        'tanggal_mulai' => $jenisSurat === 'surat_sakit'
                            ? (!empty($validated['tanggal_mulai']) ? Carbon::parse($validated['tanggal_mulai'])->setTimezone(config('app.timezone'))->toDateString() : now())
                            : null,
                        'tanggal_selesai' => $jenisSurat === 'surat_sakit'
                            ? (!empty($validated['tanggal_selesai']) ? Carbon::parse($validated['tanggal_selesai'])->setTimezone(config('app.timezone'))->toDateString() : now()->addDays($validated['jumlah_hari_istirahat'] ?? 1))
                            : null,
                    ]);
                }
            }

            if (!empty($validated['jenis_surat']) && $validated['jenis_surat'] === 'surat_sehat') {
                // Update data anamnesis
                $rm = RekamMedis::find($validated['rekam_medis_id']);
                if ($rm && $rm->anamnesis) {
                    $rm->anamnesis->update([
                        'tinggi_badan' => $validated['tinggi_badan'] ?? $rm->anamnesis->tinggi_badan,
                        'berat_badan' => $validated['berat_badan'] ?? $rm->anamnesis->berat_badan,
                        'tekanan_darah' => $validated['tekanan_darah'] ?? $rm->anamnesis->tekanan_darah,
                        'nadi' => $validated['nadi'] ?? $rm->anamnesis->nadi,
                        'suhu' => $validated['suhu'] ?? $rm->anamnesis->suhu,
                        'buta_warna' => $validated['buta_warna'] ?? $rm->anamnesis->buta_warna,
                    ]);

                    // Update golongan darah pasien
                    if (!empty($validated['golongan_darah'])) {
                        $rm->pasien->update([
                            'golongan_darah' => $validated['golongan_darah']
                        ]);
                    }
                }
            }

            // Update status rekam medis
            RekamMedis::where('id', $validated['rekam_medis_id'])
                ->update([
                    'status' => RekamMedis::STATUS_SELESAI,
                    'dokter_id' => auth()->id(),
                ]);
        });

        return redirect()->route('dokter.antrian')
            ->with('success', 'Pemeriksaan berhasil disimpan.');
    }
}
