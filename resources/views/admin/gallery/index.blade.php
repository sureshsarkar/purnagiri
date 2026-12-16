@extends('layouts.admin', ['title' => 'Photo Gallery'])
@section('content')
<form method="POST" action="{{ route('admin.gallery.store') }}" enctype="multipart/form-data" class="mb-6 grid max-w-4xl gap-3 rounded-xl bg-white p-4 shadow-sm sm:grid-cols-4">@csrf
    <div><label class="label">Title *</label><input class="field" name="title" required></div>
    <div><label class="label">Photo * (max 4 MB)</label><input class="field" type="file" name="image" accept="image/*" required></div>
    <div><label class="label">Caption</label><input class="field" name="description"></div>
    <div class="flex items-end"><button class="btn btn-primary w-full">Add photo</button></div>
</form>
<div class="grid grid-cols-2 gap-4 md:grid-cols-4">
    @foreach($items as $g)
        <div class="overflow-hidden rounded-xl bg-white shadow-sm"><img src="{{ $g->url }}" alt="" class="h-32 w-full object-cover {{ $g->status === 'inactive' ? 'opacity-40' : '' }}">
            <div class="p-2 text-sm"><div class="truncate font-semibold">{{ $g->title }}</div>
                <div class="mt-2 flex gap-1"><form method="POST" action="{{ route('admin.gallery.toggle', $g) }}">@csrf<button class="btn btn-ghost btn-sm">{{ $g->status === 'active' ? 'Hide' : 'Show' }}</button></form>
                    <form method="POST" action="{{ route('admin.gallery.destroy', $g) }}" onsubmit="return confirm('Delete photo?')">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-red-700">Delete</button></form></div></div></div>
    @endforeach
</div>
@endsection
