<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Services\BookingService;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    public function __construct(private BookingService $bookings) {}

    public function create(Request $request)
    {
        $token = (string) Str::uuid();
        $request->session()->put('form_tokens.'.$token, true);

        return view('booking.create', [
            'token' => $token,
            'open' => $this->bookings->bookingsOpen(),
            'seatsLeft' => $this->bookings->seatsLeft(),
        ]);
    }

    public function store(StoreBookingRequest $request)
    {
        $token = $request->input('form_token');

        // Already submitted with this very form (double click / refresh): go to its result.
        if ($done = $request->session()->get('form_done.'.$token)) {
            return redirect()->route('booking.thanks', $done);
        }
        if (! $request->session()->has('form_tokens.'.$token)) {
            return redirect()->route('booking.create')->with('error', 'फॉर्म की अवधि समाप्त हो गई है। कृपया फॉर्म पुनः भरें।');
        }

        $booking = $this->bookings->create(
            $request->safe()->only(['full_name', 'mobile_number', 'age', 'gender', 'address', 'aadhaar_number', 'document_type']),
            $request->file('document')
        );

        $request->session()->forget('form_tokens.'.$token);
        $request->session()->put('form_done.'.$token, $booking->access_key);
        $request->session()->regenerateToken();

        return redirect()->route('booking.thanks', $booking->access_key);
    }

    public function thanks(string $accessKey)
    {
        return view('booking.thanks', ['booking' => $this->find($accessKey)]);
    }

    public function ticketPdf(string $accessKey, PdfService $pdf)
    {
        $booking = $this->find($accessKey);

        return $pdf->ticket($booking)->download('Yatra-Ticket-'.$booking->booking_token.'.pdf');
    }

    public function ticketView(string $accessKey, PdfService $pdf)
    {
        $booking = $this->find($accessKey);

        return $pdf->ticket($booking)->stream('Yatra-Ticket-'.$booking->booking_token.'.pdf');
    }

    public function receiptPdf(string $accessKey, int $payment, PdfService $pdf)
    {
        $booking = $this->find($accessKey);
        $p = $booking->payments()->findOrFail($payment);

        return $pdf->receipt($p)->download('Receipt-'.$p->receipt_number.'.pdf');
    }

    public function receiptView(string $accessKey, int $payment, PdfService $pdf)
    {
        $booking = $this->find($accessKey);
        $p = $booking->payments()->findOrFail($payment);

        return $pdf->receipt($p)->stream('Receipt-'.$p->receipt_number.'.pdf');
    }

    private function find(string $accessKey): Booking
    {
        return Booking::where('access_key', $accessKey)->firstOrFail();
    }
}
