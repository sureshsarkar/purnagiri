@extends('layouts.admin', ['title' => $d->exists ? 'Edit destination' : 'Add destination'])
@section('content')
<form method="POST" action="{{ $d->exists ? route('admin.destinations.update', $d) : route('admin.destinations.store') }}" enctype="multipart/form-data" class="max-w-4xl space-y-4 rounded-xl bg-white p-5 shadow-sm">
    @csrf @if($d->exists) @method('PUT') @endif
    <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Only add verified historical / religious information. Leave a section empty to hide it on the public page.</p>
    <div class="grid gap-4 sm:grid-cols-2">
        <div><label class="label">Title (Hindi) *</label><input class="field" name="title" value="{{ old('title', $d->title) }}" required></div>
        <div><label class="label">Title (English)</label><input class="field" name="title_en" value="{{ old('title_en', $d->title_en) }}"></div>
        <div><label class="label">URL slug</label><input class="field" name="slug" value="{{ old('slug', $d->slug) }}" placeholder="auto"></div>
        <div><label class="label">Tagline</label><input class="field" name="tagline" value="{{ old('tagline', $d->tagline) }}"></div>
        <div><label class="label">Banner image (JPG/PNG/WEBP, max 4 MB)</label><input class="field" type="file" name="banner" accept="image/*"></div>
        <div class="grid grid-cols-2 gap-2"><div><label class="label">Order</label><input class="field" type="number" min="0" name="display_order" value="{{ old('display_order', $d->display_order ?? 0) }}"></div>
            <div><label class="label">Status</label><select class="field" name="status"><option value="active" @selected(old('status', $d->status) !== 'inactive')>Active</option><option value="inactive" @selected(old('status', $d->status) === 'inactive')>Inactive</option></select></div></div>
    </div>
    @foreach(['description' => 'Introduction', 'history' => 'History & religious significance', 'significance' => 'Faith / importance', 'darshan_info' => 'Darshan schedule', 'travel_info' => 'Travel instructions', 'documents_info' => 'Required documents', 'instructions' => 'Instructions (one per line)'] as $f => $l)
        <div><label class="label">{{ $l }}</label><textarea class="field" rows="4" name="{{ $f }}">{{ old($f, $d->$f) }}</textarea></div>
    @endforeach
    <div class="flex gap-2"><button class="btn btn-primary">Save</button><a href="{{ route('admin.destinations') }}" class="btn btn-ghost">Cancel</a></div>
</form>
@endsection
