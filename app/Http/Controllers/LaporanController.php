<?php

namespace App\Http\Controllers;

use App\Mail\RekapScreeningPasienMail;
use App\Models\Obat;
use App\Models\Pasien;
use App\Models\RekamMedis;
use App\Models\ResepObat;
use App\Models\Tindakan;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\LaporanPemeriksaanUmumExport;
use App\Exports\LaporanScreeningExport;

class LaporanController extends Controller
{
    public function index()
    {
        return Inertia::render('Laporan/Index');
    }

    public function kunjungan(Request $request)
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        $kunjungan = RekamMedis::with(['pasien', 'dokter', 'perawat', 'pemeriksaan.tindakans'])
            ->whereBetween('tanggal_kunjungan', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->orderBy('tanggal_kunjungan', 'desc')
            ->get();

        // Summary statistics
        $summary = [
            'total' => $kunjungan->count(),
            'selesai' => $kunjungan->where('status', 'selesai')->count(),
            'batal' => $kunjungan->where('status', 'batal')->count(),
            'menunggu' => $kunjungan->whereIn('status', ['menunggu_perawat', 'proses_anamnesis', 'siap_dokter', 'sedang_diperiksa'])->count(),
        ];

        // By jenis layanan
        $byJenisLayanan = $kunjungan->groupBy('jenis_layanan')->map->count();

        // By tipe pasien
        $byTipePasien = $kunjungan->groupBy(fn($item) => $item->pasien?->tipe_pasien ?? 'unknown')->map->count();

        return Inertia::render('Laporan/Kunjungan', [
            'kunjungan' => $kunjungan,
            'summary' => $summary,
            'byJenisLayanan' => $byJenisLayanan,
            'byTipePasien' => $byTipePasien,
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ]);
    }

    public function obat(Request $request): \Inertia\Response
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        /** @var \Illuminate\Database\Eloquent\Collection $resepObats */
        $resepObats = ResepObat::with(['obat', 'pemeriksaan.rekamMedis'])
            ->whereHas('pemeriksaan.rekamMedis', function ($q) use ($startDate, $endDate) {
                $q->whereBetween('tanggal_kunjungan', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            })
            ->get();

        // Penggunaan obat dalam periode
        $penggunaanObat = $resepObats->groupBy('obat_id')
            ->map(function ($items): array {
                /** @var \Illuminate\Support\Collection $items */
                /** @var ResepObat $first */
                $first = $items->first();
                $obat = $first->obat;
                
                return [
                    'id' => $obat?->id,
                    'kode' => $obat?->kode,
                    'nama' => $obat?->nama ?? $first->nama_obat,
                    'satuan' => $obat?->satuan ?? $first->satuan,
                    'total_penggunaan' => $items->sum('jumlah'),
                    'frekuensi' => $items->count(),
                ];
            })
            ->sortByDesc('total_penggunaan')
            ->values();

        /** @var \Illuminate\Database\Eloquent\Collection $obats */
        $obats = Obat::where('is_active', true)
            ->orderBy('nama')
            ->get();

        // Stok obat saat ini
        $stokObat = $obats->map(function ($obat): array {
            /** @var Obat $obat */
            return [
                'id' => $obat->id,
                'kode' => $obat->kode,
                'nama' => $obat->nama,
                'satuan' => $obat->satuan,
                'stok' => $obat->stok,
                'stok_minimum' => $obat->stok_minimum,
                'status' => $obat->stok <= ($obat->stok_minimum ?? 10) ? 'rendah' : 'normal',
            ];
        });

        $obatRendah = $stokObat->where('status', 'rendah')->count();

        return Inertia::render('Laporan/Obat', [
            'penggunaanObat' => $penggunaanObat,
            'stokObat' => $stokObat,
            'summary' => [
                'totalPenggunaan' => $penggunaanObat->sum('total_penggunaan'),
                'jenisObatDigunakan' => $penggunaanObat->count(),
                'obatStokRendah' => $obatRendah,
            ],
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ]);
    }

    public function tindakan(Request $request)
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        // Penggunaan tindakan dalam periode
        $penggunaanTindakan = DB::table('pemeriksaan_tindakans')
            ->join('pemeriksaans', 'pemeriksaan_tindakans.pemeriksaan_id', '=', 'pemeriksaans.id')
            ->join('rekam_medis', 'pemeriksaans.rekam_medis_id', '=', 'rekam_medis.id')
            ->join('tindakans', 'pemeriksaan_tindakans.tindakan_id', '=', 'tindakans.id')
            ->whereBetween('rekam_medis.tanggal_kunjungan', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->whereNull('tindakans.deleted_at')
            ->select(
                'tindakans.id',
                'tindakans.kode',
                'tindakans.nama',
                'tindakans.biaya',
                DB::raw('SUM(pemeriksaan_tindakans.jumlah) as total_penggunaan'),
                DB::raw('SUM(pemeriksaan_tindakans.biaya * pemeriksaan_tindakans.jumlah) as total_pendapatan'),
                DB::raw('COUNT(*) as frekuensi')
            )
            ->groupBy('tindakans.id', 'tindakans.kode', 'tindakans.nama', 'tindakans.biaya')
            ->orderByDesc('total_penggunaan')
            ->get();

        return Inertia::render('Laporan/Tindakan', [
            'penggunaanTindakan' => $penggunaanTindakan,
            'summary' => [
                'totalTindakan' => $penggunaanTindakan->sum('total_penggunaan'),
                'totalPendapatan' => $penggunaanTindakan->sum('total_pendapatan'),
                'jenisTindakan' => $penggunaanTindakan->count(),
            ],
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ]);
    }

    public function kunjunganPdf(Request $request)
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');
        $tab = $request->tab ?? 'umum';

        $query = RekamMedis::with(['pasien', 'dokter', 'perawat', 'pemeriksaan', 'pemeriksaan.tindakans'])
            ->whereBetween('tanggal_kunjungan', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->orderBy('tanggal_kunjungan', 'desc');

        if ($tab === 'screening') {
            $query->where('jenis_layanan', 'screening');
        } else {
            $query->where('jenis_layanan', '!=', 'screening');
        }

        $kunjungan = $query->get();

        $summary = [
            'total' => $kunjungan->count(),
            'selesai' => $kunjungan->where('status', 'selesai')->count(),
            'batal' => $kunjungan->where('status', 'batal')->count(),
        ];

        $pdf = Pdf::loadView('pdf.laporan-kunjungan', [
            'kunjungan' => $kunjungan,
            'summary' => $summary,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'tab' => $tab,
        ]);

        $pdf->setPaper('a4', 'landscape');

        $filename = $tab === 'screening' ? "Laporan_Kunjungan_Screening" : "Laporan_Kunjungan_Umum";
        return $pdf->download("{$filename}_{$startDate}_sampai_{$endDate}.pdf");
    }

