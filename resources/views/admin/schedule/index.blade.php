@extends('layouts.admin', ['title' => 'Yatra Schedule'])
@section('content')
<div class="grid gap-4 lg:grid-cols-3">
    <div class="overflow-x-auto rounded-xl bg-white shadow-sm lg:col-span-2"><table class="w-full"><thead class="bg-stone-50"><tr><th class="th">Order</th><th class="th">Event</th><th class="th">Destination</th><th class="th">Date</th><th class="th">Time</th><th class="th">Status</th><th class="th"></th></tr></thead><tbody>
        @foreach($items as $e)
            <tr class="border-t"><td class="td">{{ $e->display_order }}</td><td class="td font-semibold">{{ $e->title }}<div class="text-xs text-stone-500">{{ $e->title_en }}</div></td><td class="td">{{ $e->destination ?: '—' }}</td><td class="td">{{ $e->event_date->format('d-m-Y') }}</td><td class="td">{{ \Carbon\Carbon::parse($e->event_time)->format('h:i A') }}</td><td class="td">{{ $e->status }}</td>
                <td class="td whitespace-nowrap"><a class="btn btn-ghost btn-sm" href="{{ route('admin.schedule.edit', $e) }}">Edit</a>
                    <form method="POST" action="{{ route('admin.schedule.destroy', $e) }}" class="inline" onsubmit="return confirm('Delete this event?')">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-red-700">Delete</button></form></td></tr>
        @endforeach
    </tbody></table></div>
    <form method="POST" action="{{ $edit ? route('admin.schedule.update', $edit) : route('admin.schedule.store') }}" class="space-y-3 rounded-xl bg-white p-4 shadow-sm">
        @csrf @if($edit) @method('PUT') @endif
        <h2 class="font-bold text-maroon-800">{{ $edit ? 'Edit event' : 'Add event' }}</h2>
        <div><label class="label">Title (Hindi) *</label><input class="field" name="title" value="{{ old('title', $edit?->title) }}" required></div>
        <div><label class="label">Title (English, for PDF ticket)</label><input class="field" name="title_en" value="{{ old('title_en', $edit?->title_en) }}"></div>
        <div><label class="label">Destination (must match destination title to show on its page)</label><input class="field" name="destination" value="{{ old('destination', $edit?->destination) }}" list="dl"><datalist id="dl">@foreach(\App\Models\Destination::pluck('title') as $t)<option value="{{ $t }}">@endforeach</datalist></div>
        <div class="grid grid-cols-2 gap-2"><div><label class="label">Date *</label><input class="field" type="date" name="event_date" value="{{ old('event_date', $edit?->event_date?->toDateString()) }}" required></div>
            <div><label class="label">Time *</label><input class="field" type="time" name="event_time" value="{{ old('event_time', $edit ? \Carbon\Carbon::parse($edit->event_time)->format('H:i') : '') }}" required></div></div>
        <div><label class="label">Description</label><textarea class="field" name="description" rows="2">{{ old('description', $edit?->description) }}</textarea></div>
        <div class="grid grid-cols-2 gap-2"><div><label class="label">Display order</label><input class="field" type="number" min="0" name="display_order" value="{{ old('display_order', $edit?->display_order ?? 0) }}"></div>
            <div><label class="label">Status</label><select class="field" name="status"><option value="active" @selected(old('status', $edit?->status) !== 'inactive')>Active</option><option value="inactive" @selected(old('status', $edit?->status) === 'inactive')>Inactive</option></select></div></div>
        <div class="flex gap-2"><button class="btn btn-primary">Save</button>@if($edit)<a href="{{ route('admin.schedule') }}" class="btn btn-ghost">Cancel</a>@endif</div>
    </form>
</div>
@endsection
