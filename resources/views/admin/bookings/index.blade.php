@extends('layouts.admin', ['title' => $title])
@section('content')
@php
    $q = request()->query();
    $sortLink = fn ($col) => request()->fullUrlWithQuery(['sort' => $col, 'dir' => ($sort === $col && $dir === 'asc') ? 'desc' : 'asc']);
    $arrow = fn ($col) => $sort === $col ? ($dir === 'asc' ? ' ▲' : ' ▼') : '';
    $me = auth()->user();
    $showMoney = $me->hasAccess('payments.view');
    $exp = request()->only(['q', 'gender', 'booking_status', 'payment_status', 'from', 'to', 'archived', 'sort', 'dir']) + ['scope' => $scope];
    $routeSelf = $scope ? route('admin.bookings.scope', $scope) : route('admin.bookings.index');
@endphp
<form method="GET" action="{{ $routeSelf }}" class="mb-4 grid gap-2 rounded-xl bg-white p-3 shadow-sm sm:grid-cols-2 lg:grid-cols-7">
    <input class="field lg:col-span-2" name="q" value="{{ request('q') }}" placeholder="Search name / mobile / token">
    <select class="field" name="gender"><option value="">Gender: all</option>@foreach(config('yatra.genders') as $k => $l)<option value="{{ $k }}" @selected(request('gender') === $k)>{{ $l }}</option>@endforeach</select>
    @unless($scope && $scope !== 'passengers')<select class="field" name="booking_status"><option value="">Booking: all</option>@foreach(config('yatra.booking_statuses') as $k => $l)<option value="{{ $k }}" @selected(request('booking_status') === $k)>{{ $l }}</option>@endforeach</select>@endunless
    <select class="field" name="payment_status"><option value="">Payment: all</option>@foreach(config('yatra.payment_statuses') as $k => $l)<option value="{{ $k }}" @selected(request('payment_status') === $k)>{{ $l }}</option>@endforeach</select>
    <input class="field" type="date" name="from" value="{{ request('from') }}" title="From date">
    <input class="field" type="date" name="to" value="{{ request('to') }}" title="To date">
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="archived" value="1" @checked(request()->boolean('archived'))> Archived</label>
    <div class="flex flex-wrap gap-2 lg:col-span-6"><button class="btn btn-primary btn-sm">Filter</button><a href="{{ $routeSelf }}" class="btn btn-ghost btn-sm">Reset</a>@if($me->hasAccess('reports.export'))<a href="{{ route('admin.bookings.export', $exp + ['format' => 'pdf']) }}" class="btn btn-ghost btn-sm text-maroon-800">⬇ PDF</a><a href="{{ route('admin.bookings.export', $exp + ['format' => 'xlsx']) }}" class="btn btn-ghost btn-sm">Excel</a><a href="{{ route('admin.bookings.export', $exp + ['format' => 'csv']) }}" class="btn btn-ghost btn-sm">CSV</a>@endif
        @if(($idCardCount ?? 0) > 0)
            @php $idParts = (int) ceil($idCardCount / \App\Services\IdCardService::CHUNK); $idq = $exp; @endphp
            <div class="relative" x-data="{ o: false }" @click.outside="o=false" @keydown.escape="o=false">
                <button type="button" class="btn btn-ghost btn-sm text-maroon-800" @click="o=!o" :aria-expanded="o">🆔 ID Cards ({{ $idCardCount }}) ▾</button>
                <div x-show="o" x-cloak x-transition class="absolute left-0 z-30 mt-1 w-64 max-w-[85vw] rounded-xl border bg-white p-1.5 text-sm shadow-lg">
                    @for($i = 1; $i <= min($idParts, 30); $i++)
                        @php $from = ($i - 1) * \App\Services\IdCardService::CHUNK + 1; $to = min($i * \App\Services\IdCardService::CHUNK, $idCardCount); @endphp
                        <div class="px-2 pb-0.5 pt-1 text-[11px] font-bold uppercase tracking-wide text-stone-500">@if($idParts > 1)Cards {{ $from }}–{{ $to }}@else All {{ $idCardCount }} cards @endif</div>
                        <a class="block rounded-lg px-2 py-2 font-semibold hover:bg-saffron-100" target="_blank" href="{{ route('admin.bookings.idcards', $idq + ['layout' => 'sheet', 'part' => $i]) }}">A4 sheet · 2 ID cards per page (front + back side by side)</a>
                        <a class="block rounded-lg px-2 py-2 font-semibold hover:bg-saffron-100" target="_blank" href="{{ route('admin.bookings.idcards', $idq + ['layout' => 'single', 'part' => $i]) }}">One card per page (card printer)</a>
                    @endfor
                </div>
            </div>
        @endif
        @if($me->hasAccess('bookings.create'))<a href="{{ route('admin.bookings.create') }}" class="btn btn-gold btn-sm ml-auto">+ Add booking</a>@endif</div>
</form>

