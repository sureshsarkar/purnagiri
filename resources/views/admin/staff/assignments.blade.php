@extends('layouts.admin', ['title' => 'Record Assignments'])
@section('content')
<form method="GET" class="mb-4 flex flex-wrap gap-2 rounded-xl bg-white p-3 shadow-sm">
    <select class="field w-auto" name="staff" onchange="this.form.submit()"><option value="">Select staff member…</option>@foreach($staffList as $s)<option value="{{ $s->id }}" @selected($selected?->id === $s->id)>{{ $s->display_name }} ({{ $s->employee_id }})</option>@endforeach</select>
    <input class="field max-w-xs" name="q" value="{{ request('q') }}" placeholder="Search bookings (name / mobile / token)"><button class="btn btn-primary btn-sm">Search</button>
</form>
@if($selected)
<div class="grid gap-4 lg:grid-cols-2">
    <form method="POST" action="{{ route('admin.staff.assignments.store') }}" class="rounded-xl bg-white p-4 shadow-sm">@csrf<input type="hidden" name="staff_id" value="{{ $selected->id }}">
        <h2 class="mb-2 font-bold">Available bookings</h2>
        <div class="max-h-96 overflow-y-auto"><table class="w-full"><tbody>@forelse($candidates as $b)<tr class="border-t"><td class="td w-8"><input type="checkbox" name="bookings[]" value="{{ $b->id }}" class="h-4 w-4"></td><td class="td font-mono">{{ $b->booking_token }}</td><td class="td">{{ $b->full_name }}</td></tr>@empty<tr><td class="td">No bookings.</td></tr>@endforelse</tbody></table></div>
        <button class="btn btn-primary btn-sm mt-3">Assign selected to {{ $selected->display_name }}</button>
        <div class="mt-2">{{ $candidates->links() }}</div>
    </form>
    <form method="POST" action="{{ route('admin.staff.assignments.destroy') }}" class="rounded-xl bg-white p-4 shadow-sm">@csrf @method('DELETE')<input type="hidden" name="staff_id" value="{{ $selected->id }}">
        <h2 class="mb-2 font-bold">Assigned to {{ $selected->display_name }}</h2>
        <div class="max-h-96 overflow-y-auto"><table class="w-full"><tbody>@forelse($assigned as $a)<tr class="border-t"><td class="td w-8"><input type="checkbox" name="bookings[]" value="{{ $a->assignable_id }}" class="h-4 w-4"></td><td class="td font-mono">{{ $a->booking?->booking_token }}</td><td class="td">{{ $a->booking?->full_name }}</td></tr>@empty<tr><td class="td">Nothing assigned.</td></tr>@endforelse</tbody></table></div>
        <button class="btn btn-ghost btn-sm mt-3">Remove selected</button>
        <div class="mt-2">{{ $assigned->links() }}</div>
    </form>
</div>
@else<p class="rounded-lg bg-white p-4 shadow-sm">Choose a staff member to view and manage their assigned bookings. Staff with scope <b>Assigned Records Only</b> can only see these.</p>@endif
@endsection
