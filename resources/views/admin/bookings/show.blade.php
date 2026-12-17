@extends('layouts.admin', ['title' => $booking->booking_token])
@section('content')
@php
    $me = auth()->user();
    $sens = $me->can('viewSensitive', $booking);
    $showPay = $me->can('viewPayments', $booking);
@endphp
<div class="mb-4 flex flex-wrap gap-2 no-print">
    @can('update', $booking)<a class="btn btn-ghost btn-sm" href="{{ route('admin.bookings.edit', $booking) }}">Edit details</a>@endcan
    @can('ticket', $booking)<a class="btn btn-ghost btn-sm" target="_blank" href="{{ route('admin.bookings.ticket', $booking) }}">Download / Print ticket</a>@endcan
    @if($booking->booking_status !== 'cancelled')@can('ticketDownload', $booking)<a class="btn btn-gold btn-sm" target="_blank" href="{{ route('admin.bookings.idcard', $booking) }}">🆔 Download ID Card</a>@endcan @endif
    @if($sens)<a class="btn btn-ghost btn-sm" href="tel:{{ $booking->mobile_number }}">📞 Call</a>
    <a class="btn btn-ghost btn-sm" target="_blank" href="https://wa.me/91{{ $booking->mobile_number }}">WhatsApp</a>@endif
    @if($booking->booking_status !== 'confirmed') @can('confirm', $booking)<form method="POST" action="{{ route('admin.bookings.confirm', $booking) }}">@csrf<button class="btn btn-sm bg-green-600 text-white">Confirm booking</button></form>@endcan @endif
    @if($booking->booking_status !== 'cancelled') @can('cancel', $booking)<form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" onsubmit="return confirm('Cancel this booking?')">@csrf<button class="btn btn-sm bg-red-600 text-white">Cancel booking</button></form>@endcan @endif
    @can('delete', $booking)<form method="POST" action="{{ route('admin.bookings.destroy', $booking) }}" onsubmit="return confirm('यह बुकिंग ({{ $booking->booking_token }}) डिलीट करें? इसे पूर्ववत नहीं किया जा सकेगा।')">@csrf @method('DELETE')<button class="btn btn-sm" style="background:#b91c1c;color:#fff">Delete</button></form>@endcan
    @can('archive', $booking)<form method="POST" action="{{ route('admin.bookings.archive', $booking) }}">@csrf<button class="btn btn-ghost btn-sm">{{ $booking->archived_at ? 'Unarchive' : 'Archive' }}</button></form>@endcan
</div>

