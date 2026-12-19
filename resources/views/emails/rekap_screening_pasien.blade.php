<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekapitulasi &amp; Tren Hasil Screening Klinik ITK</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #1f2937;
            max-width: 620px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0f766e;
            padding-bottom: 12px;
            margin-bottom: 20px;
        }
        .header h2 {
            margin: 0;
            color: #0f766e;
        }
        .header p {
            margin: 4px 0 0;
            font-size: 12px;
            color: #6b7280;
        }
        .summary-box {
            background-color: #f0fdfa;
            border: 1px solid #ccfbf1;
            border-radius: 8px;
            padding: 14px;
            margin: 16px 0;
        }
        .summary-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .summary-table td {
            padding: 5px 6px;
            border-bottom: 1px solid #e5e7eb;
        }
        .summary-table tr:last-child td {
            border-bottom: none;
        }
        .label {
            color: #4b5563;
            width: 48%;
        }
        .value {
            font-weight: bold;
            color: #111827;
        }
        .footer {
            font-size: 12px;
            color: #6b7280;
            border-top: 1px solid #e5e7eb;
            padding-top: 12px;
            margin-top: 24px;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <h2>Klinik Institut Teknologi Kalimantan</h2>
        <p>Rekapitulasi dan Tren Hasil Screening Kesehatan</p>
    </div>

    <p>Yth. <strong>{{ $pasien->nama }}</strong>,</p>

    <p>Semoga Anda selalu dalam keadaan sehat.</p>

    <p>
        Bersama email ini, kami lampirkan dokumen <strong>Rekapitulasi &amp; Tren Hasil Screening Kesehatan</strong>
        Anda pada periode
        <strong>{{ \Carbon\Carbon::parse($rekapData['filters']['start_date'])->format('d F Y') }}</strong>
        sampai
        <strong>{{ \Carbon\Carbon::parse($rekapData['filters']['end_date'])->format('d F Y') }}</strong>
        di Klinik ITK.
    </p>

    <div class="summary-box">
        <table class="summary-table">
            <tr>
                <td class="label">Total Kunjungan Screening</td>
                <td class="value">{{ $rekapData['summary']['total_screening'] }} kali</td>
            </tr>
            <tr>
                <td class="label">Rata-rata IMT</td>
                <td class="value">
                    {{ $rekapData['averages']['imt']['value'] !== null ? $rekapData['averages']['imt']['value'] . ' kg/m2 (' . $rekapData['averages']['imt']['category'] . ')' : '-' }}
                </td>
            </tr>
            <tr>
                <td class="label">Rata-rata Tekanan Darah</td>
                <td class="value">
                    {{ $rekapData['averages']['tekanan_darah']['formatted'] ? $rekapData['averages']['tekanan_darah']['formatted'] . ' mmHg (' . $rekapData['averages']['tekanan_darah']['category'] . ')' : '-' }}
                </td>
            </tr>
            <tr>
                <td class="label">Rata-rata Gula Darah</td>
                <td class="value">
                    {{ $rekapData['averages']['gula_darah']['value'] !== null ? $rekapData['averages']['gula_darah']['value'] . ' mg/dL' : '-' }}
                </td>
            </tr>
            <tr>
                <td class="label">Rata-rata Kolesterol</td>
                <td class="value">
                    {{ $rekapData['averages']['kolesterol']['value'] !== null ? $rekapData['averages']['kolesterol']['value'] . ' mg/dL' : '-' }}
                </td>
            </tr>
            <tr>
                <td class="label">Rata-rata Asam Urat / Hemoglobin</td>
                <td class="value">
                    {{ $rekapData['averages']['asam_urat']['value'] !== null ? $rekapData['averages']['asam_urat']['value'] . ' mg/dL' : '-' }}
                    /
                    {{ $rekapData['averages']['hemoglobin']['value'] !== null ? $rekapData['averages']['hemoglobin']['value'] . ' g/dL' : '-' }}
                </td>
            </tr>
        </table>
    </div>

    <p>
        Silakan unduh dan tinjau lampiran PDF pada email ini untuk melihat rincian perkembangan setiap kunjungan screening Anda.
        Jika terdapat hasil yang perlu perhatian atau keluhan kesehatan, silakan berkonsultasi kembali dengan tim medis Klinik ITK.
    </p>

    <p>
        Terima kasih,<br>
        <strong>Tim Klinik ITK</strong>
    </p>

    <div class="footer">
        <p>Email ini dikirim secara otomatis oleh Sistem Informasi Klinik ITK. Mohon untuk tidak membalas email ini.</p>
    </div>
</body>
</html>
