@extends('layouts.public', ['title' => $destination->title, 'description' => $destination->description])
@section('content')
@include('public.partials.pagehead', ['h' => $destination->title, 'sub' => $destination->tagline, 'img' => $destination->banner_url])
@php
    $sections = [
        'description' => ['परिचय', 'landmark'], 'history' => ['इतिहास एवं धार्मिक महत्व', 'scroll-text'], 'significance' => ['आस्था एवं महत्व', 'flower-2'],
        'darshan_info' => ['दर्शन का समय', 'clock'], 'travel_info' => ['यात्रा संबंधी जानकारी', 'map-pin'], 'documents_info' => ['आवश्यक यात्रा दस्तावेज़', 'file-text'],
    ];
@endphp
<div class="mx-auto max-w-4xl space-y-6 px-4 py-10">
    @foreach($sections as $field => [$label])
        @if(trim((string) $destination->$field) !== '')
            <section class="card reveal p-6">
                <h2 class="text-2xl font-bold text-maroon-800">{{ $label }}</h2>
                <div class="divider my-3"></div>
                <div class="space-y-3 leading-loose">@foreach(preg_split('/\n\s*\n/', $destination->$field) as $p)<p>{{ $p }}</p>@endforeach</div>
            </section>
        @endif
    @endforeach

    @if($events->count())
        <section class="card reveal p-6">
            <h2 class="text-2xl font-bold text-maroon-800">यात्रा कार्यक्रम में दर्शन</h2>
            @foreach($events as $e)<p class="mt-2 text-lg">📅 {{ hdate($e->event_date) }} &nbsp; 🕐 {{ htime($e->event_time) }}</p>@endforeach
        </section>
    @endif

    @if(trim((string) $destination->instructions) !== '')
        <section class="card reveal border-saffron-400 bg-saffron-50 p-6">
            <h2 class="text-2xl font-bold text-maroon-800">श्रद्धालुओं हेतु आवश्यक जानकारी</h2>
            <ul class="mt-3 space-y-2">@foreach(array_filter(array_map('trim', explode("\n", $destination->instructions))) as $i)<li class="flex gap-2"><span class="text-saffron-600">✦</span><span>{{ $i }}</span></li>@endforeach</ul>
        </section>
    @endif

    <div class="pt-4 text-center"><a href="{{ route('booking.create') }}" class="btn btn-primary !px-8 !py-4 text-lg">🎫 अभी यात्रा टिकट बुक करें</a></div>
</div>
@endsection
