<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\SmsSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class StatusController extends Controller
{
    public function form()
    {
        return view('booking.status', ['stage' => session('status_lookup') ? 'otp' : 'lookup']);
    }

    /** Token-only lookup: limited, masked result (no name, no downloads). Same reply whether or not it exists. */
    public function tokenLookup(Request $request)
    {
        abort_unless(config('yatra.status_token_only'), 404);
        $data = $request->validate(['booking_token' => ['required', 'string', 'max:24']], ['booking_token.required' => 'कृपया बुकिंग टोकन नंबर लिखें।']);
        $booking = Booking::where('booking_token', strtoupper(trim($data['booking_token'])))->first();
        if (! $booking) {
            return back()->withInput()->withErrors(['booking_token' => 'यह टोकन नंबर नहीं मिला। कृपया टोकन जाँचकर पुनः प्रयास करें।']);
        }
        $request->session()->put('status_booking', ['id' => $booking->id, 'until' => now()->addMinutes(30)->timestamp, 'limited' => true]);

        return redirect()->route('booking.result');
    }

    /** Step 1: token + mobile -> send OTP. Response is identical whether or not a match exists. */
    public function sendOtp(Request $request, SmsSender $sms)
    {
        $data = $request->validate([
            'booking_token' => ['required', 'string', 'max:24'],
            'mobile_number' => ['required', 'digits:10'],
        ], [
            'booking_token.required' => 'कृपया बुकिंग टोकन नंबर लिखें।',
            'mobile_number.required' => 'कृपया पंजीकृत मोबाइल नंबर लिखें।',
            'mobile_number.digits' => 'मोबाइल नंबर 10 अंकों का होना चाहिए।',
        ]);
        $token = strtoupper(trim($data['booking_token']));

        $booking = Booking::where('booking_token', $token)->where('mobile_number', $data['mobile_number'])->first();
        if ($booking) {
            $otp = (string) random_int(100000, 999999);
            Cache::put('status_otp:'.$booking->id, ['hash' => Hash::make($otp), 'tries' => 0], now()->addMinutes(10));
            $sms->send($booking->mobile_number, "आपका बुकिंग सत्यापन OTP {$otp} है। 10 मिनट के लिए मान्य। - ".setting('org_name'));
        }
        $request->session()->put('status_lookup', ['token' => $token, 'mobile' => $data['mobile_number']]);

        return redirect()->route('booking.status')->with('success', 'यदि विवरण सही है, तो पंजीकृत मोबाइल नंबर पर OTP भेज दिया गया है।');
    }

    /** Step 2: verify OTP. */
    public function verify(Request $request)
    {
        $request->validate(['otp' => ['required', 'digits:6']], ['otp.required' => 'कृपया OTP लिखें।', 'otp.digits' => 'OTP 6 अंकों का होता है।']);
        $lookup = $request->session()->get('status_lookup');
        if (! $lookup) {
            return redirect()->route('booking.status');
        }

        $booking = Booking::where('booking_token', $lookup['token'])->where('mobile_number', $lookup['mobile'])->first();
        $entry = $booking ? Cache::get('status_otp:'.$booking->id) : null;

        if (! $entry || $entry['tries'] >= 5 || ! Hash::check($request->input('otp'), $entry['hash'])) {
            if ($entry) {
                $entry['tries']++;
                Cache::put('status_otp:'.$booking->id, $entry, now()->addMinutes(10));
            }

            return back()->withErrors(['otp' => 'OTP गलत है अथवा समाप्त हो चुका है। कृपया पुनः प्रयास करें।']);
        }

        Cache::forget('status_otp:'.$booking->id);
        $request->session()->forget('status_lookup');
        $request->session()->regenerate();
        $request->session()->put('status_booking', ['id' => $booking->id, 'until' => now()->addMinutes(30)->timestamp]);

        return redirect()->route('booking.result');
    }

    public function reset(Request $request)
    {
        $request->session()->forget('status_lookup');

        return redirect()->route('booking.status');
    }

    public function result(Request $request)
    {
        $s = $request->session()->get('status_booking');
        if (! $s || $s['until'] < now()->timestamp) {
            $request->session()->forget('status_booking');

            return redirect()->route('booking.status')->with('error', 'कृपया पुनः सत्यापन करें।');
        }

        return view('booking.result', ['booking' => Booking::with('payments')->findOrFail($s['id']), 'limited' => (bool) ($s['limited'] ?? false)]);
    }

    /** Secure private access link (bearer key shown only to the passenger after registration). */
    public function privateLink(string $accessKey)
    {
        return view('booking.result', ['booking' => Booking::with('payments')->where('access_key', $accessKey)->firstOrFail(), 'limited' => false]);
    }
}
