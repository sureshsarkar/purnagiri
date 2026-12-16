@extends('layouts.admin', ['title' => 'Audit Logs'])
@section('content')
<form method="GET" class="mb-4 flex gap-2 rounded-xl bg-white p-3 shadow-sm"><input class="field max-w-xs" name="q" value="{{ request('q') }}" placeholder="Filter by action / entity"><button class="btn btn-primary btn-sm">Filter</button></form>
<div class="overflow-x-auto rounded-xl bg-white shadow-sm"><table class="w-full"><thead class="bg-stone-50"><tr><th class="th">Time</th><th class="th">User</th><th class="th">Action</th><th class="th">Entity</th><th class="th">IP</th><th class="th">Details</th></tr></thead><tbody>
    @foreach($logs as $l)<tr class="border-t"><td class="td whitespace-nowrap">{{ $l->created_at->format('d-m-Y H:i:s') }}</td><td class="td">{{ $l->user?->name ?? '—' }}</td><td class="td font-semibold">{{ $l->action }}</td><td class="td">{{ $l->entity_type }} {{ $l->entity_id ? '#'.$l->entity_id : '' }}</td><td class="td">{{ $l->ip_address }}</td><td class="td text-xs">{{ $l->meta ? json_encode($l->meta, JSON_UNESCAPED_UNICODE) : '' }}</td></tr>@endforeach
</tbody></table></div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