<div class="overflow-x-auto rounded-xl bg-white shadow-sm">
    <table class="w-full">
        <thead class="bg-stone-50"><tr>
            <th class="th">#</th><th class="th"><a href="{{ $sortLink('seat_number') }}">Seat{!! $arrow('seat_number') !!}</a></th><th class="th"><a href="{{ $sortLink('id') }}">Token{!! $arrow('id') !!}</a></th><th class="th"><a href="{{ $sortLink('full_name') }}">Passenger{!! $arrow('full_name') !!}</a></th>
            <th class="th">Mobile</th><th class="th"><a href="{{ $sortLink('age') }}">Age{!! $arrow('age') !!}</a></th><th class="th">Gender</th><th class="th">Aadhaar</th><th class="th">Address</th>
            <th class="th"><a href="{{ $sortLink('created_at') }}">Booked{!! $arrow('created_at') !!}</a></th><th class="th">Booking</th><th class="th">Payment</th>@if($showMoney)<th class="th text-right">Fee</th><th class="th text-right">Paid</th><th class="th text-right">Balance</th>@endif<th class="th">Actions</th>
        </tr></thead>
        <tbody>
        @forelse($bookings as $b)
            <tr class="border-t hover:bg-stone-50">
                <td class="td">{{ $bookings->firstItem() + $loop->index }}</td>
                <td class="td font-bold text-maroon-800">{{ $b->seat_label ?? '—' }}</td>
                <td class="td font-mono font-bold"><a class="text-saffron-700" href="{{ route('admin.bookings.show', $b) }}">{{ $b->booking_token }}</a></td>
                <td class="td font-semibold">{{ $b->full_name }}</td>
                <td class="td">@if($canSensitive)<a href="tel:{{ $b->mobile_number }}" class="text-blue-700">{{ $b->mobile_number }}</a>@else<span class="text-stone-500">{{ substr($b->mobile_number, 0, 2) }}******{{ substr($b->mobile_number, -2) }}</span>@endif</td>
                <td class="td">{{ $b->age }}</td><td class="td">{{ $b->gender_label }}</td>
                <td class="td whitespace-nowrap text-xs">{{ $canSensitive ? ($b->masked_aadhaar ?? '—') : '—' }}</td>
                <td class="td max-w-[14rem] truncate" title="{{ $b->address }}">{{ $b->address }}</td>
                <td class="td whitespace-nowrap">{{ $b->created_at->format('d-m-Y') }}</td>
                <td class="td"><x-badge type="booking" :value="$b->booking_status"/></td>
                <td class="td"><x-badge type="payment" :value="$b->payment_status"/></td>
                @if($showMoney)<td class="td whitespace-nowrap text-right">₹{{ number_format($b->payable) }}@if((float) $b->discount_amount > 0)<div class="text-[10px] text-stone-500">छूट ₹{{ number_format($b->discount_amount) }}</div>@endif</td>
                <td class="td whitespace-nowrap text-right font-semibold text-green-700">₹{{ number_format($b->net_paid) }}@if((float) $b->refunded_amount > 0)<div class="text-[10px] font-normal text-stone-500">वापसी ₹{{ number_format($b->refunded_amount) }}</div>@endif</td>
                <td class="td whitespace-nowrap text-right font-semibold {{ $b->balance > 0 ? 'text-red-700' : 'text-stone-500' }}">₹{{ number_format($b->balance) }}</td>@endif
                <td class="td whitespace-nowrap">
                    <div class="flex flex-wrap gap-1">
                        <a class="btn btn-ghost btn-sm" href="{{ route('admin.bookings.show', $b) }}">View</a>
                        @if($me->hasAnyAccess(['passengers.edit', 'bookings.edit']))<a class="btn btn-ghost btn-sm" href="{{ route('admin.bookings.edit', $b) }}">Edit</a>@endif
                        @if($me->hasAnyAccess(['tickets.download', 'tickets.print']))<a class="btn btn-ghost btn-sm" target="_blank" href="{{ route('admin.bookings.ticket', $b) }}">Ticket</a>@endif
                        @if($b->booking_status !== 'cancelled' && $me->hasAccess('tickets.download'))<a class="btn btn-ghost btn-sm" target="_blank" href="{{ route('admin.bookings.idcard', $b) }}" title="Yatri ID card">ID Card</a>@endif
                        @if($canSensitive)<a class="btn btn-ghost btn-sm" target="_blank" href="https://wa.me/91{{ $b->mobile_number }}">WhatsApp</a>@endif
                        @if($b->booking_status === 'registered' && $me->hasAccess('bookings.confirm'))
                            <form method="POST" action="{{ route('admin.bookings.confirm', $b) }}">@csrf<button class="btn btn-ghost btn-sm text-green-700">Confirm</button></form>
                        @endif
                        @can('delete', $b)<form method="POST" action="{{ route('admin.bookings.destroy', $b) }}" onsubmit="return confirm('बुकिंग {{ $b->booking_token }} डिलीट करें? Super Admin इसे Trash से restore कर सकता है।')">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-red-700">Delete</button></form>@endcan
                    </div>
                </td>
            </tr>
        @empty
            <tr><td class="td py-8 text-center" colspan="{{ $showMoney ? 15 : 12 }}">No bookings found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $bookings->links() }}</div>
@endsection
