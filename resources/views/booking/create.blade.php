@extends('layouts.public', ['title' => 'यात्रा टिकट बुक करें'])
@section('content')
@include('public.partials.pagehead', ['h' => 'यात्रा टिकट बुक करें', 'sub' => 'सरल पंजीकरण — कोई लॉगिन आवश्यक नहीं', 'compact' => true])
@php $collect = \App\Models\Setting::flag('collect_identity'); $idReq = \App\Models\Setting::flag('identity_required'); $aadhaarNo = \App\Models\Setting::flag('identity_allow_aadhaar_number'); @endphp
<div class="mx-auto max-w-3xl px-4 py-4">
    @if(! $open)
        <div class="card border-red-300 bg-red-50 p-6 text-center text-lg font-bold text-red-800">क्षमा करें, वर्तमान में बुकिंग बंद है{{ $seatsLeft === 0 ? ' (सभी सीटें भर चुकी हैं)' : '' }}। कृपया आयोजक से संपर्क करें: {{ $site['organizer_mobile'] }}</div>
    @else
    @if($seatsLeft !== null)<p class="mb-2 text-center text-sm font-bold text-saffron-700">शेष सीटें: {{ $seatsLeft }}</p>@endif
    @if($errors->any())<div class="mb-4 rounded-xl border border-red-300 bg-red-50 p-4 font-semibold text-red-800" role="alert">कृपया नीचे दी गई त्रुटियाँ ठीक करें।</div>@endif

    <form method="POST" action="{{ route('booking.store') }}" enctype="multipart/form-data" class="card border-deco overflow-hidden !p-0" x-data="{ busy: false, fname: '' }" @submit="if (busy) { $event.preventDefault() } else { busy = true }" novalidate>
        @csrf
        <input type="hidden" name="form_token" value="{{ old('form_token', $token) }}">
        @php
            $ic = fn ($d) => '<svg class="pointer-events-none absolute left-3 top-1/2 h-[18px] w-[18px] -translate-y-1/2 text-saffron-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$d.'</svg>';
        @endphp

        <div class="grid gap-x-4 gap-y-5 p-5 sm:grid-cols-12">
            <div class="sm:col-span-6">
                <label class="label !mb-1" for="full_name">यात्री का पूरा नाम / Full Name <span class="text-red-600">*</span></label>
                <div class="relative">{!! $ic('<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>') !!}
                    <input class="field !py-2.5 !pl-10" id="full_name" name="full_name" value="{{ old('full_name') }}" autocomplete="name" required maxlength="120" placeholder="जैसा आधार कार्ड पर है"></div>
                @error('full_name')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-6">
                <label class="label !mb-1" for="mobile_number">मोबाइल नंबर / Mobile <span class="text-red-600">*</span></label>
                <div class="relative">{!! $ic('<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.9.34 1.78.66 2.62a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.46-1.27a2 2 0 0 1 2.11-.45c.84.32 1.72.54 2.62.66A2 2 0 0 1 22 16.92z"/>') !!}
                    <input class="field !py-2.5 !pl-10" id="mobile_number" name="mobile_number" value="{{ old('mobile_number') }}" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" autocomplete="tel-national" required placeholder="10 अंकों का मोबाइल नंबर"></div>
                @error('mobile_number')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-4">
                <label class="label !mb-1" for="age">आयु / Age <span class="text-red-600">*</span></label>
                <div class="relative">{!! $ic('<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>') !!}
                    <input class="field !py-2.5 !pl-10" id="age" name="age" type="number" min="1" max="110" inputmode="numeric" value="{{ old('age') }}" required placeholder="वर्ष"></div>
                @error('age')<p class="err">{{ $message }}</p>@enderror
            </div>
            <fieldset class="sm:col-span-8">
                <legend class="label !mb-1">लिंग / Gender <span class="text-red-600">*</span></legend>
                <div class="grid grid-cols-2 gap-2">
                    @foreach(['male' => 'पुरुष / Male', 'female' => 'महिला / Female'] as $v => $l)
                        <label class="flex h-[46px] cursor-pointer items-center justify-center gap-2 rounded-xl border border-stone-300 bg-white text-sm font-semibold transition has-[:checked]:border-saffron-600 has-[:checked]:bg-saffron-600 has-[:checked]:text-white"><input type="radio" name="gender" value="{{ $v }}" class="h-4 w-4 accent-maroon-800" @checked(old('gender') === $v) required> {{ $l }}</label>
                    @endforeach
                </div>
                @error('gender')<p class="err">{{ $message }}</p>@enderror
            </fieldset>
            <div class="sm:col-span-12">
                <label class="label !mb-1" for="address">पूरा पता / Full Address <span class="text-red-600">*</span></label>
                <textarea class="field !py-2.5" id="address" name="address" rows="2" maxlength="500" autocomplete="street-address" required placeholder="गाँव / मोहल्ला, शहर, ज़िला, राज्य, पिन कोड">{{ old('address') }}</textarea>
                @error('address')<p class="err">{{ $message }}</p>@enderror
            </div>

            @if($collect)
                <input type="hidden" name="document_type" value="aadhaar">
                <div class="sm:col-span-{{ $aadhaarNo ? '6' : '12' }}">
                    <label class="label !mb-1" for="document">आधार कार्ड अपलोड करें <span class="font-normal text-stone-500">{{ $idReq ? '*' : '(वैकल्पिक)' }}</span></label>
                    <label for="document" class="flex cursor-pointer items-center gap-3 rounded-xl border-2 border-dashed border-gold-400 bg-cream-2 px-3 py-2.5 transition hover:border-saffron-600">
                        <svg class="h-6 w-6 shrink-0 text-saffron-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg>
                        <span class="min-w-0 flex-1 text-sm"><b class="block truncate text-maroon-800" x-text="fname || 'फ़ाइल चुनने के लिए यहाँ क्लिक करें'">फ़ाइल चुनने के लिए यहाँ क्लिक करें</b><span class="text-xs text-stone-500">JPG, PNG या PDF · अधिकतम 5 MB</span></span>
                        <span class="rounded-lg bg-saffron-600 px-3 py-1.5 text-xs font-bold text-white">चुनें</span>
                    </label>
                    <input class="sr-only" id="document" name="document" type="file" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf" @if($aadhaarNo) data-aadhaar-file data-aadhaar-target="#aadhaar_number" data-aadhaar-status="#aadhaar_status" @endif @change="fname = $event.target.files[0]?.name || ''">
                    @error('document')<p class="err">{{ $message }}</p>@enderror
                </div>
                @if($aadhaarNo)
                    <div class="sm:col-span-6">
                        <label class="label !mb-1" for="aadhaar_number">आधार नंबर / Aadhaar No.</label>
                        <input class="field !py-2.5" id="aadhaar_number" name="aadhaar_number" value="{{ old('aadhaar_number') }}" inputmode="numeric" maxlength="14" autocomplete="off" placeholder="कार्ड अपलोड करने पर अपने-आप भरेगा">
                        <p id="aadhaar_status" class="mt-1 text-xs text-stone-500" aria-live="polite"></p>
                        @error('aadhaar_number')<p class="err">{{ $message }}</p>@enderror
                    </div>
                @endif
                <p class="-mt-1.5 flex items-start gap-1.5 text-xs text-stone-500 sm:col-span-12"><span>🔒</span><span>आधार केवल यात्रा पंजीकरण हेतु, निजी रूप से सुरक्षित रखा जाएगा; UIDAI से सत्यापित नहीं किया जाता।</span></p>
            @endif

            <div class="rounded-xl bg-cream-2 p-3 sm:col-span-12">
                <label class="flex items-start gap-2.5"><input type="checkbox" name="consent" value="1" class="mt-0.5 h-4 w-4 shrink-0 accent-saffron-600" @checked(old('consent')) required>
                    <span class="text-xs leading-relaxed sm:text-sm">मैं <a href="{{ route('page', 'privacy') }}" target="_blank" class="font-bold text-saffron-700 underline">गोपनीयता नीति</a> एवं <a href="{{ route('page', 'terms') }}" target="_blank" class="font-bold text-saffron-700 underline">नियम एवं शर्तें</a> से सहमत हूँ तथा यात्रा पंजीकरण हेतु अपनी जानकारी के उपयोग की सहमति देता/देती हूँ।</span></label>
                @error('consent')<p class="err">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="flex flex-col items-stretch gap-3 border-t border-gold-300/60 bg-gradient-to-r from-saffron-50 to-cream-2 px-4 py-3 sm:flex-row sm:items-center">
            @if((float) $site['ticket_price'] > 0)
                <div class="text-center sm:text-left"><div class="text-xs font-semibold text-stone-600">यात्रा शुल्क (प्रति यात्री)</div><div class="text-xl font-extrabold leading-none text-maroon-800">{{ money($site['ticket_price']) }}</div><div class="mt-0.5 text-[11px] text-stone-500">भुगतान आयोजन समिति को ऑफलाइन करना होगा</div></div>
            @endif
            <button type="submit" class="btn btn-primary w-full !py-3 text-lg sm:ml-auto sm:max-w-xs" :disabled="busy" :class="busy && 'opacity-60'"><span x-text="busy ? 'कृपया प्रतीक्षा करें…' : '🎫 यात्रा टिकट बुक करें'">🎫 यात्रा टिकट बुक करें</span></button>
        </div>
    </form>
    @endif
</div>
@if($collect && $aadhaarNo)<script src="{{ asset('js/aadhaar-ocr.js') }}" defer></script>@endif
@endsection
