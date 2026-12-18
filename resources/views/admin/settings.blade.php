@extends('layouts.admin', ['title' => 'Website Settings'])
@section('content')
@php $v = fn ($k) => old($k, $site[$k] ?? ''); $f = [
    'site_name' => 'Website name (Hindi)', 'site_name_en' => 'Website name (English / PDF)', 'org_name' => 'Organization name (Hindi)', 'org_name_en' => 'Organization name (English / PDF)',
    'organizer_name' => 'Organizer name', 'organizer_mobile' => 'Organizer mobile (10 digits)', 'whatsapp_number' => 'WhatsApp number (with country code, e.g. 919876543210)', 'email' => 'Email address',
]; @endphp
<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="max-w-4xl space-y-6">
    @csrf @method('PUT')
    <section class="space-y-4 rounded-xl bg-white p-5 shadow-sm"><h2 class="font-bold text-maroon-800">Identity &amp; contact</h2>
        <div class="grid gap-4 sm:grid-cols-2">@foreach($f as $k => $l)<div><label class="label">{{ $l }}</label><input class="field" name="{{ $k }}" value="{{ $v($k) }}"></div>@endforeach
            <div class="sm:col-span-2"><label class="label">More contact numbers <span class="font-normal text-stone-500">(shown on the Contact page, footer and home page — one per line)</span></label><textarea class="field" name="extra_contacts" rows="4" placeholder="Ramesh Ji - 9876543210&#10;Suresh Ji - 9123456780&#10;9812345670">{{ $v('extra_contacts') }}</textarea>@error('extra_contacts')<p class="err">{{ $message }}</p>@enderror<p class="mt-1 text-xs text-stone-500">Format: <b>Name - 10-digit mobile</b> (the name is optional). Up to 10 numbers. The main organizer mobile above always shows first.</p></div>
            <div class="sm:col-span-2"><label class="label">Office address</label><textarea class="field" name="office_address" rows="2">{{ $v('office_address') }}</textarea></div>
            <div><label class="label">Logo (PNG/JPG for use on PDFs)</label><input class="field" type="file" name="logo_file" accept="image/*">@php $cur = $site['logo'] ? media_url($site['logo']) : asset('images/emblem.png'); @endphp<div class="mt-2 flex items-center gap-3 rounded-lg border bg-cream-2 p-2"><img src="{{ $cur }}" class="h-14 w-auto max-w-[10rem] rounded object-contain" alt="Current"><span class="text-xs text-stone-600"><b>Current image</b><br>{{ $site['logo'] ? 'Uploaded by you' : 'Default (ॐ emblem) — upload a photo to replace it' }}</span></div></div>
            <div><label class="label">Mata Rani hero banner <span class="font-normal text-stone-500">(PNG/JPG — also used on PDFs and tickets)</span></label><input class="field" type="file" name="banner_file" accept="image/*">@php $cur = $site['banner'] ? media_url($site['banner']) : asset('images/emblem.png'); @endphp<div class="mt-2 flex items-center gap-3 rounded-lg border bg-cream-2 p-2"><img src="{{ $cur }}" class="h-20 w-auto max-w-[10rem] rounded object-contain" alt="Current"><span class="text-xs text-stone-600"><b>Current image</b><br>{{ $site['banner'] ? 'Uploaded by you' : 'Default (ॐ emblem) — upload a photo to replace it' }}</span></div></div>
            <div class="sm:col-span-2 rounded-xl border border-gold-300 bg-cream-2 p-3">
                <p class="font-bold text-maroon-800">होम पेज बैनर की बैकग्राउंड फ़ोटो (ग्रुप फ़ोटो)</p>
                <p class="text-xs text-stone-600">Home page के ऊपर वाले बैनर के पीछे लगेगी। खाली छोड़ें तो डिफ़ॉल्ट मंदिर चित्र दिखेगा। 1600×900 या बड़ी फ़ोटो (JPG/PNG/WebP, 6 MB तक) सबसे अच्छी रहती है।</p>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div><label class="label">Desktop / Tablet फ़ोटो (चौड़ी)</label><input class="field" type="file" name="hero_image_file" accept="image/*">
                        @if($site['hero_image'])<div class="mt-2 flex items-center gap-3 rounded-lg border bg-white p-2"><img src="{{ media_url($site['hero_image']) }}" class="h-16 w-28 rounded object-cover" alt="Current"><label class="flex items-center gap-2 text-xs text-red-700"><input type="checkbox" name="remove_hero_image" value="1"> फ़ोटो हटाएँ</label></div>@endif</div>
                    <div><label class="label">Mobile फ़ोटो <span class="font-normal text-stone-500">(वैकल्पिक, खड़ी/ऊँची)</span></label><input class="field" type="file" name="hero_image_mobile_file" accept="image/*">
                        @if($site['hero_image_mobile'])<div class="mt-2 flex items-center gap-3 rounded-lg border bg-white p-2"><img src="{{ media_url($site['hero_image_mobile']) }}" class="h-16 w-12 rounded object-cover" alt="Current"><label class="flex items-center gap-2 text-xs text-red-700"><input type="checkbox" name="remove_hero_image_mobile" value="1"> फ़ोटो हटाएँ</label></div>@endif
                        <p class="mt-1 text-xs text-stone-500">खाली छोड़ने पर mobile पर भी ऊपर वाली फ़ोटो ही दिखेगी।</p></div>
                    <div class="sm:col-span-2"><label class="label">फ़ोटो पर अंधेरा (text पढ़ने के लिए): <b id="ov-val">{{ $site['hero_overlay'] ?? 35 }}</b>%</label><input type="range" min="0" max="80" step="5" name="hero_overlay" value="{{ $site['hero_overlay'] ?? 35 }}" class="w-full" oninput="document.getElementById('ov-val').textContent=this.value"></div>
                </div>
            </div>
        </div></section>

    <section class="space-y-4 rounded-xl bg-white p-5 shadow-sm"><h2 class="font-bold text-maroon-800">Yatra &amp; booking</h2>
        <div class="grid gap-4 sm:grid-cols-3">
            <div><label class="label">Departure date</label><input class="field" type="date" name="departure_date" value="{{ $v('departure_date') }}"></div>
            <div><label class="label">Departure time</label><input class="field" type="time" name="departure_time" value="{{ $v('departure_time') }}"></div>
            <div><label class="label">Return date</label><input class="field" type="date" name="return_date" value="{{ $v('return_date') }}"></div>
            <div><label class="label">Default ticket price (₹)</label><input class="field" type="number" step="0.01" min="0" name="ticket_price" value="{{ $v('ticket_price') }}"></div>
            <div><label class="label">Total seats (0 = unlimited)</label><input class="field" type="number" min="0" name="seat_limit" value="{{ $v('seat_limit') }}"></div>
            <label class="flex items-end gap-2 pb-3 font-bold"><input type="checkbox" name="bookings_enabled" value="1" class="h-5 w-5" @checked($site['bookings_enabled'] === '1')> Bookings enabled</label>
        </div>
        <p class="text-xs text-stone-500">Changing the default price affects only NEW bookings. Edit an individual passenger's fee from their booking page.</p></section>

    <section class="space-y-3 rounded-xl border-2 border-amber-400 bg-amber-50 p-5"><h2 class="font-bold text-maroon-800">Identity document collection (Aadhaar / ID)</h2>
        <p class="text-sm">Disabled by default. Enable only after confirming it is lawfully necessary. Aadhaar numbers are stored encrypted; only the last 4 digits are shown. No UIDAI verification is performed.</p>
        <label class="flex items-center gap-2 font-bold"><input type="checkbox" name="collect_identity" value="1" class="h-5 w-5" @checked($site['collect_identity'] === '1')> Collect identity document on the booking form</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="identity_required" value="1" class="h-5 w-5" @checked($site['identity_required'] === '1')> Upload is mandatory (otherwise optional)</label>
        <label class="flex items-center gap-2"><input type="checkbox" name="identity_allow_aadhaar_number" value="1" class="h-5 w-5" @checked($site['identity_allow_aadhaar_number'] === '1')> Also ask for the 12-digit Aadhaar number when "Aadhaar Card" is chosen</label>
        <div class="max-w-xs"><label class="label">Delete documents N days after return date</label><input class="field" type="number" min="1" name="retention_days" value="{{ $v('retention_days') }}"></div></section>

    <section class="space-y-4 rounded-xl bg-white p-5 shadow-sm"><h2 class="font-bold text-maroon-800">Documents design &amp; policies</h2>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Ticket accent colour</label><input class="h-11 w-full rounded-lg border" type="color" name="ticket_accent" value="{{ $v('ticket_accent') }}"></div>
            <div><label class="label">Receipt accent colour</label><input class="h-11 w-full rounded-lg border" type="color" name="receipt_accent" value="{{ $v('receipt_accent') }}"></div>
            <div><label class="label">Ticket note</label><textarea class="field" name="ticket_notes" rows="2">{{ $v('ticket_notes') }}</textarea></div>
            <div><label class="label">Receipt note</label><textarea class="field" name="receipt_notes" rows="2">{{ $v('receipt_notes') }}</textarea></div>
            <div class="sm:col-span-2"><label class="label">Footer text</label><input class="field" name="footer_text" value="{{ $v('footer_text') }}"></div>
            <div class="sm:col-span-2 rounded-xl border border-gold-300 bg-cream-2 p-3">
                <p class="font-bold text-maroon-800">Developer credit <span class="font-normal text-stone-500">(footer की लाइन, Install-App पेज का कार्ड और /developer पेज)</span></p>
                <label class="mt-2 flex items-center gap-2 text-sm font-semibold"><input type="checkbox" name="dev_credit_enabled" value="1" @checked($v('dev_credit_enabled') === '1')> दिखाएँ (बंद करने पर तीनों जगह से हट जाएगा)</label>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div><label class="label">नाम</label><input class="field" name="dev_name" value="{{ $v('dev_name') }}" maxlength="80"></div>
                    <div><label class="label">पहचान (जैसे Web &amp; App Developer)</label><input class="field" name="dev_title" value="{{ $v('dev_title') }}" maxlength="120"></div>
                    <div><label class="label">WhatsApp नंबर <span class="font-normal text-stone-500">(10 अंक या 91 के साथ)</span></label><input class="field" name="dev_whatsapp" value="{{ $v('dev_whatsapp') }}" inputmode="numeric"></div>
                    <div><label class="label">एक लाइन का परिचय</label><input class="field" name="dev_tagline" value="{{ $v('dev_tagline') }}" maxlength="250"></div>
                    <div class="sm:col-span-2"><label class="label">सेवाएँ (हर पंक्ति में एक)</label><textarea class="field" rows="5" name="dev_services" maxlength="900">{{ $v('dev_services') }}</textarea></div>
                </div>
            </div>
            <div class="sm:col-span-2"><label class="label">Terms &amp; conditions (one paragraph per line)</label><textarea class="field" name="terms" rows="6">{{ $v('terms') }}</textarea></div>
            <div class="sm:col-span-2"><label class="label">Privacy policy (one paragraph per line)</label><textarea class="field" name="privacy" rows="6">{{ $v('privacy') }}</textarea></div>
        </div></section>
    <button class="btn btn-primary">Save settings</button>
</form>
@endsection
