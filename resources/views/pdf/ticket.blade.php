<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Ticket {{ $booking->booking_token }}</title>
<style>
@include('pdf.partials.fonts')
@page { margin: 18px; }
body { font-size: 11px; color: #222; margin: 0; }
.frame { border: 3px double {{ $site['ticket_accent'] }}; padding: 12px; }
table { width: 100%; border-collapse: collapse; }
.head td { vertical-align: middle; }
h1 { font-size: 17px; margin: 0; color: #7f1d1d; letter-spacing: .5px; }
.jmd { font-size: 20px; color: {{ $site['ticket_accent'] }}; font-weight: bold; }
.banner { text-align: center; font-weight: bold; font-size: 13px; padding: 7px; margin: 8px 0; color: #fff; background: {{ $booking->payment_status === 'paid' ? '#15803d' : ($booking->payment_status === 'pending' ? '#b91c1c' : '#c2410c') }}; }
.kv td { padding: 5px 6px; border-bottom: 1px solid #e7d9b9; }
.kv td.k { width: 32%; color: #666; font-weight: bold; }
.token { font-size: 20px; font-weight: bold; letter-spacing: 2px; color: #7f1d1d; }
.sched th { background: {{ $site['ticket_accent'] }}; color: #fff; padding: 5px; text-align: left; font-size: 10px; }
.sched td { padding: 5px; border-bottom: 1px solid #e7d9b9; }
.small { font-size: 9.5px; color: #444; }
h3 { margin: 10px 0 4px; font-size: 12px; color: #7f1d1d; }
</style></head><body>
<div class="frame">
<table class="head"><tr>
    <td style="width:70px"><img src="{{ $logo }}" width="62" height="62"></td>
    <td><h1>{{ $site['site_name_en'] }}</h1><div class="small">{{ $site['org_name_en'] }}</div></td>
    <td style="width:120px; text-align:right"><span class="jmd hi">जय माता दी</span></td>
</tr></table>

<div class="banner" @if($booking->booking_status === 'cancelled') style="background:#555" @endif>@if($booking->booking_status === 'cancelled')REGISTRATION CANCELLED — NOT VALID FOR TRAVEL @else REGISTRATION TICKET – {{ ['pending' => 'PAYMENT PENDING', 'partial' => 'PAYMENT PARTIALLY RECEIVED', 'paid' => 'PAYMENT RECEIVED'][$booking->payment_status] ?? 'PAYMENT '.strtoupper($booking->payment_status) }}@endif</div>

<table><tr>
    <td style="width:68%; vertical-align:top">
        <div class="small">BOOKING TOKEN</div><div class="token">{{ $booking->booking_token }}</div>
        <table class="kv" style="margin-top:6px">
            <tr><td class="k">Passenger Name</td><td class="{{ preg_match('/[^\x00-\x7F]/', $booking->full_name) ? 'hi' : '' }}"><b>{{ $booking->full_name }}</b></td></tr>
            <tr><td class="k">Seat Number</td><td><b>{{ $booking->seat_label ?? '—' }}</b> <span class="small">(may change if an earlier booking is cancelled)</span></td></tr>
            <tr><td class="k">Mobile Number</td><td>{{ $booking->mobile_number }}</td></tr>
            <tr><td class="k">Age / Gender</td><td>{{ $booking->age }} / {{ $booking->gender_label }}</td></tr>
            @if($booking->masked_aadhaar)<tr><td class="k">Aadhaar (masked)</td><td>{{ $booking->masked_aadhaar }}</td></tr>@endif
            <tr><td class="k">Booking Date</td><td>{{ $booking->created_at->format('d M Y, h:i A') }}</td></tr>
            <tr><td class="k">Departure</td><td><b>{{ hdate($site['departure_date'], false) }}, {{ htime($site['departure_time'], false) }}</b></td></tr>
            <tr><td class="k">Booking Status</td><td>{{ strtoupper($booking->booking_status_label) }}</td></tr>
            <tr><td class="k">Payment Status</td><td>{{ strtoupper($booking->payment_status_label) }}</td></tr>
        </table>
    </td>
    <td style="vertical-align:top; text-align:center; padding-left:10px">
        <img src="{{ $qr }}" width="130" height="130"><div class="small">Scan to verify booking<br>(authorised staff only)</div>
        <img src="{{ $banner }}" width="70" height="70" style="margin-top:8px">
    </td>
</tr></table>

<h3>YATRA SCHEDULE</h3>
<table class="sched">
    <tr><th>#</th><th>Event</th><th>Date</th><th>Time</th></tr>
    @foreach($schedule as $e)
        <tr><td>{{ $loop->iteration }}</td><td>{{ $e->title_en ?: $e->title }}</td><td>{{ hdate($e->event_date, false) }}</td><td>{{ htime($e->event_time, false) }}</td></tr>
    @endforeach
</table>

<h3>IMPORTANT INSTRUCTIONS</h3>
<div class="small">
    1. Please carry this ticket and a valid photo ID during the Yatra.<br>
    2. This is a registration ticket only; final confirmation and fee collection are done by the organising committee.<br>
    3. Please reach the boarding point on time. Maintain discipline and peace during the journey.<br>
    4. Keep your necessary medicines and personal belongings with you.
</div>
<p class="small hi">{{ $site['ticket_notes'] }}</p>

<table style="margin-top:14px"><tr>
    <td class="small" style="width:60%">Organizer: <b class="hi">{{ $site['organizer_name'] }}</b><br>Mobile: {{ $site['organizer_mobile'] }} &nbsp; Email: {{ $site['email'] }}</td>
    <td style="text-align:center"><div style="border-top:1px solid #333; margin-top:26px; padding-top:3px" class="small">Authorised Signature</div></td>
</tr></table>
<p style="text-align:center; margin:8px 0 0" class="hi"><b style="font-size:14px; color:{{ $site['ticket_accent'] }}">जय माता दी</b></p>
</div>
</body></html>
