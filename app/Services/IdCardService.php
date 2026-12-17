<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\YatraSchedule;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Support\Collection;

/**
 * Yatri ID cards (92 x 130 mm). Contains only what the registration ticket already shows:
 * name, token, seat, mobile, age/gender, MASKED Aadhaar, schedule, organiser contact, verification QR.
 * Never the full Aadhaar number or the uploaded document.
 */
class IdCardService
{
    /** Cards per PDF — keeps PHP memory / time sensible. */
    public const CHUNK = 100;

    public function __construct(private PdfService $pdf) {}

    /** @param Collection<int, Booking> $bookings */
    private function data(Collection $bookings, string $layout, bool $html = false): array
    {
        // The browser preview cannot read local file paths, so embed the images; DomPDF reads the files directly.
        $img = fn (string $path) => $html ? 'data:image/'.(str_ends_with(strtolower($path), '.png') ? 'png' : 'jpeg').';base64,'.base64_encode((string) file_get_contents($path)) : $path;

        $items = $bookings->map(fn (Booking $b) => [
            'b' => $b,
            'qr' => $this->pdf->qrDataUri(url('/admin/verify/'.$b->booking_token)),
        ])->values();

        return [
            'items' => $items, 'layout' => $layout,
            'schedule' => YatraSchedule::active()->ordered()->get(),
            'logo' => $img($this->pdf->logoPath()), 'banner' => $img($this->pdf->bannerPath()),
        ];
    }

    public function html(Collection $bookings, string $layout = 'single'): string
    {
        return view('pdf.idcards', $this->data($bookings, $layout, true) + ['html' => true])->render();
    }

    /** $layout "single": one card per page (front, back); "sheet": 4 cards per A4 page, fronts then matching backs. */
    public function pdf(Collection $bookings, string $layout = 'single'): DomPdf
    {
        @set_time_limit(180);
        @ini_set('memory_limit', '768M');

        $pdf = Pdf::loadView('pdf.idcards', $this->data($bookings, $layout));

        return $layout === 'sheet' ? $pdf->setPaper('a4', 'portrait') : $pdf->setPaper([0, 0, 261, 364]);
    }
}
