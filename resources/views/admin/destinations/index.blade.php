@extends('layouts.admin', ['title' => 'Destination Management'])
@section('content')
<p class="mb-3"><a href="{{ route('admin.destinations.create') }}" class="btn btn-primary btn-sm">+ Add destination</a></p>
<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    @foreach($items as $d)
        <div class="overflow-hidden rounded-xl bg-white shadow-sm"><img src="{{ $d->banner_url }}" alt="" class="h-32 w-full object-cover">
            <div class="p-4"><h2 class="font-bold">{{ $d->title }}</h2><p class="text-xs text-stone-500">/destinations/{{ $d->slug }} · {{ $d->status }}</p>
                <div class="mt-3 flex gap-2"><a class="btn btn-ghost btn-sm" href="{{ route('admin.destinations.edit', $d) }}">Edit</a><a class="btn btn-ghost btn-sm" target="_blank" href="{{ route('destination', $d) }}">View</a>
                    <form method="POST" action="{{ route('admin.destinations.destroy', $d) }}" onsubmit="return confirm('Delete this destination page?')">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-red-700">Delete</button></form></div></div></div>
    @endforeach
</div>
@endsection
