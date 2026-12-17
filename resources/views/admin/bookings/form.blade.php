@extends('layouts.admin', ['title' => $booking->exists ? 'Edit Passenger — '.$booking->booking_token : 'Add New Booking'])
@section('content')
<form method="POST" action="{{ $booking->exists ? route('admin.bookings.update', $booking) : route('admin.bookings.store') }}" enctype="multipart/form-data" class="max-w-3xl space-y-4 rounded-xl bg-white p-5 shadow-sm">
    @csrf @if($booking->exists) @method('PUT') @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="sm:col-span-2"><label class="label">Full name *</label><input class="field" name="full_name" value="{{ old('full_name', $booking->full_name) }}" required></div>
        <div><label class="label">Mobile (10 digits) *</label><input class="field" name="mobile_number" value="{{ old('mobile_number', $booking->mobile_number) }}" maxlength="10" inputmode="numeric" required></div>
        <div><label class="label">Age *</label><input class="field" type="number" name="age" value="{{ old('age', $booking->age) }}" min="1" max="110" required></div>
        <div><label class="label">Gender *</label><select class="field" name="gender" required><option value="">Select</option>@foreach(config('yatra.genders') as $k => $l)<option value="{{ $k }}" @selected(old('gender', $booking->gender) === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="sm:col-span-2"><label class="label">Full address *</label><textarea class="field" name="address" rows="3" required>{{ old('address', $booking->address) }}</textarea></div>
        @unless($booking->exists)
            <div><label class="label">Ticket amount (₹)</label><input class="field" type="number" step="0.01" min="0" name="ticket_amount" value="{{ old('ticket_amount', $booking->ticket_amount) }}"></div>
            <div><label class="label">Discount (₹)</label><input class="field" type="number" step="0.01" min="0" name="discount_amount" value="{{ old('discount_amount', 0) }}"></div>
            <div class="rounded-lg border border-dashed p-3 sm:col-span-2">
                <p class="mb-2 text-sm font-bold">Identity document (optional)</p>
                <div class="grid gap-3 sm:grid-cols-3">
                    <select class="field" name="document_type"><option value="">Type</option>@foreach(config('yatra.identity_types') as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
                    <div><input class="field" id="aadhaar_number" name="aadhaar_number" placeholder="Aadhaar (auto-read from the card image)" maxlength="14" inputmode="numeric" autocomplete="off"><p id="aadhaar_status" class="mt-1 text-xs text-stone-500" aria-live="polite"></p></div>
                    <input class="field" type="file" name="document" accept=".jpg,.jpeg,.png,.pdf" data-aadhaar-file data-aadhaar-target="#aadhaar_number" data-aadhaar-status="#aadhaar_status">
                </div>
                <p class="mt-1 text-xs text-stone-500">Collect only if lawfully necessary and with the passenger's consent. Stored privately; Aadhaar number is encrypted.</p>
            </div>
        @endunless
    </div>
    <div class="flex gap-2"><button class="btn btn-primary">Save</button><a href="{{ url()->previous() }}" class="btn btn-ghost">Cancel</a></div>
</form>
@if($booking->exists && auth()->user()->hasAnyAccess(['documents.view', 'documents.create', 'documents.edit']))
<div class="mt-4 max-w-3xl space-y-3 rounded-xl bg-white p-5 shadow-sm">
    <h2 class="font-bold text-maroon-800">Identity documents</h2>
    @foreach($booking->documents as $d)
        @can('view', $d)
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border p-2 text-sm">
            <span><b>{{ $d->type_label }}</b> · {{ $d->original_name }} · <span class="text-stone-500">{{ $d->verification_status }}</span></span>
            <span class="flex gap-1">
                <a class="btn btn-ghost btn-sm" target="_blank" href="{{ route('admin.documents.show', $d) }}">View</a>
                @can('delete', $d)<form method="POST" action="{{ route('admin.documents.destroy', $d) }}" onsubmit="return confirm('दस्तावेज़ डिलीट करें?')">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-red-700">Delete</button></form>@endcan
            </span>
        </div>
        @endcan
    @endforeach
    @if(auth()->user()->hasAnyAccess(['documents.create', 'documents.edit']))
    <form method="POST" action="{{ route('admin.bookings.documents.upload', $booking) }}" enctype="multipart/form-data" class="grid gap-2 rounded-lg border border-dashed p-3 sm:grid-cols-3">@csrf
        @php $canNo = auth()->user()->hasAccess('documents.view_sensitive'); @endphp
        <select class="field" name="document_type" required>@foreach(config('yatra.identity_types') as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
        <input class="field" type="file" name="document" accept=".jpg,.jpeg,.png,.pdf" required @if($canNo) data-aadhaar-file data-aadhaar-target="#aadhaar_number_edit" data-aadhaar-status="#aadhaar_status_edit" @endif>
        <button class="btn btn-primary">Upload / Replace</button>
        @if($canNo)<div class="sm:col-span-3"><label class="label">Aadhaar number <span class="font-normal text-stone-500">(filled automatically from the card image — check it, or type it; saved with the upload)</span></label><input class="field" id="aadhaar_number_edit" name="aadhaar_number" maxlength="14" inputmode="numeric" autocomplete="off" value="{{ old('aadhaar_number') }}" placeholder="{{ $booking->masked_aadhaar ? 'Saved: '.$booking->masked_aadhaar.' — leave empty to keep' : '12 digits' }}"><p id="aadhaar_status_edit" class="mt-1 text-xs text-stone-500" aria-live="polite"></p>@error('aadhaar_number')<p class="err">{{ $message }}</p>@enderror</div>@endif
        <p class="text-xs text-stone-500 sm:col-span-3">JPG, PNG or PDF, max 5 MB. Uploading a type that already exists replaces the old file (needs "Passenger Documents → Edit").</p>
        @error('document')<p class="err sm:col-span-3">{{ $message }}</p>@enderror
    </form>
    @endif
</div>
@endif
@endsection
<script src="{{ asset('js/aadhaar-ocr.js') }}" defer></script>
