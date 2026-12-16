@extends('layouts.public', ['title' => $title])
@section('content')
@include('public.partials.pagehead', ['h' => $title])
<div class="mx-auto max-w-3xl px-4 py-10"><div class="card space-y-3 p-6 leading-loose">@foreach(array_filter(array_map('trim', explode("\n", (string) $body))) as $line)<p>{{ $line }}</p>@endforeach</div></div>
@endsection
