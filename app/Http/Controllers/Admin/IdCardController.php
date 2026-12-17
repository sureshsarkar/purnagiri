<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Services\IdCardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class IdCardController extends Controller
{
    /** One passenger's ID card (front + back). ?format=html opens a printable browser page instead of the PDF. */
    public function show(Request $request, Booking $booking, IdCardService $cards)
    {
        Gate::authorize('ticketDownload', $booking);   // permission tickets.download + record-level scope
        if ($booking->booking_status === 'cancelled') {
            return back()->with('error', 'रद्द बुकिंग के लिए ID कार्ड नहीं बनता।');
        }
        AuditLog::record('idcard.downloaded', $booking);
        $one = collect([$booking]);

        if ($request->input('format') === 'html') {
            return response($cards->html($one, 'single'));
        }

        return $cards->pdf($one, 'single')->stream('Yatra-ID-Card-'.$booking->booking_token.'.pdf');
    }
}
