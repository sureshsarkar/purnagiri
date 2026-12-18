@extends('layouts.public', ['title' => ct('sched.title')])
@section('content')
@include('public.partials.pagehead', ['h' => ct('sched.title'), 'sub' => ct('sched.depart').hdate($site['departure_date']).' | '.htime($site['departure_time'])])
<div class="mx-auto max-w-3xl px-4 py-10">
    @include('public.partials.timeline', ['schedule' => $schedule])
    <div class="mt-8 overflow-x-auto">
        <table class="w-full overflow-hidden rounded-xl border border-gold-300 bg-white text-left">
            <thead class="bg-saffron-100 text-maroon-800"><tr><th class="p-3">{{ ct('sched.th_event') }}</th><th class="p-3">{{ ct('sched.th_date') }}</th><th class="p-3">{{ ct('sched.th_time') }}</th></tr></thead>
            <tbody>@foreach($schedule as $e)<tr class="border-t"><td class="p-3 font-semibold">{{ $e->title }}</td><td class="p-3">{{ hdate($e->event_date) }}</td><td class="p-3">{{ htime($e->event_time) }}</td></tr>@endforeach</tbody>
        </table>
    </div>
    <p class="mt-3 text-sm text-stone-600">{{ ct('sched.note') }}</p>
    <div class="mt-8 text-center"><a href="{{ route('booking.create') }}" class="btn btn-primary !px-8 !py-4 text-lg">{{ ct('sched.book') }}</a></div>
</div>
@endsection