<div class="grid gap-4 lg:grid-cols-3">
    <div class="min-w-0 space-y-4 lg:col-span-2">
        <section class="rounded-xl bg-white p-5 shadow-sm">
            <h2 class="mb-3 font-bold text-maroon-800">Passenger</h2>
            <dl class="grid gap-3 sm:grid-cols-2">
                @foreach(['Seat No.' => $booking->seat_label ?? '—', 'Name' => $booking->full_name, 'Mobile' => $sens ? $booking->mobile_number : substr($booking->mobile_number, 0, 2).'******'.substr($booking->mobile_number, -2), 'Age' => $booking->age, 'Gender' => $booking->gender_label, 'Identity (masked)' => $sens ? ($booking->masked_aadhaar ?? '—') : '—', 'Registered on' => $booking->created_at->format('d-m-Y h:i A'), 'Created by' => $booking->creator?->display_name ?? 'Public form', 'Consent given' => $booking->consent_at?->format('d-m-Y h:i A') ?? '—'] as $k => $v)
                    <div><dt class="text-xs font-bold uppercase text-stone-500">{{ $k }}</dt><dd class="font-semibold">{{ $v }}</dd></div>
                @endforeach
                <div class="sm:col-span-2"><dt class="text-xs font-bold uppercase text-stone-500">Address</dt><dd>{{ $booking->address }}</dd></div>
                @if($me->hasAccess('documents.view_sensitive') && $me->can('update', $booking))
                <div class="sm:col-span-2 border-t pt-3 no-print">
                    <form method="POST" action="{{ route('admin.bookings.aadhaar', $booking) }}" class="flex flex-wrap items-end gap-2">@csrf
                        <div class="min-w-[14rem] flex-1"><label class="label">Aadhaar number {{ $booking->masked_aadhaar ? '(saved: '.$booking->masked_aadhaar.')' : '(not added)' }}</label>
                            <input class="field" name="aadhaar_number" inputmode="numeric" maxlength="12" pattern="[0-9]{12}" placeholder="12 अंक — खाली छोड़कर Save करने पर हट जाएगा" autocomplete="off" value="{{ old('aadhaar_number') }}">
                            @error('aadhaar_number')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror</div>
                        <button class="btn btn-ghost btn-sm">{{ $booking->masked_aadhaar ? 'Update Aadhaar' : 'Add Aadhaar' }}</button>
                    </form>
                    <p class="mt-1 text-xs text-stone-500">Stored encrypted; only the last 4 digits are ever shown (page, ticket, PDF lists).</p>
                </div>
                @endif
                <div><dt class="text-xs font-bold uppercase text-stone-500">Booking status</dt><dd><x-badge type="booking" :value="$booking->booking_status"/></dd></div>
                @if($showPay)<div><dt class="text-xs font-bold uppercase text-stone-500">Payment status</dt><dd><x-badge type="payment" :value="$booking->payment_status"/></dd></div>@endif
            </dl>
            @can('changeStatus', $booking)
            <form method="POST" action="{{ route('admin.bookings.status', $booking) }}" class="mt-4 flex flex-wrap items-end gap-2 border-t pt-3 no-print">@csrf
                <div><label class="label">Change booking status</label><select name="booking_status" class="field">@foreach(config('yatra.booking_statuses') as $k => $l)<option value="{{ $k }}" @selected($booking->booking_status === $k)>{{ $l }}</option>@endforeach</select></div>
                <input class="field w-56" name="note" placeholder="Note (optional)"><button class="btn btn-primary btn-sm">Update</button>
            </form>
            @endcan
        </section>

        @if($showPay)
        <section class="rounded-xl bg-white p-5 shadow-sm">
            <h2 class="mb-3 font-bold text-maroon-800">Payments</h2>
            <div class="overflow-x-auto"><table class="w-full"><thead><tr><th class="th">Receipt</th><th class="th">Date</th><th class="th">Method</th><th class="th">Reference</th><th class="th">Amount</th><th class="th">Collected by</th><th class="th"></th></tr></thead><tbody>
                @forelse($booking->payments as $p)
                    <tr class="border-t"><td class="td font-mono font-bold">{{ $p->receipt_number }}</td><td class="td">{{ $p->payment_date->format('d-m-Y') }}</td><td class="td">{{ $p->method_label }}</td><td class="td">{{ $p->transaction_reference ?: '—' }}</td><td class="td font-bold">{{ money($p->amount) }}</td><td class="td">{{ $p->recorder?->display_name }}<div class="text-xs text-stone-500">{{ ($p->collected_at ?? $p->created_at)->format('d-m-Y H:i') }}</div></td>
                        <td class="td whitespace-nowrap">
                            @can('receiptPrint', $p)<a class="btn btn-ghost btn-sm" target="_blank" href="{{ route('admin.receipts.show', $p) }}">Print</a>@endcan
                            @can('receiptDownload', $p)<a class="btn btn-ghost btn-sm" href="{{ route('admin.receipts.download', $p) }}">PDF</a>@endcan
                            @if($me->isSuperAdmin())<form method="POST" action="{{ route('admin.payments.destroy', $p) }}" class="inline" onsubmit="return confirm('भुगतान {{ $p->receipt_number }} डिलीट करें? यह पूर्ववत नहीं होगा।')">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-red-700">Delete</button></form>@endif
                            @can('correct', $p)<details class="inline"><summary class="btn btn-ghost btn-sm cursor-pointer">Correct</summary>
                                <form method="POST" action="{{ route('admin.payments.correct', $p) }}" class="absolute z-10 mt-1 w-72 space-y-2 rounded-lg border bg-white p-3 shadow-lg">@csrf
                                    <input class="field" type="number" step="0.01" min="0.01" name="amount" value="{{ $p->amount }}" required>
                                    <select class="field" name="payment_method">@foreach(config('yatra.payment_methods') as $k => $l)<option value="{{ $k }}" @selected($p->payment_method === $k)>{{ $l }}</option>@endforeach</select>
                                    <input class="field" name="transaction_reference" value="{{ $p->transaction_reference }}" placeholder="Reference">
                                    <input class="field" name="reason" placeholder="Reason for correction *" required minlength="5">
                                    <button class="btn btn-primary btn-sm">{{ $me->hasAccess('payments.approve') ? 'Apply correction' : 'Request correction' }}</button></form></details>@endcan
                        </td></tr>
                @empty<tr><td class="td" colspan="7">No payment received yet.</td></tr>@endforelse
            </tbody></table></div>
            @foreach($booking->refunds as $r)<p class="mt-2 text-sm {{ $r->status === 'approved' ? 'text-red-700' : 'text-amber-700' }}">Refund {{ money($r->amount) }} on {{ $r->refund_date->format('d-m-Y') }} — <b>{{ $r->status }}</b> {{ $r->reason ? '— '.$r->reason : '' }} @if($me->isSuperAdmin())<form method="POST" action="{{ route('admin.refunds.destroy', $r) }}" class="inline" onsubmit="return confirm('रिफंड डिलीट करें?')">@csrf @method('DELETE')<button class="text-xs font-bold text-red-700 underline">Delete</button></form>@endif</p>@endforeach

            @if($booking->booking_status !== 'cancelled' && $booking->balance > 0)
            @can('recordPayment', $booking)
            <form method="POST" action="{{ route('admin.payments.store', $booking) }}" class="mt-4 grid gap-2 border-t pt-4 sm:grid-cols-3 no-print">@csrf
                <h3 class="font-bold sm:col-span-3">Record offline payment (balance {{ money($booking->balance) }})</h3>
                <div><label class="label">Amount received (₹)</label><input class="field" type="number" step="0.01" min="0.01" max="{{ $booking->balance }}" name="amount" value="{{ old('amount', $booking->balance) }}" required></div>
                <div><label class="label">Method</label><select class="field" name="payment_method">@foreach(config('yatra.payment_methods') as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                <div><label class="label">Collection date</label><input class="field" type="date" name="payment_date" value="{{ old('payment_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></div>
                <div><label class="label">Transaction reference</label><input class="field" name="transaction_reference" maxlength="120"></div>
                <div class="sm:col-span-2"><label class="label">Remarks</label><input class="field" name="remarks" maxlength="500"></div>
                <div class="sm:col-span-3"><button class="btn btn-primary">Save payment &amp; generate receipt</button></div>
            </form>
            @endcan
            @endif
            @if($booking->net_paid > 0)
            @can('requestRefund', $booking)
            <details class="mt-4 border-t pt-3 no-print"><summary class="cursor-pointer font-bold text-red-700">{{ $me->hasAccess('refunds.approve') ? 'Record refund' : 'Request refund (needs approval)' }}</summary>
                <form method="POST" action="{{ route('admin.payments.refund', $booking) }}" class="mt-2 grid gap-2 sm:grid-cols-3">@csrf
                    <div><label class="label">Refund amount</label><input class="field" type="number" step="0.01" min="0.01" max="{{ $booking->net_paid }}" name="amount" required></div>
                    <div><label class="label">Date</label><input class="field" type="date" name="refund_date" value="{{ now()->toDateString() }}" required></div>
                    <div><label class="label">Method</label><select class="field" name="method">@foreach(config('yatra.payment_methods') as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
                    <div><label class="label">Reference</label><input class="field" name="reference"></div>
                    <div class="sm:col-span-2"><label class="label">Reason</label><input class="field" name="reason"></div>
                    <div><button class="btn btn-sm bg-red-600 text-white">Save refund</button></div>
                </form></details>
            @endcan
            @endif
        </section>
        @endif

        <section class="rounded-xl bg-white p-5 shadow-sm">
            <h2 class="mb-3 font-bold text-maroon-800">Status history</h2>
            <ul class="space-y-1 text-sm">@foreach($booking->histories as $h)<li><span class="text-stone-500">{{ $h->created_at->format('d-m-Y H:i') }}</span> — <b>{{ $h->type }}</b>: {{ $h->from_status ?? '—' }} → <b>{{ $h->to_status }}</b> {{ $h->note ? '('.$h->note.')' : '' }} <span class="text-stone-400">{{ $h->user?->display_name }}</span></li>@endforeach</ul>
        </section>
    </div>

    <div class="min-w-0 space-y-4">
        @if($showPay)
        <section class="rounded-xl bg-white p-5 shadow-sm">
            <h2 class="mb-3 font-bold text-maroon-800">Fee &amp; balance</h2>
            <dl class="space-y-1"><div class="flex justify-between"><dt>Ticket fee</dt><dd>{{ money($booking->ticket_amount) }}</dd></div><div class="flex justify-between"><dt>Discount</dt><dd>{{ money($booking->discount_amount) }}</dd></div>
                <div class="flex justify-between"><dt>Payable</dt><dd class="font-bold">{{ money($booking->payable) }}</dd></div><div class="flex justify-between"><dt>Paid</dt><dd>{{ money($booking->paid_amount) }}</dd></div>
                <div class="flex justify-between"><dt>Refunded</dt><dd>{{ money($booking->refunded_amount) }}</dd></div><div class="flex justify-between border-t pt-1 text-lg font-bold text-maroon-800"><dt>Balance</dt><dd>{{ money($booking->balance) }}</dd></div></dl>
            @can('editFee', $booking)
            <form method="POST" action="{{ route('admin.payments.fee', $booking) }}" class="mt-3 space-y-2 border-t pt-3 no-print">@csrf
                <div><label class="label">Individual fee (₹)</label><input class="field" type="number" step="0.01" min="0" name="ticket_amount" value="{{ $booking->ticket_amount }}"></div>
                <div><label class="label">Discount (₹)</label><input class="field" type="number" step="0.01" min="0" name="discount_amount" value="{{ $booking->discount_amount }}"></div>
                <button class="btn btn-ghost btn-sm">Update fee</button>
            </form>
            @endcan
        </section>
        @endif
        @can('viewDocuments', $booking)
        <section class="rounded-xl bg-white p-5 shadow-sm">
            <h2 class="mb-3 font-bold text-maroon-800">Identity documents</h2>
            @forelse($booking->documents as $d)
                @continue($d->document_type === 'aadhaar' && ! $me->hasAccess('documents.view_sensitive'))
                <div class="mb-2 flex items-center justify-between gap-2 rounded-lg border p-2 text-sm"><span>{{ $d->type_label }} <span class="text-xs text-stone-500">({{ round($d->file_size / 1024) }} KB · {{ $d->verification_status }})</span></span>
                    <span class="flex gap-1">@can('view', $d)<a class="btn btn-ghost btn-sm" target="_blank" href="{{ route('admin.documents.show', $d) }}">View</a>@endcan @can('download', $d)<a class="btn btn-ghost btn-sm" href="{{ route('admin.documents.download', $d) }}">Download</a>@endcan</span></div>
            @empty<p class="text-sm text-stone-500">No document on file.</p>@endforelse
            <p class="mt-2 text-xs text-stone-500">Every view/download is logged in Audit Logs.</p>
        </section>
        @endcan
    </div>
</div>
@endsection
