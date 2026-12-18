@extends('layouts.public', ['title' => ct('contact.title')])
@section('content')
@include('public.partials.pagehead', ['h' => ct('contact.title'), 'sub' => ct('contact.sub')])
<div class="mx-auto max-w-5xl px-4 py-10">
    <div class="card border-deco p-4 sm:p-6">
        <p class="mb-4 text-center text-lg font-bold text-maroon-800">{{ $site['organizer_name'] }}</p>
        @include('public.partials.contact-cards')
    </div>
    <p class="mt-6 text-center text-xl font-bold text-maroon-800">{{ ct('contact.jmd') }}</p>
</div>
@endsection
