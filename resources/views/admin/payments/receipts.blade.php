@extends('layouts.admin', ['title' => 'Payment Receipts'])
@section('content')
<form method="GET" class="mb-4 flex gap-2 rounded-xl bg-white p-3 shadow-sm"><input class="field max-w-xs" name="q" value="{{ request('q') }}" placeholder="Receipt no / name / mobile / token"><button class="btn btn-primary btn-sm">Search</button></form>
<div class="overflow-x-auto rounded-xl bg-white shadow-sm"><table class="w-full"><thead class="bg-stone-50"><tr><th class="th">Receipt</th><th class="th">Token</th><th class="th">Passenger</th><th class="th">Date</th><th class="th">Method</th><th class="th">Amount</th><th class="th">Recorded by</th><th class="th"></th></tr></thead><tbody>
    @forelse($payments as $p)
        <tr class="border-t"><td class="td font-mono font-bold">{{ $p->receipt_number }}</td><td class="td">{{ $p->booking->booking_token }}</td><td class="td">{{ $p->booking->full_name }}</td>
            <td class="td">{{ $p->payment_date->format('d-m-Y') }}</td><td class="td">{{ $p->method_label }}</td><td class="td font-bold">{{ money($p->amount) }}</td><td class="td">{{ $p->recorder?->display_name }}</td>
            <td class="td whitespace-nowrap">@if(auth()->user()->hasAccess('receipts.print'))<a class="btn btn-ghost btn-sm" target="_blank" href="{{ route('admin.receipts.show', $p) }}">Print</a>@endif @if(auth()->user()->hasAccess('receipts.download'))<a class="btn btn-ghost btn-sm" href="{{ route('admin.receipts.download', $p) }}">Download</a>@endif @if(auth()->user()->isSuperAdmin())<form method="POST" action="{{ route('admin.payments.destroy', $p) }}" class="inline" onsubmit="return confirm('भुगतान {{ $p->receipt_number }} डिलीट करें? यह पूर्ववत नहीं होगा।')">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-red-700">Delete</button></form>@endif</td></tr>
    @empty<tr><td class="td" colspan="8">No receipts yet.</td></tr>@endforelse
</tbody></table></div>
<div class="mt-4">{{ $payments->links() }}</div>
@endsection