    public function obatPdf(Request $request)
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        $resepObats = ResepObat::with(['obat', 'pemeriksaan.rekamMedis'])
            ->whereHas('pemeriksaan.rekamMedis', function ($q) use ($startDate, $endDate) {
                $q->whereBetween('tanggal_kunjungan', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
            })
            ->get();

        $penggunaanObat = $resepObats->groupBy('obat_id')
            ->map(function ($items) {
                /** @var \Illuminate\Support\Collection $items */
                $obat = $items->first()->obat;
                return [
                    'kode' => $obat?->kode,
                    'nama' => $obat?->nama ?? $items->first()->nama_obat,
                    'satuan' => $obat?->satuan ?? $items->first()->satuan,
                    'total_penggunaan' => $items->sum('jumlah'),
                    'frekuensi' => $items->count(),
                ];
            })
            ->sortByDesc('total_penggunaan')
            ->values();

        $stokObat = Obat::where('is_active', true)
            ->orderBy('nama')
            ->get();

        $pdf = Pdf::loadView('pdf.laporan-obat', [
            'penggunaanObat' => $penggunaanObat,
            'stokObat' => $stokObat,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);

        $pdf->setPaper('a4', 'portrait');

        return $pdf->download("Laporan_Obat_{$startDate}_sampai_{$endDate}.pdf");
    }

    public function tindakanPdf(Request $request)
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        $penggunaanTindakan = DB::table('pemeriksaan_tindakans')
            ->join('pemeriksaans', 'pemeriksaan_tindakans.pemeriksaan_id', '=', 'pemeriksaans.id')
            ->join('rekam_medis', 'pemeriksaans.rekam_medis_id', '=', 'rekam_medis.id')
            ->join('tindakans', 'pemeriksaan_tindakans.tindakan_id', '=', 'tindakans.id')
            ->whereBetween('rekam_medis.tanggal_kunjungan', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->whereNull('tindakans.deleted_at')
            ->select(
                'tindakans.id',
                'tindakans.kode',
                'tindakans.nama',
                'tindakans.biaya',
                DB::raw('SUM(pemeriksaan_tindakans.jumlah) as total_penggunaan'),
                DB::raw('SUM(pemeriksaan_tindakans.biaya * pemeriksaan_tindakans.jumlah) as total_pendapatan'),
                DB::raw('COUNT(*) as frekuensi')
            )
            ->groupBy('tindakans.id', 'tindakans.kode', 'tindakans.nama', 'tindakans.biaya')
            ->orderByDesc('total_penggunaan')
            ->get();

        $summary = [
            'totalTindakan' => $penggunaanTindakan->sum('total_penggunaan'),
            'totalPendapatan' => $penggunaanTindakan->sum('total_pendapatan'),
            'jenisTindakan' => $penggunaanTindakan->count(),
        ];

        $pdf = Pdf::loadView('pdf.laporan-tindakan', [
            'penggunaanTindakan' => $penggunaanTindakan,
            'summary' => $summary,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);

        $pdf->setPaper('a4', 'portrait');

        return $pdf->download("Laporan_Tindakan_{$startDate}_sampai_{$endDate}.pdf");
    }

    public function pemeriksaanUmum(Request $request)
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        $rekamMedis = RekamMedis::with(['pasien', 'anamnesis', 'pemeriksaan', 'pemeriksaan.tindakans'])
            ->has('pasien')
            ->where('jenis_layanan', 'berobat')
            ->whereBetween('tanggal_kunjungan', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->orderBy('updated_at', 'desc')
            ->get();

        return Inertia::render('Laporan/PemeriksaanUmum', [
            'rekamMedis' => $rekamMedis,
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ]);
    }

    public function pemeriksaanUmumPdf(Request $request)
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        $rekamMedis = RekamMedis::with(['pasien', 'anamnesis', 'pemeriksaan', 'pemeriksaan.tindakans'])
            ->has('pasien')
            ->where('jenis_layanan', 'berobat')
            ->whereBetween('tanggal_kunjungan', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->orderBy('updated_at', 'desc')
            ->get();

        $pdf = Pdf::loadView('pdf.laporan-pemeriksaan-umum', [
            'rekamMedis' => $rekamMedis,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);

        $pdf->setPaper('a4', 'landscape');

        return $pdf->download("Laporan_Pemeriksaan_Umum_{$startDate}_sampai_{$endDate}.pdf");
    }

    public function pemeriksaanUmumExcel(Request $request)
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        return Excel::download(new LaporanPemeriksaanUmumExport($startDate, $endDate), "Laporan_Pemeriksaan_Umum_{$startDate}_sampai_{$endDate}.xlsx");
    }

    public function screening(Request $request)
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        $rekamMedis = RekamMedis::with(['pasien', 'anamnesis'])
            ->has('pasien')
            ->where('jenis_layanan', 'screening')
            ->whereBetween('tanggal_kunjungan', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->orderBy('updated_at', 'desc')
            ->get();

        return Inertia::render('Laporan/Screening', [
            'rekamMedis' => $rekamMedis,
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ]);
    }

    public function screeningPdf(Request $request)
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        $rekamMedis = RekamMedis::with(['pasien', 'anamnesis'])
            ->has('pasien')
            ->where('jenis_layanan', 'screening')
            ->whereBetween('tanggal_kunjungan', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->orderBy('updated_at', 'desc')
            ->get();

        $pdf = Pdf::loadView('pdf.laporan-screening', [
            'rekamMedis' => $rekamMedis,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);

        $pdf->setPaper('a4', 'landscape');

        return $pdf->download("Laporan_Screening_{$startDate}_sampai_{$endDate}.pdf");
    }

    public function screeningExcel(Request $request)
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        return Excel::download(new LaporanScreeningExport($startDate, $endDate), "Laporan_Screening_{$startDate}_sampai_{$endDate}.xlsx");
    }

    public function rekapScreening(Request $request)
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');
        $tipePasien = $request->tipe_pasien ?? 'semua';
        $mode = $request->mode === 'pasien' ? 'pasien' : 'keseluruhan';
        $pasienId = $request->filled('pasien_id') ? (int) $request->pasien_id : null;

        $data = $this->buildRekapScreeningData($startDate, $endDate, $tipePasien);

        $pasienOptions = Pasien::query()
            ->where(function ($q) use ($pasienId) {
                $q->whereHas('rekamMedis', function ($rm) {
                    $rm->where('jenis_layanan', 'screening')
                        ->where('status', '!=', RekamMedis::STATUS_BATAL);
                });
                if ($pasienId) {
                    $q->orWhere('id', $pasienId);
                }
            })
            ->withCount(['rekamMedis as screening_count' => function ($rm) {
                $rm->where('jenis_layanan', 'screening')
                    ->where('status', '!=', RekamMedis::STATUS_BATAL);
            }])
            ->withMax(['rekamMedis as last_screening_at' => function ($rm) {
                $rm->where('jenis_layanan', 'screening')
                    ->where('status', '!=', RekamMedis::STATUS_BATAL);
            }], 'tanggal_kunjungan')
            ->select(['id', 'nomor_rm', 'nama', 'nik', 'tipe_pasien', 'email', 'jenis_kelamin', 'tanggal_lahir', 'fakultas', 'prodi'])
            ->orderBy('nama')
            ->get()
            ->map(function (Pasien $p) {
                return [
                    'id' => $p->id,
                    'nomor_rm' => $p->nomor_rm,
                    'nama' => $p->nama,
                    'nik' => $p->nik,
                    'tipe_pasien' => $p->tipe_pasien,
                    'email' => $p->email,
                    'jenis_kelamin' => $p->jenis_kelamin,
                    'umur' => $p->umur,
                    'fakultas' => $p->fakultas,
                    'prodi' => $p->prodi,
                    'screening_count' => (int) ($p->screening_count ?? 0),
                    'last_screening_at' => $p->last_screening_at,
                ];
            });

        $pasienRekap = null;
        if ($mode === 'pasien' && $pasienId) {
            $selectedPasien = Pasien::find($pasienId);
            if ($selectedPasien) {
                $pasienRekap = $this->buildRekapScreeningPasienData(
                    $selectedPasien,
                    $data['filters']['start_date'],
                    $data['filters']['end_date']
                );
            }
        }

        $data['mode'] = $mode;
        $data['filters']['pasien_id'] = $pasienId;
        $data['pasienOptions'] = $pasienOptions;
        $data['pasienRekap'] = $pasienRekap;

        return Inertia::render('Laporan/RekapScreening', $data);
    }

    public function rekapScreeningPdf(Request $request)
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');
        $tipePasien = $request->tipe_pasien ?? 'semua';
        $mode = $request->mode === 'pasien' ? 'pasien' : 'keseluruhan';

        if ($mode === 'pasien' && $request->filled('pasien_id')) {
            $pasien = Pasien::findOrFail((int) $request->pasien_id);
            $data = $this->buildRekapScreeningPasienData($pasien, $startDate, $endDate);

            $pdf = Pdf::loadView('pdf.laporan-rekap-screening-pasien', $data);
            $pdf->setPaper('a4', 'landscape');

            $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $pasien->nama);
            return $pdf->download("Rekapitulasi_Screening_{$safeName}_{$data['filters']['start_date']}_sampai_{$data['filters']['end_date']}.pdf");
        }

