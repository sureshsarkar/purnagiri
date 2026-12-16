@extends('layouts.public', ['title' => 'यात्रा कार्यक्रम'])
@section('content')
@include('public.partials.pagehead', ['h' => 'यात्रा कार्यक्रम', 'sub' => 'प्रस्थान: '.hdate($site['departure_date']).' | '.htime($site['departure_time'])])
<div class="mx-auto max-w-3xl px-4 py-10">
    @include('public.partials.timeline', ['schedule' => $schedule])
    <div class="mt-8 overflow-x-auto">
        <table class="w-full overflow-hidden rounded-xl border border-gold-300 bg-white text-left">
            <thead class="bg-saffron-100 text-maroon-800"><tr><th class="p-3">कार्यक्रम</th><th class="p-3">तिथि</th><th class="p-3">समय</th></tr></thead>
            <tbody>@foreach($schedule as $e)<tr class="border-t"><td class="p-3 font-semibold">{{ $e->title }}</td><td class="p-3">{{ hdate($e->event_date) }}</td><td class="p-3">{{ htime($e->event_time) }}</td></tr>@endforeach</tbody>
        </table>
    </div>
    <p class="mt-3 text-sm text-stone-600">* कार्यक्रम में परिवर्तन होने पर आयोजन समिति द्वारा सूचित किया जाएगा।</p>
    <div class="mt-8 text-center"><a href="{{ route('booking.create') }}" class="btn btn-primary !px-8 !py-4 text-lg">यात्रा टिकट बुक करें</a></div>
</div>
@endsection
