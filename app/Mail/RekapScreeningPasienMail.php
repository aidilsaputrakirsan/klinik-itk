<?php

namespace App\Mail;

use App\Models\Pasien;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RekapScreeningPasienMail extends Mailable
{
    use Queueable, SerializesModels;

    public Pasien $pasien;
    public array $rekapData;
    public string $pdfData;

    public function __construct(Pasien $pasien, array $rekapData, string $pdfData)
    {
        $this->pasien = $pasien;
        $this->rekapData = $rekapData;
        $this->pdfData = $pdfData;
    }

    public function envelope(): Envelope
    {
        $start = Carbon::parse($this->rekapData['filters']['start_date'])->format('d/m/Y');
        $end = Carbon::parse($this->rekapData['filters']['end_date'])->format('d/m/Y');

        return new Envelope(
            subject: "Rekapitulasi & Tren Screening Klinik ITK - {$this->pasien->nama} ({$start} - {$end})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.rekap_screening_pasien',
        );
    }

    /**
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $this->pasien->nama);
        $start = $this->rekapData['filters']['start_date'];
        $end = $this->rekapData['filters']['end_date'];

        return [
            Attachment::fromData(
                fn () => $this->pdfData,
                "Rekapitulasi_Screening_{$safeName}_{$start}_sampai_{$end}.pdf"
            )->withMime('application/pdf'),
        ];
    }
}