        $data = $this->buildRekapScreeningData($startDate, $endDate, $tipePasien);

        $pdf = Pdf::loadView('pdf.laporan-rekap-screening', $data);
        $pdf->setPaper('a4', 'portrait');

        $suffix = $data['filters']['tipe_pasien'] !== 'semua'
            ? '_' . ucfirst($data['filters']['tipe_pasien'])
            : '_Semua_Pasien';

        return $pdf->download("Rekapitulasi_Screening{$suffix}_{$data['filters']['start_date']}_sampai_{$data['filters']['end_date']}.pdf");
    }

    public function rekapScreeningSendEmail(Request $request)
    {
        $validated = $request->validate([
            'pasien_id' => 'required|exists:pasiens,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date',
        ]);

        $pasien = Pasien::findOrFail((int) $validated['pasien_id']);

        if (!$pasien->email) {
            return redirect()->back()->with('error', 'Pasien belum memiliki alamat email yang terdaftar.');
        }

        $data = $this->buildRekapScreeningPasienData($pasien, $validated['start_date'], $validated['end_date']);

        if ($data['summary']['total_screening'] === 0) {
            return redirect()->back()->with('error', 'Tidak ada data screening untuk pasien ini pada periode yang dipilih.');
        }

        try {
            $pdf = Pdf::loadView('pdf.laporan-rekap-screening-pasien', $data);
            $pdf->setPaper('a4', 'landscape');
            $pdfData = $pdf->output();

            Mail::to($pasien->email)->send(new RekapScreeningPasienMail($pasien, $data, $pdfData));

            return redirect()->back()->with('success', "Rekapitulasi screening berhasil dikirim ke {$pasien->email}.");
        } catch (\Throwable $e) {
            Log::error('Gagal mengirim email rekapitulasi screening', [
                'pasien_id' => $pasien->id,
                'email' => $pasien->email,
                'error' => $e->getMessage(),
            ]);

            return redirect()->back()->with('error', 'Gagal mengirim email: ' . $e->getMessage());
        }
    }

    private function buildRekapScreeningPasienData(Pasien $pasien, string $startDate, string $endDate): array
    {
        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }
        $startDate = $start->format('Y-m-d');
        $endDate = $end->format('Y-m-d');

        $records = RekamMedis::with(['pasien', 'anamnesis'])
            ->where('pasien_id', $pasien->id)
            ->where('jenis_layanan', 'screening')
            ->where('status', '!=', RekamMedis::STATUS_BATAL)
            ->whereBetween('tanggal_kunjungan', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->orderBy('tanggal_kunjungan', 'asc')
            ->get();

        $metrics = $this->computeScreeningMetrics($records);

        $typeLabels = [
            'mahasiswa' => 'Mahasiswa',
            'dosen' => 'Dosen',
            'tendik' => 'Tendik',
            'umum' => 'Umum',
        ];
        $monthNames = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];

        $dateCounts = [];
        foreach ($records as $rm) {
            $dKey = $rm->tanggal_kunjungan ? Carbon::parse($rm->tanggal_kunjungan)->format('Y-m-d') : '';
            $dateCounts[$dKey] = ($dateCounts[$dKey] ?? 0) + 1;
        }

        $history = [];
        $trends = [];
        $gender = $pasien->jenis_kelamin;

        foreach ($records as $rm) {
            $a = $rm->anamnesis;
            $dt = $rm->tanggal_kunjungan ? Carbon::parse($rm->tanggal_kunjungan) : null;
            $dKey = $dt ? $dt->format('Y-m-d') : '';
            $tanggalLabel = '-';
            if ($dt) {
                $baseLabel = $dt->format('d') . ' ' . $monthNames[(int) $dt->format('n')] . ' ' . $dt->format('Y');
                $tanggalLabel = ($dateCounts[$dKey] ?? 0) > 1 ? ($baseLabel . ' ' . $dt->format('H:i')) : $baseLabel;
            }

            $imt = null;
            $imtCategory = '-';
            $imtCritical = false;
            if ($a && $a->tinggi_badan && $a->berat_badan && (float) $a->tinggi_badan > 0 && (float) $a->berat_badan > 0) {
                $h = (float) $a->tinggi_badan / 100;
                $bmi = (float) $a->berat_badan / ($h * $h);
                $imt = round($bmi, 2);
                if ($bmi < 18) {
                    $imtCategory = 'Underweight';
                } elseif ($bmi <= 22.9) {
                    $imtCategory = 'Normal';
                } elseif ($bmi <= 24.9) {
                    $imtCategory = 'Overweight';
                    $imtCritical = true;
                } elseif ($bmi <= 29.9) {
                    $imtCategory = 'Obesitas Tingkat 1';
                    $imtCritical = true;
                } else {
                    $imtCategory = 'Obesitas Tingkat 2';
                    $imtCritical = true;
                }
            }

            $lp = ($a && $a->lingkar_perut && (float) $a->lingkar_perut > 0) ? round((float) $a->lingkar_perut, 1) : null;
            $lpStatus = '-';
            $lpCritical = false;
            if ($a && $a->is_hamil) {
                $lpStatus = 'Hamil';
            } elseif ($lp !== null) {
                $lpCritical = ($gender === 'L' && $lp > 90) || ($gender === 'P' && $lp > 80);
                $lpStatus = $lpCritical ? 'Obesitas Sentral' : 'Normal';
            }

            $sys = null;
            $dia = null;
            $tdFormatted = null;
            $tdCategory = '-';
            $tdCritical = false;
            if ($a && $a->tekanan_darah && str_contains($a->tekanan_darah, '/')) {
                $parts = array_map('trim', explode('/', $a->tekanan_darah));
                if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                    $s = (int) $parts[0];
                    $d = (int) $parts[1];
                    if ($s > 0 && $d > 0) {
                        $sys = $s;
                        $dia = $d;
                        $tdFormatted = "{$s}/{$d}";
                        if ($s >= 160 || $d >= 100) {
                            $tdCategory = 'Hipertensi Grade 2';
                            $tdCritical = true;
                        } elseif ($s >= 140 || $d >= 90) {
                            $tdCategory = 'Hipertensi Grade 1';
                            $tdCritical = true;
                        } elseif ($s >= 130 || $d >= 85) {
                            $tdCategory = 'Prehipertensi';
                            $tdCritical = true;
                        } else {
                            $tdCategory = 'Normal';
                        }
                    }
                }
            }

            $gd = ($a && $a->gula_darah && (float) $a->gula_darah > 0) ? round((float) $a->gula_darah, 1) : null;
            $gdCategory = '-';
            $gdCritical = false;
            if ($gd !== null) {
                $gdCritical = $a->jenis_gula_darah === 'puasa' ? $gd > 120 : $gd > 200;
                $gdCategory = $gdCritical ? 'Hiperglikemia' : 'Normal';
            }

            $kol = ($a && $a->kolesterol && (float) $a->kolesterol > 0) ? round((float) $a->kolesterol, 1) : null;
            $kolCategory = $kol !== null ? ($kol > 200 ? 'Hiperkolesterolemia' : 'Normal') : '-';
            $kolCritical = $kol !== null && $kol > 200;

            $au = ($a && $a->asam_urat && (float) $a->asam_urat > 0) ? round((float) $a->asam_urat, 2) : null;
            $auCategory = '-';
            $auCritical = false;
            if ($au !== null) {
                $auCritical = ($gender === 'L' && $au > 7) || ($gender === 'P' && $au > 6);
                $auCategory = $auCritical ? 'Hiperurisemia' : 'Normal';
            }

            $hb = ($a && $a->hemoglobin && (float) $a->hemoglobin > 0) ? round((float) $a->hemoglobin, 1) : null;
            $hbCategory = $hb !== null ? ($hb < 12 ? 'Anemia' : 'Normal') : '-';
            $hbCritical = $hb !== null && $hb < 12;

            $tindakLanjutLabel = 'Belum Ada';
            if ($a?->tindak_lanjut === 'edukasi') {
                $tindakLanjutLabel = 'Edukasi';
            } elseif ($a?->tindak_lanjut === 'rawat_jalan') {
                $tindakLanjutLabel = 'Rawat Jalan';
            } elseif ($a?->tindak_lanjut === 'rujuk') {
                $tindakLanjutLabel = 'Kembali ke Faskes 1';
            }

            $history[] = [
                'id' => $rm->id,
                'nomor_kunjungan' => $rm->nomor_kunjungan,
                'tanggal_label' => $tanggalLabel,
                'tinggi_badan' => $a?->tinggi_badan ? (float) $a->tinggi_badan : null,
                'berat_badan' => $a?->berat_badan ? (float) $a->berat_badan : null,
                'imt' => $imt,
                'imt_category' => $imtCategory,
                'imt_critical' => $imtCritical,
                'lingkar_perut' => $lp,
                'lp_status' => $lpStatus,
                'lp_critical' => $lpCritical,
                'tekanan_darah' => $tdFormatted,
                'sistolik' => $sys,
                'diastolik' => $dia,
                'td_category' => $tdCategory,
                'td_critical' => $tdCritical,
                'gula_darah' => $gd,
                'jenis_gula_darah' => $a?->jenis_gula_darah,
                'gd_category' => $gdCategory,
                'gd_critical' => $gdCritical,
                'kolesterol' => $kol,
                'kolesterol_category' => $kolCategory,
                'kolesterol_critical' => $kolCritical,
                'asam_urat' => $au,
                'au_category' => $auCategory,
                'au_critical' => $auCritical,
                'hemoglobin' => $hb,
                'hb_category' => $hbCategory,
                'hb_critical' => $hbCritical,
                'nadi' => $a?->nadi,
                'suhu' => $a?->suhu ? (float) $a->suhu : null,
                'respirasi' => $a?->respirasi,
                'tindak_lanjut' => $a?->tindak_lanjut,
                'tindak_lanjut_label' => $tindakLanjutLabel,
                'keterangan' => $a?->keterangan_tindak_lanjut,
            ];

            $trends[] = [
                'label' => $tanggalLabel,
                'imt' => $imt,
                'sistolik' => $sys,
                'diastolik' => $dia,
                'lingkar_perut' => ($a && $a->is_hamil) ? null : $lp,
                'gula_darah' => $gd,
                'kolesterol' => $kol,
                'asam_urat' => $au,
                'hemoglobin' => $hb,
            ];
        }

        $calcCompare = function (string $field, int $precision = 1) use ($history): array {
            $vals = [];
            foreach ($history as $row) {
                if ($row[$field] !== null) {
                    $vals[] = (float) $row[$field];
                }
            }
            if (count($vals) === 0) {
                return ['first' => null, 'latest' => null, 'delta' => null, 'delta_label' => '-'];
            }
            $first = round($vals[0], $precision);
            $latest = round($vals[count($vals) - 1], $precision);
            if (count($vals) < 2) {
                return ['first' => $first, 'latest' => $latest, 'delta' => null, 'delta_label' => '1 data'];
            }
            $delta = round($latest - $first, $precision);
            $deltaLabel = $delta == 0 ? 'Stabil (0)' : (($delta > 0 ? '+' : '') . $delta);
            return ['first' => $first, 'latest' => $latest, 'delta' => $delta, 'delta_label' => $deltaLabel];
        };

        $bpPairs = [];
        foreach ($history as $row) {
            if ($row['sistolik'] !== null && $row['diastolik'] !== null) {
                $bpPairs[] = ['sys' => $row['sistolik'], 'dia' => $row['diastolik']];
            }
        }
        $bpCompare = ['first' => null, 'latest' => null, 'delta_sys' => null, 'delta_dia' => null, 'delta_label' => '-'];
        if (count($bpPairs) > 0) {
            $firstBp = $bpPairs[0];
            $latestBp = $bpPairs[count($bpPairs) - 1];
            $bpCompare['first'] = "{$firstBp['sys']}/{$firstBp['dia']}";
            $bpCompare['latest'] = "{$latestBp['sys']}/{$latestBp['dia']}";
            if (count($bpPairs) < 2) {
                $bpCompare['delta_label'] = '1 data';
            } else {
                $dSys = $latestBp['sys'] - $firstBp['sys'];
                $dDia = $latestBp['dia'] - $firstBp['dia'];
                $bpCompare['delta_sys'] = $dSys;
                $bpCompare['delta_dia'] = $dDia;
                $sStr = ($dSys > 0 ? '+' : '') . $dSys;
                $dStr = ($dDia > 0 ? '+' : '') . $dDia;
                $bpCompare['delta_label'] = ($dSys === 0 && $dDia === 0) ? 'Stabil (0/0)' : "{$sStr}/{$dStr}";
            }
        }

        return [
            'pasien' => [
                'id' => $pasien->id,
                'nomor_rm' => $pasien->nomor_rm,
                'nama' => $pasien->nama,
                'nik' => $pasien->nik,
                'jenis_kelamin' => $pasien->jenis_kelamin,
                'umur' => $pasien->umur,
                'tipe_pasien' => $pasien->tipe_pasien,
                'tipe_pasien_label' => $typeLabels[$pasien->tipe_pasien] ?? ucfirst((string) $pasien->tipe_pasien),
                'fakultas' => $pasien->fakultas,
                'prodi' => $pasien->prodi,
                'email' => $pasien->email,
            ],
            'summary' => $metrics['summary'],
            'averages' => $metrics['averages'],
            'comparison' => [
                'imt' => $calcCompare('imt', 2),
                'tekanan_darah' => $bpCompare,
                'lingkar_perut' => $calcCompare('lingkar_perut', 1),
                'gula_darah' => $calcCompare('gula_darah', 1),
                'kolesterol' => $calcCompare('kolesterol', 1),
                'asam_urat' => $calcCompare('asam_urat', 2),
                'hemoglobin' => $calcCompare('hemoglobin', 1),
            ],
            'trends' => $trends,
            'history' => $history,
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ];
    }

    private function buildRekapScreeningData(string $startDate, string $endDate, string $tipePasien): array
    {
        $validTypes = ['mahasiswa', 'dosen', 'tendik', 'umum'];
        $tipePasien = in_array($tipePasien, $validTypes, true) ? $tipePasien : 'semua';

        $start = Carbon::parse($startDate);
        $end = Carbon::parse($endDate);
        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }
        $startDate = $start->format('Y-m-d');
        $endDate = $end->format('Y-m-d');

        $query = RekamMedis::with(['pasien', 'anamnesis'])
            ->has('pasien')
            ->where('jenis_layanan', 'screening')
            ->where('status', '!=', RekamMedis::STATUS_BATAL)
            ->whereBetween('tanggal_kunjungan', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->orderBy('tanggal_kunjungan', 'asc');

        if ($tipePasien !== 'semua') {
            $query->whereHas('pasien', fn ($q) => $q->where('tipe_pasien', $tipePasien));
        }

        $records = $query->get();

        $overall = $this->computeScreeningMetrics($records);

        $typeLabels = [
            'mahasiswa' => 'Mahasiswa',
            'dosen' => 'Dosen',
            'tendik' => 'Tendik',
            'umum' => 'Umum',
        ];

        $typesToList = $tipePasien === 'semua' ? $validTypes : [$tipePasien];
        $byTipePasien = [];
        foreach ($typesToList as $type) {
            $subset = $records->filter(fn ($rm) => ($rm->pasien?->tipe_pasien ?? '') === $type);
            $metrics = $this->computeScreeningMetrics($subset);
            $byTipePasien[] = [
                'tipe' => $type,
                'label' => $typeLabels[$type],
                'total_screening' => $metrics['summary']['total_screening'],
                'total_pasien' => $metrics['summary']['total_pasien'],
                'laki_laki' => $metrics['summary']['laki_laki'],
                'perempuan' => $metrics['summary']['perempuan'],
                'persen_dari_total' => $overall['summary']['total_screening'] > 0
                    ? round(($metrics['summary']['total_screening'] / $overall['summary']['total_screening']) * 100, 1)
                    : 0,
                'persen_abnormal' => $metrics['summary']['persen_abnormal'],
                'averages' => $metrics['averages'],
            ];
        }

        // Grouping periode untuk tren
        $diffDays = $start->diffInDays($end);
        $granularity = $diffDays <= 31 ? 'harian' : ($diffDays <= 120 ? 'mingguan' : 'bulanan');
        $monthNames = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];

        $grouped = [];
        foreach ($records as $rm) {
            if (!$rm->tanggal_kunjungan) {
                continue;
            }
            $dt = Carbon::parse($rm->tanggal_kunjungan);
            if ($granularity === 'harian') {
                $key = $dt->format('Y-m-d');
                $label = $dt->format('d') . ' ' . $monthNames[(int) $dt->format('n')];
            } elseif ($granularity === 'mingguan') {
                $weekStart = $dt->copy()->startOfWeek();
                $key = $weekStart->format('Y-m-d');
                $label = $weekStart->format('d') . ' ' . $monthNames[(int) $weekStart->format('n')];
            } else {
                $key = $dt->format('Y-m');
                $label = $monthNames[(int) $dt->format('n')] . ' ' . $dt->format('Y');
            }

            if (!isset($grouped[$key])) {
                $grouped[$key] = ['label' => $label, 'items' => collect()];
            }
            $grouped[$key]['items']->push($rm);
        }
        ksort($grouped);

        $trends = [];
        foreach ($grouped as $key => $bucket) {
            $m = $this->computeScreeningMetrics($bucket['items']);
            $trends[] = [
                'key' => $key,
                'label' => $bucket['label'],
                'total_screening' => $m['summary']['total_screening'],
                'total_pasien' => $m['summary']['total_pasien'],
                'persen_abnormal' => $m['summary']['persen_abnormal'],
                'avg_imt' => $m['averages']['imt']['value'],
                'avg_sistolik' => $m['averages']['tekanan_darah']['sistolik'],
                'avg_diastolik' => $m['averages']['tekanan_darah']['diastolik'],
                'avg_lingkar_perut' => $m['averages']['lingkar_perut']['value'],
                'avg_gula_darah' => $m['averages']['gula_darah']['value'],
                'avg_kolesterol' => $m['averages']['kolesterol']['value'],
                'avg_asam_urat' => $m['averages']['asam_urat']['value'],
                'avg_hemoglobin' => $m['averages']['hemoglobin']['value'],
            ];
        }

        return [
            'summary' => $overall['summary'],
            'averages' => $overall['averages'],
            'distributions' => $overall['distributions'],
            'byTipePasien' => $byTipePasien,
            'trends' => $trends,
            'granularity' => $granularity,
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'tipe_pasien' => $tipePasien,
            ],
            'tipePasienLabel' => $tipePasien === 'semua' ? 'Semua Jenis Pasien' : $typeLabels[$tipePasien],
        ];
    }

    private function computeScreeningMetrics(Collection $records): array
    {
        $totalScreening = $records->count();
        $uniquePatients = $records->pluck('pasien')->filter()->unique('id');
        $totalPasien = $uniquePatients->count();
        $lakiLaki = $uniquePatients->where('jenis_kelamin', 'L')->count();
        $perempuan = $uniquePatients->where('jenis_kelamin', 'P')->count();

        $ages = $uniquePatients->map(fn ($p) => $p->umur)->filter(fn ($age) => $age !== null && $age >= 0)->values();

        $imts = [];
        $tbs = [];
        $bbs = [];
        $systolics = [];
        $diastolics = [];
        $lps = [];
        $gds = [];
        $gdPuasa = [];
        $gdSewaktu = [];
        $kolesterols = [];
        $asamUrats = [];
        $hbs = [];
        $nadis = [];
        $suhus = [];
        $respirasis = [];

        $distImt = [
            'Underweight (<18)' => 0,
            'Normal (18-22.9)' => 0,
            'Overweight (23-24.9)' => 0,
            'Obesitas Tingkat 1 (25-29.9)' => 0,
            'Obesitas Tingkat 2 (>=30)' => 0,
        ];
        $distTd = [
            'Normal (<130/85)' => 0,
            'Prehipertensi (130-139/85-89)' => 0,
            'Hipertensi Grade 1 (140-159/90-99)' => 0,
            'Hipertensi Grade 2 (>=160/100)' => 0,
        ];
        $distLp = [
            'Normal' => 0,
            'Obesitas Sentral' => 0,
            'Hamil' => 0,
        ];
        $distGd = ['Normal' => 0, 'Hiperglikemia' => 0];
        $distKolesterol = ['Normal' => 0, 'Hiperkolesterolemia' => 0];
        $distAsamUrat = ['Normal' => 0, 'Hiperurisemia' => 0];
        $distHb = ['Normal' => 0, 'Anemia' => 0];
        $distTindakLanjut = [
            'Edukasi' => 0,
            'Rawat Jalan' => 0,
            'Kembali ke Faskes 1' => 0,
            'Belum Ada' => 0,
        ];

        $totalDenganAnamnesis = 0;
        $totalAbnormal = 0;

        foreach ($records as $rm) {
            $a = $rm->anamnesis;
            $gender = $rm->pasien?->jenis_kelamin;

            if (!$a) {
                $distTindakLanjut['Belum Ada']++;
                continue;
            }

            $totalDenganAnamnesis++;
            $hasAbnormal = false;

            // Antropometri & IMT
            if ($a->tinggi_badan && (float) $a->tinggi_badan > 0) {
                $tbs[] = (float) $a->tinggi_badan;
            }
            if ($a->berat_badan && (float) $a->berat_badan > 0) {
                $bbs[] = (float) $a->berat_badan;
            }
            if ($a->tinggi_badan && $a->berat_badan && (float) $a->tinggi_badan > 0 && (float) $a->berat_badan > 0) {
                $h = (float) $a->tinggi_badan / 100;
                $bmi = (float) $a->berat_badan / ($h * $h);
                $imts[] = $bmi;

                if ($bmi < 18) {
                    $distImt['Underweight (<18)']++;
                } elseif ($bmi <= 22.9) {
                    $distImt['Normal (18-22.9)']++;
                } elseif ($bmi <= 24.9) {
                    $distImt['Overweight (23-24.9)']++;
                    $hasAbnormal = true;
                } elseif ($bmi <= 29.9) {
                    $distImt['Obesitas Tingkat 1 (25-29.9)']++;
                    $hasAbnormal = true;
                } else {
                    $distImt['Obesitas Tingkat 2 (>=30)']++;
                    $hasAbnormal = true;
                }
            }

            // Lingkar Perut
            if ($a->is_hamil) {
                $distLp['Hamil']++;
            } elseif ($a->lingkar_perut && (float) $a->lingkar_perut > 0) {
                $lpVal = (float) $a->lingkar_perut;
                $lps[] = $lpVal;
                $isObesitasSentral = ($gender === 'L' && $lpVal > 90) || ($gender === 'P' && $lpVal > 80);
                if ($isObesitasSentral) {
                    $distLp['Obesitas Sentral']++;
                    $hasAbnormal = true;
                } else {
                    $distLp['Normal']++;
                }
            }

            // Tekanan Darah
            if ($a->tekanan_darah && str_contains($a->tekanan_darah, '/')) {
                $parts = array_map('trim', explode('/', $a->tekanan_darah));
                if (count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                    $sys = (int) $parts[0];
                    $dia = (int) $parts[1];
                    if ($sys > 0 && $dia > 0) {
                        $systolics[] = $sys;
                        $diastolics[] = $dia;

                        if ($sys >= 160 || $dia >= 100) {
                            $distTd['Hipertensi Grade 2 (>=160/100)']++;
                            $hasAbnormal = true;
                        } elseif ($sys >= 140 || $dia >= 90) {
                            $distTd['Hipertensi Grade 1 (140-159/90-99)']++;
                            $hasAbnormal = true;
                        } elseif ($sys >= 130 || $dia >= 85) {
                            $distTd['Prehipertensi (130-139/85-89)']++;
                            $hasAbnormal = true;
                        } else {
                            $distTd['Normal (<130/85)']++;
                        }
                    }
                }
            }

            // Gula Darah
            if ($a->gula_darah && (float) $a->gula_darah > 0) {
                $gdVal = (float) $a->gula_darah;
                $gds[] = $gdVal;
                if ($a->jenis_gula_darah === 'puasa') {
                    $gdPuasa[] = $gdVal;
                    $isHigh = $gdVal > 120;
                } else {
                    $gdSewaktu[] = $gdVal;
                    $isHigh = $gdVal > 200;
                }
                if ($isHigh) {
                    $distGd['Hiperglikemia']++;
                    $hasAbnormal = true;
                } else {
                    $distGd['Normal']++;
                }
            }

            // Kolesterol
            if ($a->kolesterol && (float) $a->kolesterol > 0) {
                $kolVal = (float) $a->kolesterol;
                $kolesterols[] = $kolVal;
                if ($kolVal > 200) {
                    $distKolesterol['Hiperkolesterolemia']++;
                    $hasAbnormal = true;
                } else {
                    $distKolesterol['Normal']++;
                }
            }

            // Asam Urat
            if ($a->asam_urat && (float) $a->asam_urat > 0) {
                $auVal = (float) $a->asam_urat;
                $asamUrats[] = $auVal;
                $isHighAu = ($gender === 'L' && $auVal > 7) || ($gender === 'P' && $auVal > 6);
                if ($isHighAu) {
                    $distAsamUrat['Hiperurisemia']++;
                    $hasAbnormal = true;
                } else {
                    $distAsamUrat['Normal']++;
                }
            }

            // Hemoglobin
            if ($a->hemoglobin && (float) $a->hemoglobin > 0) {
                $hbVal = (float) $a->hemoglobin;
                $hbs[] = $hbVal;
                if ($hbVal < 12) {
                    $distHb['Anemia']++;
                    $hasAbnormal = true;
                } else {
                    $distHb['Normal']++;
                }
            }

            // Tanda Vital lainnya
            if ($a->nadi && (float) $a->nadi > 0) {
                $nadis[] = (float) $a->nadi;
            }
            if ($a->suhu && (float) $a->suhu > 0) {
                $suhus[] = (float) $a->suhu;
            }
            if ($a->respirasi && (float) $a->respirasi > 0) {
                $respirasis[] = (float) $a->respirasi;
            }

            // Tindak lanjut
            if ($a->tindak_lanjut === 'edukasi') {
                $distTindakLanjut['Edukasi']++;
            } elseif ($a->tindak_lanjut === 'rawat_jalan') {
                $distTindakLanjut['Rawat Jalan']++;
            } elseif ($a->tindak_lanjut === 'rujuk') {
                $distTindakLanjut['Kembali ke Faskes 1']++;
            } else {
                $distTindakLanjut['Belum Ada']++;
            }

            if ($hasAbnormal) {
                $totalAbnormal++;
            }
        }

        $calcStat = function (array $vals, int $precision = 1): array {
            $count = count($vals);
            if ($count === 0) {
                return ['value' => null, 'min' => null, 'max' => null, 'count' => 0];
            }
            return [
                'value' => round(array_sum($vals) / $count, $precision),
                'min' => round(min($vals), $precision),
                'max' => round(max($vals), $precision),
                'count' => $count,
            ];
        };

        $imtStat = $calcStat($imts, 2);
        $imtCategory = '-';
        if ($imtStat['value'] !== null) {
            $v = $imtStat['value'];
            if ($v < 18) $imtCategory = 'Underweight';
            elseif ($v <= 22.9) $imtCategory = 'Normal';
            elseif ($v <= 24.9) $imtCategory = 'Overweight';
            elseif ($v <= 29.9) $imtCategory = 'Obesitas Tingkat 1';
            else $imtCategory = 'Obesitas Tingkat 2';
        }

        $sysStat = $calcStat($systolics, 0);
        $diaStat = $calcStat($diastolics, 0);
        $tdCategory = '-';
        if ($sysStat['value'] !== null && $diaStat['value'] !== null) {
            $s = $sysStat['value'];
            $d = $diaStat['value'];
            if ($s >= 160 || $d >= 100) $tdCategory = 'Hipertensi Grade 2';
            elseif ($s >= 140 || $d >= 90) $tdCategory = 'Hipertensi Grade 1';
            elseif ($s >= 130 || $d >= 85) $tdCategory = 'Prehipertensi';
            else $tdCategory = 'Normal';
        }

        return [
            'summary' => [
                'total_screening' => $totalScreening,
                'total_pasien' => $totalPasien,
                'total_terukur' => $totalDenganAnamnesis,
                'laki_laki' => $lakiLaki,
                'perempuan' => $perempuan,
                'rata_rata_umur' => $ages->count() > 0 ? round($ages->avg(), 1) : null,
                'total_abnormal' => $totalAbnormal,
                'persen_abnormal' => $totalDenganAnamnesis > 0
                    ? round(($totalAbnormal / $totalDenganAnamnesis) * 100, 1)
                    : 0,
            ],
            'averages' => [
                'imt' => array_merge($imtStat, ['category' => $imtCategory]),
                'tinggi_badan' => $calcStat($tbs, 1),
                'berat_badan' => $calcStat($bbs, 1),
                'tekanan_darah' => [
                    'sistolik' => $sysStat['value'],
                    'diastolik' => $diaStat['value'],
                    'formatted' => ($sysStat['value'] !== null && $diaStat['value'] !== null)
                        ? ((int) $sysStat['value'] . '/' . (int) $diaStat['value'])
                        : null,
                    'min_sistolik' => $sysStat['min'],
                    'max_sistolik' => $sysStat['max'],
                    'min_diastolik' => $diaStat['min'],
                    'max_diastolik' => $diaStat['max'],
                    'count' => $sysStat['count'],
                    'category' => $tdCategory,
                ],
                'lingkar_perut' => $calcStat($lps, 1),
                'gula_darah' => array_merge($calcStat($gds, 1), [
                    'puasa_avg' => count($gdPuasa) > 0 ? round(array_sum($gdPuasa) / count($gdPuasa), 1) : null,
                    'puasa_count' => count($gdPuasa),
                    'sewaktu_avg' => count($gdSewaktu) > 0 ? round(array_sum($gdSewaktu) / count($gdSewaktu), 1) : null,
                    'sewaktu_count' => count($gdSewaktu),
                ]),
                'kolesterol' => $calcStat($kolesterols, 1),
                'asam_urat' => $calcStat($asamUrats, 2),
                'hemoglobin' => $calcStat($hbs, 1),
                'nadi' => $calcStat($nadis, 0),
                'suhu' => $calcStat($suhus, 1),
                'respirasi' => $calcStat($respirasis, 0),
            ],
            'distributions' => [
                'imt' => $distImt,
                'tekanan_darah' => $distTd,
                'lingkar_perut' => $distLp,
                'gula_darah' => $distGd,
                'kolesterol' => $distKolesterol,
                'asam_urat' => $distAsamUrat,
                'hemoglobin' => $distHb,
                'tindak_lanjut' => $distTindakLanjut,
            ],
        ];
    }

    public function diagnosis(Request $request)
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        $query = DB::table('pemeriksaans')
            ->join('rekam_medis', 'pemeriksaans.rekam_medis_id', '=', 'rekam_medis.id')
            ->whereNotNull('pemeriksaans.kode_icd10')
            ->where('pemeriksaans.kode_icd10', '!=', '')
            ->whereBetween('rekam_medis.tanggal_kunjungan', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);

        // 10 Penyakit terbanyak
        $topDiagnoses = (clone $query)
            ->select(
                'pemeriksaans.kode_icd10',
                'pemeriksaans.diagnosis_utama',
                DB::raw('COUNT(*) as total_kasus'),
                DB::raw('COUNT(DISTINCT rekam_medis.pasien_id) as total_pasien')
            )
            ->groupBy('pemeriksaans.kode_icd10', 'pemeriksaans.diagnosis_utama')
            ->orderByDesc('total_kasus')
            ->limit(10)
            ->get();

        // Rekapitulasi keseluruhan hasil diagnosis
        $allDiagnoses = (clone $query)
            ->select(
                'pemeriksaans.kode_icd10',
                'pemeriksaans.diagnosis_utama',
                DB::raw('COUNT(*) as total_kasus'),
                DB::raw('COUNT(DISTINCT rekam_medis.pasien_id) as total_pasien')
            )
            ->groupBy('pemeriksaans.kode_icd10', 'pemeriksaans.diagnosis_utama')
            ->orderByDesc('total_kasus')
            ->get();

        // Ringkasan statistik
        $summary = [
            'total_kasus' => $allDiagnoses->sum('total_kasus'),
            'total_pasien' => DB::table('pemeriksaans')
                ->join('rekam_medis', 'pemeriksaans.rekam_medis_id', '=', 'rekam_medis.id')
                ->whereNotNull('pemeriksaans.kode_icd10')
                ->where('pemeriksaans.kode_icd10', '!=', '')
                ->whereBetween('rekam_medis.tanggal_kunjungan', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                ->distinct('rekam_medis.pasien_id')
                ->count('rekam_medis.pasien_id'),
            'total_diagnosis_unik' => $allDiagnoses->count(),
        ];

        return Inertia::render('Laporan/Diagnosis', [
            'topDiagnoses' => $topDiagnoses,
            'allDiagnoses' => $allDiagnoses,
            'summary' => $summary,
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ]);
    }

    public function diagnosisPdf(Request $request)
    {
        $startDate = $request->start_date ?? now()->startOfMonth()->format('Y-m-d');
        $endDate = $request->end_date ?? now()->format('Y-m-d');

        $query = DB::table('pemeriksaans')
            ->join('rekam_medis', 'pemeriksaans.rekam_medis_id', '=', 'rekam_medis.id')
            ->whereNotNull('pemeriksaans.kode_icd10')
            ->where('pemeriksaans.kode_icd10', '!=', '')
            ->whereBetween('rekam_medis.tanggal_kunjungan', [$startDate . ' 00:00:00', $endDate . ' 23:59:59']);

        $topDiagnoses = (clone $query)
            ->select(
                'pemeriksaans.kode_icd10',
                'pemeriksaans.diagnosis_utama',
                DB::raw('COUNT(*) as total_kasus'),
                DB::raw('COUNT(DISTINCT rekam_medis.pasien_id) as total_pasien')
            )
            ->groupBy('pemeriksaans.kode_icd10', 'pemeriksaans.diagnosis_utama')
            ->orderByDesc('total_kasus')
            ->limit(10)
            ->get();

        $allDiagnoses = (clone $query)
            ->select(
                'pemeriksaans.kode_icd10',
                'pemeriksaans.diagnosis_utama',
                DB::raw('COUNT(*) as total_kasus'),
                DB::raw('COUNT(DISTINCT rekam_medis.pasien_id) as total_pasien')
            )
            ->groupBy('pemeriksaans.kode_icd10', 'pemeriksaans.diagnosis_utama')
            ->orderByDesc('total_kasus')
            ->get();

        $summary = [
            'total_kasus' => $allDiagnoses->sum('total_kasus'),
            'total_pasien' => DB::table('pemeriksaans')
                ->join('rekam_medis', 'pemeriksaans.rekam_medis_id', '=', 'rekam_medis.id')
                ->whereNotNull('pemeriksaans.kode_icd10')
                ->where('pemeriksaans.kode_icd10', '!=', '')
                ->whereBetween('rekam_medis.tanggal_kunjungan', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
                ->distinct('rekam_medis.pasien_id')
                ->count('rekam_medis.pasien_id'),
            'total_diagnosis_unik' => $allDiagnoses->count(),
        ];

        $pdf = Pdf::loadView('pdf.laporan-diagnosis', [
            'topDiagnoses' => $topDiagnoses,
            'allDiagnoses' => $allDiagnoses,
            'summary' => $summary,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ]);

        $pdf->setPaper('a4', 'portrait');

        return $pdf->download("Laporan_Diagnosis_ICD_{$startDate}_sampai_{$endDate}.pdf");
    }
}
