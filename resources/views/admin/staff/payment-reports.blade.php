@extends('layouts.admin', ['title' => 'Staff Payment Reports'])
@section('content')
<form method="GET" class="mb-4 flex flex-wrap items-end gap-2 rounded-xl bg-white p-3 shadow-sm">
    <select class="field w-auto" name="staff"><option value="">All staff</option>@foreach($staffList as $s)<option value="{{ $s->id }}" @selected(request('staff') == $s->id)>{{ $s->display_name }}</option>@endforeach</select>
    <select class="field w-auto" name="method"><option value="">Any method</option>@foreach(config('yatra.payment_methods') as $k => $l)<option value="{{ $k }}" @selected(request('method') === $k)>{{ $l }}</option>@endforeach</select>
    <select class="field w-auto" name="reconciled"><option value="">Reconciled: any</option><option value="yes" @selected(request('reconciled') === 'yes')>Reconciled</option><option value="no" @selected(request('reconciled') === 'no')>Not reconciled</option></select>
    <input class="field w-auto" type="date" name="from" value="{{ request('from') }}"><input class="field w-auto" type="date" name="to" value="{{ request('to') }}">
    <button class="btn btn-primary btn-sm">Filter</button>
    @if($canExport)@foreach(['xlsx' => 'Excel', 'csv' => 'CSV', 'pdf' => 'PDF'] as $f => $l)<a class="btn btn-ghost btn-sm" href="{{ route('admin.staff.payments', array_merge(request()->query(), ['format' => $f])) }}">{{ $l }}</a>@endforeach @endif
</form>
<div class="mb-4 grid gap-3 md:grid-cols-3">@foreach($summary as $s)<div class="rounded-xl bg-white p-4 shadow-sm"><div class="font-bold">{{ $s['user']?->display_name ?? 'Unknown' }}</div><div class="text-2xl font-bold text-maroon-800">{{ money($s['total']) }}</div><div class="text-xs text-stone-600">{{ $s['count'] }} payments · reconciled {{ money($s['reconciled']) }} · pending {{ money($s['unreconciled']) }}</div></div>@endforeach</div>
<form method="POST" action="{{ route('admin.staff.reconcile') }}">@csrf
<div class="overflow-x-auto rounded-xl bg-white shadow-sm"><table class="w-full"><thead class="bg-stone-50"><tr>@if($canReconcile)<th class="th"></th>@endif<th class="th">Receipt</th><th class="th">Collected by</th><th class="th">Passenger</th><th class="th">Method</th><th class="th">Collected at</th><th class="th">Amount</th><th class="th">Reconciled</th></tr></thead><tbody>
@forelse($payments as $p)<tr class="border-t">@if($canReconcile)<td class="td">@unless($p->reconciled_at)<input type="checkbox" name="payments[]" value="{{ $p->id }}">@endunless</td>@endif<td class="td font-mono">{{ $p->receipt_number }}</td><td class="td">{{ $p->recorder?->display_name }}</td><td class="td">{{ $p->booking->full_name }}</td><td class="td">{{ $p->method_label }}</td><td class="td whitespace-nowrap">{{ ($p->collected_at ?? $p->created_at)->format('d-m-Y H:i') }}</td><td class="td">{{ money($p->amount) }}</td><td class="td text-xs">{{ $p->reconciled_at ? 'Yes – '.$p->reconciler?->display_name : 'No' }}</td></tr>@empty<tr><td class="td" colspan="8">No payments.</td></tr>@endforelse
</tbody></table></div>
@if($canReconcile)<button class="btn btn-primary btn-sm mt-3">Mark selected as reconciled</button>@endif
</form>
@endsection
