<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Rekapitulasi Keseluruhan Screening Pasien</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9.5px;
            line-height: 1.4;
            color: #1f2937;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0f766e;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header h1 {
            margin: 0;
            font-size: 15px;
            font-weight: bold;
            color: #111827;
        }
        .header h2 {
            margin: 4px 0;
            font-size: 12.5px;
            font-weight: bold;
            color: #0f766e;
        }
        .header p {
            margin: 2px 0;
            font-size: 8.5px;
            color: #4b5563;
        }
        .meta-bar {
            text-align: center;
            margin-bottom: 14px;
            font-size: 9.5px;
            background-color: #f0fdfa;
            border: 1px solid #ccfbf1;
            padding: 6px 10px;
        }
        .section-title {
            font-size: 10.5px;
            font-weight: bold;
            color: #111827;
            margin-top: 14px;
            margin-bottom: 6px;
            border-left: 3px solid #0d9488;
            padding-left: 6px;
            text-transform: uppercase;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .summary-table td {
            padding: 8px 10px;
            text-align: center;
            border: 1px solid #e5e7eb;
            width: 25%;
        }
        .summary-value {
            font-size: 15px;
            font-weight: bold;
            color: #0f766e;
        }
        .summary-label {
            font-size: 8px;
            color: #6b7280;
            text-transform: uppercase;
            margin-top: 2px;
        }
        .summary-sub {
            font-size: 8px;
            color: #4b5563;
            margin-top: 2px;
        }
        table.data th, table.data td {
            border: 1px solid #d1d5db;
            padding: 5px 6px;
            text-align: left;
            font-size: 8.5px;
        }
        table.data th {
            background-color: #f3f4f6;
            font-weight: bold;
            color: #111827;
            text-transform: uppercase;
            font-size: 8px;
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
        .muted {
            color: #6b7280;
            font-size: 8px;
        }
        .two-col {
            width: 100%;
            border-collapse: collapse;
        }
        .two-col > tbody > tr > td {
            width: 50%;
            vertical-align: top;
            padding: 0 4px;
            border: none;
        }
        .two-col > tbody > tr > td:first-child {
            padding-left: 0;
        }
        .two-col > tbody > tr > td:last-child {
            padding-right: 0;
        }
        .footer {
            margin-top: 20px;
            text-align: right;
            font-size: 8.5px;
            color: #4b5563;
        }
        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>KLINIK INSTITUT TEKNOLOGI KALIMANTAN</h1>
        <h2>REKAPITULASI KESELURUHAN SCREENING PASIEN</h2>
        <p>Jl. Soekarno Hatta KM. 15, Karang Joang, Balikpapan Utara</p>
        <p>Telp: +62 811 5390 801 | Email: klinik@itk.ac.id</p>
    </div>

    <div class="meta-bar">
        <strong>Periode:</strong> {{ \Carbon\Carbon::parse($filters['start_date'])->format('d F Y') }} - {{ \Carbon\Carbon::parse($filters['end_date'])->format('d F Y') }}
        &nbsp;|&nbsp;
        <strong>Filter Jenis Pasien:</strong> {{ $tipePasienLabel }}
    </div>

    <table class="summary-table">
        <tr>
            <td>
                <div class="summary-value">{{ $summary['total_screening'] }}</div>
                <div class="summary-label">Total Screening</div>
                <div class="summary-sub">{{ $summary['total_terukur'] }} terukur anamnesis</div>
            </td>
            <td>
                <div class="summary-value" style="color: #2563eb;">{{ $summary['total_pasien'] }}</div>
                <div class="summary-label">Total Pasien Unik</div>
                <div class="summary-sub">L: {{ $summary['laki_laki'] }} | P: {{ $summary['perempuan'] }}</div>
            </td>
            <td>
                <div class="summary-value" style="color: #4f46e5;">{{ $summary['rata_rata_umur'] !== null ? $summary['rata_rata_umur'] . ' Thn' : '-' }}</div>
                <div class="summary-label">Rata-rata Usia</div>
                <div class="summary-sub">Dari pasien terdaftar</div>
            </td>
            <td>
                <div class="summary-value" style="color: #dc2626;">{{ $summary['persen_abnormal'] }}%</div>
                <div class="summary-label">Perlu Perhatian</div>
                <div class="summary-sub">{{ $summary['total_abnormal'] }} dari {{ $summary['total_terukur'] }} screening</div>
            </td>
        </tr>
    </table>

    <div class="section-title">Rata-rata Parameter Hasil Screening</div>
    <table class="data">
        <thead>
            <tr>
                <th>Parameter</th>
                <th class="text-right">Rata-rata</th>
                <th class="text-center">Rentang (Min - Max)</th>
                <th class="text-center">Jumlah Data</th>
                <th>Kategori / Keterangan</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Indeks Massa Tubuh (IMT)</strong></td>
                <td class="text-right">{{ $averages['imt']['value'] !== null ? $averages['imt']['value'] . ' kg/m2' : '-' }}</td>
                <td class="text-center">{{ $averages['imt']['count'] > 0 ? $averages['imt']['min'] . ' - ' . $averages['imt']['max'] : '-' }}</td>
                <td class="text-center">{{ $averages['imt']['count'] }} data</td>
                <td>{{ $averages['imt']['category'] }} (TB: {{ $averages['tinggi_badan']['value'] ?? '-' }} cm, BB: {{ $averages['berat_badan']['value'] ?? '-' }} kg)</td>
            </tr>
            <tr>
                <td><strong>Tekanan Darah (Sistolik/Diastolik)</strong></td>
                <td class="text-right">{{ $averages['tekanan_darah']['formatted'] ? $averages['tekanan_darah']['formatted'] . ' mmHg' : '-' }}</td>
                <td class="text-center">
                    @if($averages['tekanan_darah']['count'] > 0)
                        Sys {{ (int)$averages['tekanan_darah']['min_sistolik'] }}-{{ (int)$averages['tekanan_darah']['max_sistolik'] }} / Dia {{ (int)$averages['tekanan_darah']['min_diastolik'] }}-{{ (int)$averages['tekanan_darah']['max_diastolik'] }}
                    @else
                        -
                    @endif
                </td>
                <td class="text-center">{{ $averages['tekanan_darah']['count'] }} data</td>
                <td>{{ $averages['tekanan_darah']['category'] }}</td>
            </tr>
            <tr>
                <td><strong>Lingkar Perut</strong></td>
                <td class="text-right">{{ $averages['lingkar_perut']['value'] !== null ? $averages['lingkar_perut']['value'] . ' cm' : '-' }}</td>
                <td class="text-center">{{ $averages['lingkar_perut']['count'] > 0 ? $averages['lingkar_perut']['min'] . ' - ' . $averages['lingkar_perut']['max'] : '-' }}</td>
                <td class="text-center">{{ $averages['lingkar_perut']['count'] }} data</td>
                <td>Batas normal: L <= 90 cm, P <= 80 cm (non-hamil)</td>
            </tr>
            <tr>
                <td><strong>Gula Darah</strong></td>
                <td class="text-right">{{ $averages['gula_darah']['value'] !== null ? $averages['gula_darah']['value'] . ' mg/dL' : '-' }}</td>
                <td class="text-center">{{ $averages['gula_darah']['count'] > 0 ? $averages['gula_darah']['min'] . ' - ' . $averages['gula_darah']['max'] : '-' }}</td>
                <td class="text-center">{{ $averages['gula_darah']['count'] }} data</td>
                <td>
                    GDP: {{ $averages['gula_darah']['puasa_avg'] !== null ? $averages['gula_darah']['puasa_avg'] . ' (' . $averages['gula_darah']['puasa_count'] . ')' : '-' }} |
                    GDS: {{ $averages['gula_darah']['sewaktu_avg'] !== null ? $averages['gula_darah']['sewaktu_avg'] . ' (' . $averages['gula_darah']['sewaktu_count'] . ')' : '-' }}
                </td>
            </tr>
            <tr>
                <td><strong>Kolesterol Total</strong></td>
                <td class="text-right">{{ $averages['kolesterol']['value'] !== null ? $averages['kolesterol']['value'] . ' mg/dL' : '-' }}</td>
                <td class="text-center">{{ $averages['kolesterol']['count'] > 0 ? $averages['kolesterol']['min'] . ' - ' . $averages['kolesterol']['max'] : '-' }}</td>
                <td class="text-center">{{ $averages['kolesterol']['count'] }} data</td>
                <td>Normal <= 200 mg/dL</td>
            </tr>
            <tr>
                <td><strong>Asam Urat</strong></td>
                <td class="text-right">{{ $averages['asam_urat']['value'] !== null ? $averages['asam_urat']['value'] . ' mg/dL' : '-' }}</td>
                <td class="text-center">{{ $averages['asam_urat']['count'] > 0 ? $averages['asam_urat']['min'] . ' - ' . $averages['asam_urat']['max'] : '-' }}</td>
                <td class="text-center">{{ $averages['asam_urat']['count'] }} data</td>
                <td>Normal: L <= 7 mg/dL, P <= 6 mg/dL</td>
            </tr>
            <tr>
                <td><strong>Hemoglobin (Hb)</strong></td>
                <td class="text-right">{{ $averages['hemoglobin']['value'] !== null ? $averages['hemoglobin']['value'] . ' g/dL' : '-' }}</td>
                <td class="text-center">{{ $averages['hemoglobin']['count'] > 0 ? $averages['hemoglobin']['min'] . ' - ' . $averages['hemoglobin']['max'] : '-' }}</td>
                <td class="text-center">{{ $averages['hemoglobin']['count'] }} data</td>
                <td>Normal >= 12 g/dL</td>
            </tr>
            <tr>
                <td><strong>Tanda Vital Tambahan (Nadi / Suhu / RR)</strong></td>
                <td class="text-right">
                    {{ $averages['nadi']['value'] !== null ? (int)$averages['nadi']['value'] . ' x/m' : '-' }} /
                    {{ $averages['suhu']['value'] !== null ? $averages['suhu']['value'] . ' C' : '-' }} /
                    {{ $averages['respirasi']['value'] !== null ? (int)$averages['respirasi']['value'] . ' x/m' : '-' }}
                </td>
                <td class="text-center">-</td>
                <td class="text-center">{{ max($averages['nadi']['count'], $averages['suhu']['count'], $averages['respirasi']['count']) }} data</td>
                <td>Nadi ({{ $averages['nadi']['count'] }}), Suhu ({{ $averages['suhu']['count'] }}), Respirasi ({{ $averages['respirasi']['count'] }})</td>
            </tr>
        </tbody>
    </table>

    <div class="section-title">Rekapitulasi Rata-rata Screening Berdasarkan Jenis Pasien</div>
    <table class="data">
        <thead>
            <tr>
                <th>Jenis Pasien</th>
                <th class="text-center">Screening (Pasien)</th>
                <th class="text-right">IMT</th>
                <th class="text-center">Tekanan Darah</th>
                <th class="text-right">LP (cm)</th>
                <th class="text-right">Gula Darah</th>
                <th class="text-right">Kolesterol</th>
                <th class="text-right">Asam Urat</th>
                <th class="text-right">Hb</th>
                <th class="text-right">Abnormal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($byTipePasien as $row)
                <tr>
                    <td><strong>{{ $row['label'] }}</strong> <span class="muted">({{ $row['persen_dari_total'] }}%)</span></td>
                    <td class="text-center">{{ $row['total_screening'] }} ({{ $row['total_pasien'] }} org)</td>
                    <td class="text-right">{{ $row['averages']['imt']['value'] ?? '-' }}</td>
                    <td class="text-center">{{ $row['averages']['tekanan_darah']['formatted'] ?? '-' }}</td>
                    <td class="text-right">{{ $row['averages']['lingkar_perut']['value'] ?? '-' }}</td>
                    <td class="text-right">{{ $row['averages']['gula_darah']['value'] ?? '-' }}</td>
                    <td class="text-right">{{ $row['averages']['kolesterol']['value'] ?? '-' }}</td>
                    <td class="text-right">{{ $row['averages']['asam_urat']['value'] ?? '-' }}</td>
                    <td class="text-right">{{ $row['averages']['hemoglobin']['value'] ?? '-' }}</td>
                    <td class="text-right">{{ $row['persen_abnormal'] }}%</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="section-title">Distribusi Kategori Hasil Screening</div>
    <table class="two-col">
        <tbody>
            <tr>
                <td>
                    <table class="data">
                        <thead>
                            <tr>
                                <th>Kategori IMT</th>
                                <th class="text-right" style="width: 60px;">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($distributions['imt'] as $label => $count)
                                <tr>
                                    <td>{{ $label }}</td>
                                    <td class="text-right"><strong>{{ $count }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <table class="data">
                        <thead>
                            <tr>
                                <th>Lingkar Perut & Tindak Lanjut</th>
                                <th class="text-right" style="width: 60px;">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($distributions['lingkar_perut'] as $label => $count)
                                <tr>
                                    <td>LP: {{ $label }}</td>
                                    <td class="text-right"><strong>{{ $count }}</strong></td>
                                </tr>
                            @endforeach
                            @foreach($distributions['tindak_lanjut'] as $label => $count)
                                <tr>
                                    <td>Tindak Lanjut: {{ $label }}</td>
                                    <td class="text-right"><strong>{{ $count }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </td>
                <td>
                    <table class="data">
                        <thead>
                            <tr>
                                <th>Kategori Tekanan Darah</th>
                                <th class="text-right" style="width: 60px;">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($distributions['tekanan_darah'] as $label => $count)
                                <tr>
                                    <td>{{ $label }}</td>
                                    <td class="text-right"><strong>{{ $count }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <table class="data">
                        <thead>
                            <tr>
                                <th>Hasil Laboratorium Darah</th>
                                <th class="text-right" style="width: 60px;">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>Gula Darah: Normal</td><td class="text-right"><strong>{{ $distributions['gula_darah']['Normal'] }}</strong></td></tr>
                            <tr><td>Gula Darah: Hiperglikemia</td><td class="text-right"><strong>{{ $distributions['gula_darah']['Hiperglikemia'] }}</strong></td></tr>
                            <tr><td>Kolesterol: Normal</td><td class="text-right"><strong>{{ $distributions['kolesterol']['Normal'] }}</strong></td></tr>
                            <tr><td>Kolesterol: Hiperkolesterolemia</td><td class="text-right"><strong>{{ $distributions['kolesterol']['Hiperkolesterolemia'] }}</strong></td></tr>
                            <tr><td>Asam Urat: Normal</td><td class="text-right"><strong>{{ $distributions['asam_urat']['Normal'] }}</strong></td></tr>
                            <tr><td>Asam Urat: Hiperurisemia</td><td class="text-right"><strong>{{ $distributions['asam_urat']['Hiperurisemia'] }}</strong></td></tr>
                            <tr><td>Hemoglobin: Normal</td><td class="text-right"><strong>{{ $distributions['hemoglobin']['Normal'] }}</strong></td></tr>
                            <tr><td>Hemoglobin: Anemia</td><td class="text-right"><strong>{{ $distributions['hemoglobin']['Anemia'] }}</strong></td></tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    @if(count($trends) > 0)
        <div class="section-title">Tren Hasil Screening ({{ ucfirst($granularity) }})</div>
        <table class="data">
            <thead>
                <tr>
                    <th>Periode</th>
                    <th class="text-center">Screening (Pasien)</th>
                    <th class="text-right">IMT</th>
                    <th class="text-center">TD (mmHg)</th>
                    <th class="text-right">LP (cm)</th>
                    <th class="text-right">Gula Darah</th>
                    <th class="text-right">Kolesterol</th>
                    <th class="text-right">Asam Urat</th>
                    <th class="text-right">Hb</th>
                    <th class="text-right">Abnormal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($trends as $row)
                    <tr>
                        <td><strong>{{ $row['label'] }}</strong></td>
                        <td class="text-center">{{ $row['total_screening'] }} ({{ $row['total_pasien'] }})</td>
                        <td class="text-right">{{ $row['avg_imt'] ?? '-' }}</td>
                        <td class="text-center">{{ ($row['avg_sistolik'] !== null && $row['avg_diastolik'] !== null) ? ((int)$row['avg_sistolik'] . '/' . (int)$row['avg_diastolik']) : '-' }}</td>
                        <td class="text-right">{{ $row['avg_lingkar_perut'] ?? '-' }}</td>
                        <td class="text-right">{{ $row['avg_gula_darah'] ?? '-' }}</td>
                        <td class="text-right">{{ $row['avg_kolesterol'] ?? '-' }}</td>
                        <td class="text-right">{{ $row['avg_asam_urat'] ?? '-' }}</td>
                        <td class="text-right">{{ $row['avg_hemoglobin'] ?? '-' }}</td>
                        <td class="text-right">{{ $row['persen_abnormal'] }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <div class="footer">
        <p>Dicetak pada: {{ now()->format('d F Y H:i') }} WITA</p>
    </div>
</body>
</html>
