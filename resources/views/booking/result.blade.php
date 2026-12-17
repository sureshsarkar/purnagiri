@extends('layouts.public', ['title' => 'बुकिंग विवरण', 'noindex' => true])
@section('content')
@include('public.partials.pagehead', ['h' => 'आपकी बुकिंग', 'sub' => $booking->booking_token])
@php
    $bc = ['registered' => 'bg-amber-100 text-amber-800', 'confirmed' => 'bg-green-100 text-green-800', 'cancelled' => 'bg-red-100 text-red-800', 'completed' => 'bg-blue-100 text-blue-800'];
    $pc = ['pending' => 'bg-amber-100 text-amber-800', 'partial' => 'bg-orange-100 text-orange-800', 'paid' => 'bg-green-100 text-green-800', 'refunded' => 'bg-stone-200 text-stone-700'];
@endphp
<div class="mx-auto max-w-3xl px-4 py-10">
    <div class="card border-deco p-6">
        <div class="grid gap-3 sm:grid-cols-2">
            <div class="rounded-lg bg-cream-2 p-3"><div class="text-xs font-bold text-stone-500">यात्री का नाम</div><div class="font-bold">{{ $limited ? mb_substr($booking->full_name, 0, 2).str_repeat('*', 5) : $booking->full_name }}</div></div>
            <div class="rounded-lg bg-cream-2 p-3"><div class="text-xs font-bold text-stone-500">सीट नंबर</div><div class="font-mono text-lg font-bold text-maroon-800">{{ $booking->seat_label ?? '—' }}</div></div>
            <div class="rounded-lg bg-cream-2 p-3"><div class="text-xs font-bold text-stone-500">बुकिंग टोकन</div><div class="font-mono font-bold">{{ $booking->booking_token }}</div></div>
            <div class="rounded-lg bg-cream-2 p-3"><div class="text-xs font-bold text-stone-500">बुकिंग स्थिति</div><span class="badge {{ $bc[$booking->booking_status] ?? '' }}">{{ __($booking->booking_status_label) }}</span></div>
            <div class="rounded-lg bg-cream-2 p-3"><div class="text-xs font-bold text-stone-500">भुगतान स्थिति</div><span class="badge {{ $pc[$booking->payment_status] ?? '' }}">{{ __($booking->payment_status_label) }}</span></div>
            <div class="rounded-lg bg-cream-2 p-3"><div class="text-xs font-bold text-stone-500">यात्रा शुल्क</div><div class="font-bold">{{ money($booking->payable) }}</div></div>
            <div class="rounded-lg bg-cream-2 p-3"><div class="text-xs font-bold text-stone-500">प्राप्त राशि</div><div class="font-bold">{{ money($booking->net_paid) }}</div></div>
            <div class="rounded-lg bg-cream-2 p-3 sm:col-span-2"><div class="text-xs font-bold text-stone-500">शेष राशि</div><div class="text-xl font-bold text-maroon-800">{{ money($booking->balance) }}</div></div>
        </div>

        @if($booking->payment_status === 'pending')<p class="mt-4 rounded-lg bg-amber-50 p-3 text-sm font-semibold text-amber-900">भुगतान लंबित है। आयोजन समिति आपके पंजीकृत मोबाइल नंबर पर संपर्क करेगी।</p>@endif

        @if($limited)<p class="mt-4 rounded-lg bg-cream-2 p-3 text-sm font-semibold text-stone-700">सुरक्षा हेतु नाम आंशिक रूप से छिपा है। टिकट/रसीद डाउनलोड के लिए आयोजन समिति से संपर्क करें या बुकिंग के समय मिला निजी लिंक उपयोग करें।</p>@endif
        @unless($limited)
        <div class="mt-6 grid gap-3 sm:grid-cols-2">
            <a href="{{ route('ticket.download', $booking->access_key) }}" class="btn btn-primary">⬇ पंजीकरण टिकट डाउनलोड</a>
            <a href="{{ route('ticket.print', $booking->access_key) }}" target="_blank" class="btn btn-gold">🖨 टिकट प्रिंट करें</a>
        </div>

        @endunless

        @if(! $limited && $booking->payments->count())
            <h2 class="mt-8 text-xl font-bold text-maroon-800">भुगतान रसीदें</h2>
            <ul class="mt-3 space-y-2">
                @foreach($booking->payments as $p)
                    <li class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gold-300 p-3">
                        <span><b>{{ $p->receipt_number }}</b> — {{ money($p->amount) }} <span class="text-sm text-stone-500">({{ $p->payment_date->format('d-m-Y') }}, {{ $p->method_label }})</span></span>
                        <span class="flex gap-2"><a class="btn btn-ghost btn-sm" href="{{ route('receipt.download', [$booking->access_key, $p->id]) }}">डाउनलोड</a><a class="btn btn-ghost btn-sm" target="_blank" href="{{ route('receipt.print', [$booking->access_key, $p->id]) }}">प्रिंट</a></span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
    <p class="mt-4 text-center"><a href="{{ route('home') }}" class="font-bold text-saffron-700 underline">होम पेज</a></p>
</div>
@endsection
