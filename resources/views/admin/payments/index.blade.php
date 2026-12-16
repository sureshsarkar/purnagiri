@extends('layouts.admin', ['title' => 'Payment Management'])
@section('content')
<form method="GET" class="mb-4 flex flex-wrap gap-2 rounded-xl bg-white p-3 shadow-sm">
    <input class="field max-w-xs" name="q" value="{{ request('q') }}" placeholder="Search name / mobile / token">
    <select class="field max-w-[12rem]" name="payment_status"><option value="">Payment: all</option>@foreach(config('yatra.payment_statuses') as $k => $l)<option value="{{ $k }}" @selected(request('payment_status') === $k)>{{ $l }}</option>@endforeach</select>
    <button class="btn btn-primary btn-sm">Filter</button>
</form>
@if($pendingAdjustments->count())
<div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 p-4"><h2 class="font-bold text-amber-900">Pending payment corrections</h2>
@foreach($pendingAdjustments as $a)<form method="POST" action="{{ route('admin.adjustments.decide', $a) }}" class="mt-2 flex flex-wrap items-center gap-2 text-sm">@csrf<span><b>{{ $a->payment->receipt_number }}</b> {{ $a->booking->full_name }}: {{ money($a->old_amount) }} → <b>{{ money($a->new_amount) }}</b> — {{ $a->reason }} <i>({{ $a->requester?->display_name }})</i></span><input class="field max-w-[10rem]" name="note" placeholder="Note"><button name="decision" value="approve" class="btn btn-primary btn-sm">Approve</button><button name="decision" value="reject" class="btn btn-ghost btn-sm">Reject</button></form>@endforeach</div>
@endif
<div class="overflow-x-auto rounded-xl bg-white shadow-sm">
    <table class="w-full"><thead class="bg-stone-50"><tr><th class="th">Token</th><th class="th">Passenger</th><th class="th">Mobile</th><th class="th">Payable</th><th class="th">Paid</th><th class="th">Balance</th><th class="th">Status</th><th class="th"></th></tr></thead><tbody>
        @forelse($bookings as $b)
            <tr class="border-t"><td class="td font-mono font-bold">{{ $b->booking_token }}</td><td class="td">{{ $b->full_name }}</td><td class="td">{{ auth()->user()->hasAccess('passengers.view_sensitive') ? $b->mobile_number : substr($b->mobile_number,0,2).'******'.substr($b->mobile_number,-2) }}</td>
                <td class="td">{{ money($b->payable) }}</td><td class="td">{{ money($b->net_paid) }}</td><td class="td font-bold">{{ money($b->balance) }}</td>
                <td class="td"><x-badge type="payment" :value="$b->payment_status"/></td>
                <td class="td">@if(auth()->user()->hasAccess('bookings.view') || auth()->user()->hasAccess('passengers.view'))<a class="btn btn-primary btn-sm" href="{{ route('admin.bookings.show', $b) }}#payments">Open</a>@endif @can('delete', $b)<form method="POST" action="{{ route('admin.bookings.destroy', $b) }}" class="inline" onsubmit="return confirm('बुकिंग {{ $b->booking_token }} डिलीट करें?')">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-red-700">Delete</button></form>@endcan</td></tr>
        @empty<tr><td class="td" colspan="8">Nothing found.</td></tr>@endforelse
    </tbody></table>
</div>
<div class="mt-4">{{ $bookings->links() }}</div>
<h2 class="mb-2 mt-8 font-bold text-maroon-800">Recent transactions</h2>
<div class="overflow-x-auto rounded-xl bg-white shadow-sm"><table class="w-full"><tbody>
    @foreach($recent as $p)<tr class="border-t"><td class="td font-mono font-bold">{{ $p->receipt_number }}</td><td class="td">{{ $p->booking->full_name }}</td><td class="td">{{ $p->payment_date->format('d-m-Y') }}</td><td class="td">{{ $p->method_label }}</td><td class="td font-bold">{{ money($p->amount) }}</td><td class="td">@if(auth()->user()->isSuperAdmin())<form method="POST" action="{{ route('admin.payments.destroy', $p) }}" class="inline" onsubmit="return confirm('भुगतान {{ $p->receipt_number }} डिलीट करें? यह पूर्ववत नहीं होगा।')">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-red-700">Delete</button></form>@endif</td></tr>@endforeach
</tbody></table></div>
@endsection
