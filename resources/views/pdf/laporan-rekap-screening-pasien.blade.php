<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Rekapitulasi Screening Pasien - {{ $pasien['nama'] }}</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9px;
            line-height: 1.4;
            color: #1f2937;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0f766e;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .header h1 {
            margin: 0;
            font-size: 15px;
            font-weight: bold;
            color: #111827;
        }
        .header h2 {
            margin: 4px 0;
            font-size: 12px;
            font-weight: bold;
            color: #0f766e;
        }
        .header p {
            margin: 2px 0;
            font-size: 8.5px;
            color: #4b5563;
        }
        .period-bar {
            text-align: center;
            background-color: #f0fdfa;
            border: 1px solid #ccfbf1;
            padding: 6px 10px;
            margin-bottom: 12px;
            font-size: 9.5px;
        }
        .identity-box {
            border: 1px solid #d1d5db;
            background-color: #f9fafb;
            padding: 8px 10px;
            margin-bottom: 12px;
        }
        .identity-table {
            width: 100%;
            border-collapse: collapse;
        }
        .identity-table td {
            padding: 2.5px 4px;
            font-size: 8.5px;
            vertical-align: top;
        }
        .id-label {
            color: #4b5563;
            width: 16%;
            font-weight: bold;
        }
        .id-val {
            color: #111827;
            width: 34%;
        }
        .section-title {
            font-size: 10px;
            font-weight: bold;
            color: #111827;
            margin-top: 12px;
            margin-bottom: 6px;
            border-left: 3px solid #0d9488;
            padding-left: 6px;
            text-transform: uppercase;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        table.data th, table.data td {
            border: 1px solid #d1d5db;
            padding: 5px 6px;
            text-align: left;
            font-size: 8px;
            vertical-align: top;
        }
        table.data th {
            background-color: #f3f4f6;
            font-weight: bold;
            color: #111827;
            text-transform: uppercase;
            font-size: 7.5px;
        }
        table.data tr:nth-child(even) td {
            background-color: #f9fafb;
        }
        .text-center {
            text-align: center !important;
        }
        .text-right {
            text-align: right !important;
        }
        .critical {
            color: #b91c1c;
            font-weight: bold;
        }
        .normal {
            color: #047857;
            font-weight: bold;
        }
        .muted {
            color: #6b7280;
            font-size: 7.5px;
        }
        .footer {
            margin-top: 18px;
            text-align: right;
            font-size: 8.5px;
            color: #4b5563;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>KLINIK INSTITUT TEKNOLOGI KALIMANTAN</h1>
        <h2>REKAPITULASI &amp; TREN HASIL SCREENING PASIEN</h2>
        <p>Jl. Soekarno Hatta KM. 15, Karang Joang, Balikpapan Utara</p>
        <p>Telp: +62 811 5390 801 | Email: klinik@itk.ac.id</p>
    </div>

    <div class="period-bar">
        <strong>Periode Screening:</strong>
        {{ \Carbon\Carbon::parse($filters['start_date'])->format('d F Y') }} - {{ \Carbon\Carbon::parse($filters['end_date'])->format('d F Y') }}
        &nbsp;|&nbsp;
        <strong>Total Kunjungan Screening:</strong> {{ $summary['total_screening'] }} kali
    </div>

    <div class="identity-box">
        <table class="identity-table">
            <tr>
                <td class="id-label">Nama Pasien</td>
                <td class="id-val">: <strong>{{ $pasien['nama'] }}</strong></td>
                <td class="id-label">No. Rekam Medis</td>
                <td class="id-val">: {{ $pasien['nomor_rm'] }}</td>
            </tr>
            <tr>
                <td class="id-label">Jenis Pasien</td>
                <td class="id-val">: {{ $pasien['tipe_pasien_label'] }}</td>
                <td class="id-label">Jenis Kelamin / Usia</td>
                <td class="id-val">: {{ $pasien['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' }} / {{ $pasien['umur'] !== null ? $pasien['umur'] . ' Thn' : '-' }}</td>
            </tr>
            <tr>
                <td class="id-label">{{ $pasien['tipe_pasien'] === 'tendik' ? 'Unit Kerja' : 'Fakultas / Prodi' }}</td>
                <td class="id-val">
                    :
                    @if($pasien['tipe_pasien'] === 'tendik')
                        {{ $pasien['fakultas'] ?: '-' }}
                    @else
                        {{ $pasien['fakultas'] ?: '-' }}{{ $pasien['prodi'] ? ' / ' . $pasien['prodi'] : '' }}
                    @endif
                </td>
                <td class="id-label">Email</td>
                <td class="id-val">: {{ $pasien['email'] ?: '-' }}</td>
            </tr>
        </table>
    </div>

    <div class="section-title">Ringkasan Rata-rata &amp; Perkembangan (Awal vs Terakhir)</div>
    <table class="data">
        <thead>
            <tr>
                <th>Parameter</th>
                <th class="text-right">Rata-rata</th>
                <th class="text-center">Hasil Pertama</th>
                <th class="text-center">Hasil Terakhir</th>
                <th class="text-center">Perubahan</th>
                <th>Kategori Rata-rata / Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Indeks Massa Tubuh (IMT)</strong></td>
                <td class="text-right">{{ $averages['imt']['value'] !== null ? $averages['imt']['value'] . ' kg/m2' : '-' }}</td>
                <td class="text-center">{{ $comparison['imt']['first'] !== null ? $comparison['imt']['first'] : '-' }}</td>
                <td class="text-center">{{ $comparison['imt']['latest'] !== null ? $comparison['imt']['latest'] : '-' }}</td>
                <td class="text-center">{{ $comparison['imt']['delta_label'] }}</td>
                <td>{{ $averages['imt']['category'] }} ({{ $averages['imt']['count'] }} data)</td>
            </tr>
            <tr>
                <td><strong>Tekanan Darah (mmHg)</strong></td>
                <td class="text-right">{{ $averages['tekanan_darah']['formatted'] ?? '-' }}</td>
                <td class="text-center">{{ $comparison['tekanan_darah']['first'] ?? '-' }}</td>
                <td class="text-center">{{ $comparison['tekanan_darah']['latest'] ?? '-' }}</td>
                <td class="text-center">{{ $comparison['tekanan_darah']['delta_label'] }}</td>
                <td>{{ $averages['tekanan_darah']['category'] }} ({{ $averages['tekanan_darah']['count'] }} data)</td>
            </tr>
            <tr>
                <td><strong>Lingkar Perut (cm)</strong></td>
                <td class="text-right">{{ $averages['lingkar_perut']['value'] !== null ? $averages['lingkar_perut']['value'] . ' cm' : '-' }}</td>
                <td class="text-center">{{ $comparison['lingkar_perut']['first'] !== null ? $comparison['lingkar_perut']['first'] : '-' }}</td>
                <td class="text-center">{{ $comparison['lingkar_perut']['latest'] !== null ? $comparison['lingkar_perut']['latest'] : '-' }}</td>
                <td class="text-center">{{ $comparison['lingkar_perut']['delta_label'] }}</td>
                <td>Normal: L &lt;= 90 cm, P &lt;= 80 cm ({{ $averages['lingkar_perut']['count'] }} data)</td>
            </tr>
            <tr>
                <td><strong>Gula Darah (mg/dL)</strong></td>
                <td class="text-right">{{ $averages['gula_darah']['value'] !== null ? $averages['gula_darah']['value'] : '-' }}</td>
                <td class="text-center">{{ $comparison['gula_darah']['first'] !== null ? $comparison['gula_darah']['first'] : '-' }}</td>
                <td class="text-center">{{ $comparison['gula_darah']['latest'] !== null ? $comparison['gula_darah']['latest'] : '-' }}</td>
                <td class="text-center">{{ $comparison['gula_darah']['delta_label'] }}</td>
                <td>GDP &lt;= 120, GDS &lt;= 200 mg/dL ({{ $averages['gula_darah']['count'] }} data)</td>
            </tr>
            <tr>
                <td><strong>Kolesterol Total (mg/dL)</strong></td>
                <td class="text-right">{{ $averages['kolesterol']['value'] !== null ? $averages['kolesterol']['value'] : '-' }}</td>
                <td class="text-center">{{ $comparison['kolesterol']['first'] !== null ? $comparison['kolesterol']['first'] : '-' }}</td>
                <td class="text-center">{{ $comparison['kolesterol']['latest'] !== null ? $comparison['kolesterol']['latest'] : '-' }}</td>
                <td class="text-center">{{ $comparison['kolesterol']['delta_label'] }}</td>
                <td>Normal &lt;= 200 mg/dL ({{ $averages['kolesterol']['count'] }} data)</td>
            </tr>
            <tr>
                <td><strong>Asam Urat (mg/dL)</strong></td>
                <td class="text-right">{{ $averages['asam_urat']['value'] !== null ? $averages['asam_urat']['value'] : '-' }}</td>
                <td class="text-center">{{ $comparison['asam_urat']['first'] !== null ? $comparison['asam_urat']['first'] : '-' }}</td>
                <td class="text-center">{{ $comparison['asam_urat']['latest'] !== null ? $comparison['asam_urat']['latest'] : '-' }}</td>
                <td class="text-center">{{ $comparison['asam_urat']['delta_label'] }}</td>
                <td>Normal: L &lt;= 7, P &lt;= 6 mg/dL ({{ $averages['asam_urat']['count'] }} data)</td>
            </tr>
            <tr>
                <td><strong>Hemoglobin (g/dL)</strong></td>
                <td class="text-right">{{ $averages['hemoglobin']['value'] !== null ? $averages['hemoglobin']['value'] : '-' }}</td>
                <td class="text-center">{{ $comparison['hemoglobin']['first'] !== null ? $comparison['hemoglobin']['first'] : '-' }}</td>
                <td class="text-center">{{ $comparison['hemoglobin']['latest'] !== null ? $comparison['hemoglobin']['latest'] : '-' }}</td>
                <td class="text-center">{{ $comparison['hemoglobin']['delta_label'] }}</td>
                <td>Normal &gt;= 12 g/dL ({{ $averages['hemoglobin']['count'] }} data)</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">Riwayat Detail Screening Pasien pada Periode Terpilih</div>
    <table class="data">
        <thead>
            <tr>
                <th class="text-center" style="width: 24px;">No</th>
                <th style="width: 78px;">Tanggal</th>
                <th>IMT (TB/BB)</th>
                <th>Lingkar Perut</th>
                <th>Tekanan Darah</th>
                <th>Gula Darah</th>
                <th>Kolesterol</th>
                <th>Asam Urat</th>
                <th>Hb</th>
                <th>Tindak Lanjut</th>
            </tr>
        </thead>
        <tbody>
            @forelse($history as $idx => $item)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $item['tanggal_label'] }}</strong><br>
                        <span class="muted">{{ $item['nomor_kunjungan'] }}</span>
                    </td>
                    <td>
                        <span class="{{ $item['imt_critical'] ? 'critical' : '' }}">{{ $item['imt'] ?? '-' }}</span><br>
                        <span class="muted">{{ $item['imt_category'] }}</span>
                    </td>
                    <td>
                        <span class="{{ $item['lp_critical'] ? 'critical' : '' }}">{{ $item['lingkar_perut'] !== null ? $item['lingkar_perut'] . ' cm' : '-' }}</span><br>
                        <span class="muted">{{ $item['lp_status'] }}</span>
                    </td>
                    <td>
                        <span class="{{ $item['td_critical'] ? 'critical' : '' }}">{{ $item['tekanan_darah'] ?? '-' }}</span><br>
                        <span class="muted">{{ $item['td_category'] }}</span>
                    </td>
                    <td>
                        <span class="{{ $item['gd_critical'] ? 'critical' : '' }}">{{ $item['gula_darah'] !== null ? $item['gula_darah'] : '-' }}</span><br>
                        <span class="muted">{{ $item['gd_category'] }}</span>
                    </td>
                    <td>
                        <span class="{{ $item['kolesterol_critical'] ? 'critical' : '' }}">{{ $item['kolesterol'] !== null ? $item['kolesterol'] : '-' }}</span><br>
                        <span class="muted">{{ $item['kolesterol_category'] }}</span>
                    </td>
                    <td>
                        <span class="{{ $item['au_critical'] ? 'critical' : '' }}">{{ $item['asam_urat'] !== null ? $item['asam_urat'] : '-' }}</span><br>
                        <span class="muted">{{ $item['au_category'] }}</span>
                    </td>
                    <td>
                        <span class="{{ $item['hb_critical'] ? 'critical' : '' }}">{{ $item['hemoglobin'] !== null ? $item['hemoglobin'] : '-' }}</span><br>
                        <span class="muted">{{ $item['hb_category'] }}</span>
                    </td>
                    <td>
                        <strong>{{ $item['tindak_lanjut_label'] }}</strong>
                        @if($item['keterangan'])
                            <br><span class="muted">{{ $item['keterangan'] }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center">Tidak ada riwayat screening pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <p>Dicetak pada: {{ now()->format('d F Y H:i') }} WITA</p>
    </div>
</body>
</html>
