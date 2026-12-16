@extends('layouts.public', ['title' => 'बुकिंग की स्थिति देखें', 'noindex' => true])
@section('content')
@include('public.partials.pagehead', ['h' => 'बुकिंग की स्थिति देखें', 'sub' => 'अपना बुकिंग टोकन नंबर लिखकर स्थिति देखें'])
<div class="mx-auto max-w-lg px-4 py-10">
    <div class="card border-deco p-6">
        @if($stage === 'lookup' && config('yatra.status_token_only'))
            <form method="POST" action="{{ route('booking.status.token') }}" class="space-y-4">
                @csrf
                <div><label class="label" for="booking_token">बुकिंग टोकन नंबर</label>
                    <input class="field uppercase" id="booking_token" name="booking_token" value="{{ old('booking_token') }}" placeholder="PGY2027-01" required maxlength="24" autofocus>
                    @error('booking_token')<p class="err">{{ $message }}</p>@enderror</div>
                <button class="btn btn-primary w-full">स्थिति देखें</button>
            </form>
        @elseif($stage === 'lookup')
            <form method="POST" action="{{ route('booking.status.otp') }}" class="space-y-4">
                @csrf
                <div><label class="label" for="booking_token">बुकिंग टोकन नंबर</label>
                    <input class="field uppercase" id="booking_token" name="booking_token" value="{{ old('booking_token') }}" placeholder="PGY2027-01" required maxlength="24">
                    @error('booking_token')<p class="err">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="mobile_number">पंजीकृत मोबाइल नंबर</label>
                    <input class="field" id="mobile_number" name="mobile_number" value="{{ old('mobile_number') }}" inputmode="numeric" maxlength="10" required>
                    @error('mobile_number')<p class="err">{{ $message }}</p>@enderror</div>
                <button class="btn btn-primary w-full">OTP भेजें</button>
            </form>
        @else
            <form method="POST" action="{{ route('booking.status.verify') }}" class="space-y-4">
                @csrf
                <p class="font-semibold">पंजीकृत मोबाइल नंबर पर भेजा गया 6 अंकों का OTP दर्ज करें।</p>
                <div><label class="label" for="otp">OTP</label>
                    <input class="field text-center text-2xl tracking-[0.5em]" id="otp" name="otp" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required autofocus>
                    @error('otp')<p class="err">{{ $message }}</p>@enderror</div>
                <button class="btn btn-primary w-full">सत्यापित करें</button>
            </form>
            <form method="POST" action="{{ route('booking.status.reset') }}" class="mt-3 text-center">@csrf<button class="text-sm font-bold text-saffron-700 underline">दूसरा टोकन / मोबाइल दर्ज करें</button></form>
        @endif
    </div>
    <p class="mt-4 text-center text-sm text-stone-600">सुरक्षा हेतु आपकी जानकारी केवल सत्यापन के बाद ही दिखाई जाती है।</p>
</div>
@endsection
