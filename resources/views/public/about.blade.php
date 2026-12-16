@extends('layouts.public', ['title' => 'यात्रा के बारे में'])
@section('content')
@include('public.partials.pagehead', ['h' => 'यात्रा के बारे में', 'sub' => 'जय माता दी'])
<div class="mx-auto max-w-4xl px-4 py-10">
    <div class="card space-y-4 p-6 text-lg leading-loose">
        @foreach(preg_split('/\n\s*\n/', $site['about_text']) as $p)<p>{{ $p }}</p>@endforeach
    </div>
    <h2 class="section-title mt-10 text-center">यात्रा के पावन स्थल</h2>
    <div class="divider my-4"></div>
    <div class="grid gap-5 md:grid-cols-3">
        @foreach($destinations as $d)
            <a href="{{ route('destination', $d) }}" class="card overflow-hidden hover:shadow-lg">
                <img src="{{ $d->banner_url }}" alt="{{ $d->title }}" loading="lazy" class="h-36 w-full object-cover">
                <div class="p-4 font-bold text-maroon-800">{{ $d->title }}</div>
            </a>
        @endforeach
    </div>
    <div class="mt-10 text-center"><a href="{{ route('booking.create') }}" class="btn btn-primary !px-8 !py-4 text-lg">अभी यात्रा टिकट बुक करें</a></div>
</div>
@endsection
