@extends('layouts.admin', ['title' => 'Staff Performance'])
@section('content')
<form method="GET" class="mb-4 flex flex-wrap items-end gap-2 rounded-xl bg-white p-3 shadow-sm">
    <select class="field w-auto" name="staff"><option value="">All staff</option>@foreach($staffList as $s)<option value="{{ $s->id }}" @selected(request('staff') == $s->id)>{{ $s->display_name }}</option>@endforeach</select>
    <input class="field w-auto" type="date" name="from" value="{{ request('from') }}"><input class="field w-auto" type="date" name="to" value="{{ request('to') }}">
    <select class="field w-auto" name="booking_status"><option value="">Any booking status</option>@foreach(config('yatra.booking_statuses') as $k => $l)<option value="{{ $k }}" @selected(request('booking_status') === $k)>{{ $l }}</option>@endforeach</select>
    @if($money)<select class="field w-auto" name="payment_status"><option value="">Any payment status</option>@foreach(config('yatra.payment_statuses') as $k => $l)<option value="{{ $k }}" @selected(request('payment_status') === $k)>{{ $l }}</option>@endforeach</select>@endif
    <select class="field w-auto" name="module"><option value="">Any module</option>@foreach($modules as $m)<option @selected(request('module') === $m)>{{ $m }}</option>@endforeach</select>
    <input class="field max-w-[9rem]" name="activity" value="{{ request('activity') }}" placeholder="Activity type">
    <button class="btn btn-primary btn-sm">Filter</button>
    @if($canExport)@foreach(['xlsx' => 'Excel', 'csv' => 'CSV', 'pdf' => 'PDF'] as $f => $l)<a class="btn btn-ghost btn-sm" href="{{ route('admin.staff.performance', array_merge(request()->query(), ['format' => $f])) }}">{{ $l }}</a>@endforeach @endif
</form>
<div class="overflow-x-auto rounded-xl bg-white shadow-sm"><table class="w-full"><thead class="bg-stone-50"><tr><th class="th">Staff</th><th class="th">Created</th><th class="th">Today</th><th class="th">Confirmed</th><th class="th">Cancelled</th>@if($money)<th class="th">Collected</th><th class="th">Receipts</th>@endif<th class="th">Docs verified</th><th class="th">Last login</th></tr></thead><tbody>
@foreach($rows as $r)<tr class="border-t"><td class="td font-semibold">{{ $r['user']->display_name }}<div class="text-xs text-stone-500">{{ $r['user']->employee_id }}</div></td><td class="td">{{ $r['created'] }}</td><td class="td">{{ $r['today'] }}</td><td class="td">{{ $r['confirmed'] }}</td><td class="td">{{ $r['cancelled'] }}</td>@if($money)<td class="td">{{ money($r['collected']) }}</td><td class="td">{{ $r['receipts'] }}</td>@endif<td class="td">{{ $r['verified'] }}</td><td class="td text-xs">{{ $r['last_login']?->format('d-m-Y H:i') ?? 'Never' }}</td></tr>@endforeach
</tbody></table></div>
<div class="mt-4 overflow-x-auto rounded-xl bg-white p-4 shadow-sm"><h2 class="mb-2 font-bold">Recent activities</h2><table class="w-full"><tbody>
@forelse($recent as $l)<tr class="border-t"><td class="td whitespace-nowrap">{{ $l->created_at->format('d-m H:i') }}</td><td class="td">{{ $l->staff_name }}</td><td class="td font-semibold">{{ $l->action }}</td><td class="td">{{ $l->entity_type }} {{ $l->entity_id ? '#'.$l->entity_id : '' }}</td></tr>@empty<tr><td class="td">No activity.</td></tr>@endforelse
</tbody></table></div>
@endsection
