@extends('layouts.admin', ['title' => 'Staff Activity Logs'])
@section('content')
<form method="GET" class="mb-4 flex flex-wrap items-end gap-2 rounded-xl bg-white p-3 shadow-sm">
    <select class="field w-auto" name="staff"><option value="">All staff</option>@foreach($staffList as $s)<option value="{{ $s->id }}" @selected(request('staff') == $s->id)>{{ $s->display_name }}</option>@endforeach</select>
    <select class="field w-auto" name="module"><option value="">All modules</option>@foreach($modules as $m)<option @selected(request('module') === $m)>{{ $m }}</option>@endforeach</select>
    <input class="field max-w-[10rem]" name="action" value="{{ request('action') }}" placeholder="Action prefix">
    <select class="field w-auto" name="status"><option value="">Any status</option>@foreach(['success','failed','denied'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select>
    <input class="field w-auto" type="date" name="from" value="{{ request('from') }}"><input class="field w-auto" type="date" name="to" value="{{ request('to') }}">
    <button class="btn btn-primary btn-sm">Filter</button>
</form>
<div class="overflow-x-auto rounded-xl bg-white shadow-sm"><table class="w-full"><thead class="bg-stone-50"><tr><th class="th">Time</th><th class="th">Staff</th><th class="th">Module</th><th class="th">Action</th><th class="th">Record</th><th class="th">Changes</th><th class="th">Status</th><th class="th">IP</th></tr></thead><tbody>
@foreach($logs as $l)<tr class="border-t align-top"><td class="td whitespace-nowrap">{{ $l->created_at->format('d-m-Y H:i:s') }}</td><td class="td">{{ $l->staff_name ?? '—' }}</td><td class="td">{{ $l->module }}</td><td class="td font-semibold">{{ $l->action }}</td><td class="td">{{ $l->entity_type }} {{ $l->entity_id ? '#'.$l->entity_id : '' }}</td>
<td class="td text-xs"><div class="max-w-xs break-words">@if($l->old_values)<div class="text-red-700">− {{ json_encode($l->old_values, JSON_UNESCAPED_UNICODE) }}</div>@endif @if($l->new_values)<div class="text-green-700">+ {{ json_encode($l->new_values, JSON_UNESCAPED_UNICODE) }}</div>@endif</div></td>
<td class="td"><span class="rounded px-2 py-0.5 text-xs font-bold {{ $l->status === 'success' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">{{ $l->status }}</span></td><td class="td">{{ $l->ip_address }}</td></tr>@endforeach
</tbody></table></div><div class="mt-4">{{ $logs->links() }}</div>
@endsection
