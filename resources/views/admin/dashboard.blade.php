@extends('layouts.admin', ['title' => 'Dashboard'])
@section('content')
@php
    $tiles = ! $can['bookings'] ? [] : [
        ['Total Passengers', $stats['total'], 'users', 'text-maroon-800'], ["Today's Bookings", $stats['today'], 'ticket', 'text-saffron-700'],
        ['Male', $stats['male'], 'user-circle', 'text-blue-700'], ['Female', $stats['female'], 'user-circle', 'text-pink-700'], ['Other', $stats['other'], 'user-circle', 'text-stone-700'],
        ['Confirmed', $stats['confirmed'], 'check-circle', 'text-green-700'], ['Pending (Registered)', $stats['registered'], 'hourglass', 'text-amber-700'], ['Cancelled', $stats['cancelled'], 'x-circle', 'text-red-700'],
        ['Paid Passengers', $stats['paid'], 'wallet', 'text-green-700'], ['Unpaid Passengers', $stats['unpaid'], 'wallet', 'text-red-700'], ['Partially Paid', $stats['partial'], 'wallet', 'text-orange-700'],
    ];
    $money = ! $can['payments'] ? [] : [
        ['Expected Revenue', $stats['expected']], ['Collected Payment', $stats['collected']], ['Pending Payment', $stats['pending_amount']], ['Refunded Amount', $stats['refunded']],
    ];
@endphp
<div class="grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-6">
    @foreach($tiles as [$l, $v, $i, $c])
        <div class="rounded-xl bg-white p-4 shadow-sm"><div class="flex items-center justify-between"><span class="text-xs font-bold uppercase text-stone-500">{{ $l }}</span><i data-lucide="{{ $i }}" class="h-4 w-4 {{ $c }}"></i></div><div class="mt-1 text-3xl font-bold {{ $c }}">{{ $v }}</div></div>
    @endforeach
</div>
<div class="mt-3 grid grid-cols-2 gap-3 md:grid-cols-4">
    @foreach($money as [$l, $v])
        <div class="rounded-xl bg-gradient-to-br from-maroon-800 to-saffron-700 p-4 text-white shadow-sm"><div class="text-xs font-bold uppercase text-gold-300">{{ $l }}</div><div class="mt-1 text-2xl font-bold">{{ money($v) }}</div></div>
    @endforeach
</div>

@if($can['bookings'] || $can['payments'])
<div class="mt-6 grid gap-4 lg:grid-cols-2">
    @if($can['bookings'])
    <div class="rounded-xl bg-white p-4 shadow-sm"><h2 class="font-bold">Daily bookings (14 days)</h2><div class="h-60"><canvas id="chDaily"></canvas></div></div>
    <div class="rounded-xl bg-white p-4 shadow-sm"><h2 class="font-bold">Weekly bookings (8 weeks)</h2><div class="h-60"><canvas id="chWeekly"></canvas></div></div>
    @endif
    @if($can['payments'])
    <div class="rounded-xl bg-white p-4 shadow-sm"><h2 class="font-bold">Payment collection (₹, 14 days)</h2><div class="h-60"><canvas id="chPay"></canvas></div></div>
    @endif
    @if($can['bookings'])
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-xl bg-white p-4 shadow-sm"><h2 class="font-bold">Gender</h2><div class="h-52"><canvas id="chGender"></canvas></div></div>
        <div class="rounded-xl bg-white p-4 shadow-sm"><h2 class="font-bold">Booking status</h2><div class="h-52"><canvas id="chStatus"></canvas></div></div>
    </div>
    @endif
</div>
@endif

<div class="mt-6 grid gap-4 lg:grid-cols-2">
    @if($can['bookings'])
    <div class="overflow-x-auto rounded-xl bg-white p-4 shadow-sm">
        <h2 class="mb-2 font-bold">Recent bookings</h2>
        <table class="w-full"><thead><tr><th class="th">Token</th><th class="th">Name</th><th class="th">Status</th></tr></thead><tbody>
            @forelse($recentBookings as $b)<tr class="border-t"><td class="td"><a class="font-mono font-bold text-saffron-700" href="{{ route('admin.bookings.show', $b) }}">{{ $b->booking_token }}</a></td><td class="td">{{ $b->full_name }}</td><td class="td"><x-badge type="booking" :value="$b->booking_status"/></td></tr>@empty<tr><td class="td" colspan="3">No bookings yet.</td></tr>@endforelse
        </tbody></table>
    </div>
    @endif
    @if($can['payments'])
    <div class="overflow-x-auto rounded-xl bg-white p-4 shadow-sm">
        <h2 class="mb-2 font-bold">Recent payments</h2>
        <table class="w-full"><thead><tr><th class="th">Receipt</th><th class="th">Passenger</th><th class="th">Amount</th></tr></thead><tbody>
            @forelse($recentPayments as $p)<tr class="border-t"><td class="td"><span class="font-mono font-bold text-saffron-700">{{ $p->receipt_number }}</span></td><td class="td">{{ $p->booking->full_name }}</td><td class="td">{{ money($p->amount) }}</td></tr>@empty<tr><td class="td" colspan="3">No payments yet.</td></tr>@endforelse
        </tbody></table>
    </div>
    @endif
</div>
@if(! $can['bookings'] && ! $can['payments'])
<div class="rounded-xl bg-white p-6 text-center shadow-sm"><p class="text-lg font-semibold">जय माता दी 🙏</p><p class="text-stone-600">Welcome, {{ auth()->user()->display_name }}. Use the menu to open your assigned modules.</p></div>
@endif
@endsection
@push('scripts')
<script>document.addEventListener('DOMContentLoaded', () => window.renderDashboardCharts(@json($charts)));</script>
@endpush
