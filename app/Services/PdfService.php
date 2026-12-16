<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\YatraSchedule;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;

class PdfService
{
    public function qrDataUri(string $text): string
    {
        $result = (new Builder(writer: new PngWriter, data: $text, size: 200, margin: 4))->build();

        return $result->getDataUri();
    }

    public function logoPath(): string
    {
        $logo = setting('logo');
        if ($logo && is_file(storage_path('app/public/'.$logo)) && preg_match('/\.(png|jpe?g)$/i', $logo)) {
            return storage_path('app/public/'.$logo);
        }

        return public_path('images/emblem.png');
    }

    public function bannerPath(): string
    {
        $b = setting('banner');
        if ($b && is_file(storage_path('app/public/'.$b)) && preg_match('/\.(png|jpe?g)$/i', $b)) {
            return storage_path('app/public/'.$b);
        }

        return public_path('images/emblem.png');
    }

    public function ticket(Booking $booking): DomPdf
    {
        $schedule = YatraSchedule::active()->ordered()->get();
        $qr = $this->qrDataUri(url('/admin/verify/'.$booking->booking_token));

        return Pdf::loadView('pdf.ticket', [
            'booking' => $booking, 'schedule' => $schedule, 'qr' => $qr,
            'logo' => $this->logoPath(), 'banner' => $this->bannerPath(),
        ])->setPaper('a4');
    }

    public function receipt(Payment $payment): DomPdf
    {
        $booking = $payment->booking;
        // Running totals as of this receipt.
        $paidToDate = (float) $booking->payments()->where('id', '<=', $payment->id)->sum('amount');
        $balanceAfter = max(0, $booking->payable - $paidToDate);

        return Pdf::loadView('pdf.receipt', [
            'payment' => $payment, 'booking' => $booking, 'paidToDate' => $paidToDate,
            'balanceAfter' => $balanceAfter, 'logo' => $this->logoPath(),
        ])->setPaper('a4');
    }
}
