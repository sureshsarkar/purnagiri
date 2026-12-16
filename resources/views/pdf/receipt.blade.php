<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Receipt {{ $payment->receipt_number }}</title>
<style>
@include('pdf.partials.fonts')
@page { margin: 22px; }
body { font-size: 12px; color: #222; }
.frame { border: 3px double {{ $site['receipt_accent'] }}; padding: 16px; }
table { width: 100%; border-collapse: collapse; }
h1 { font-size: 18px; margin: 0; color: {{ $site['receipt_accent'] }}; }
.title { text-align: center; font-size: 16px; font-weight: bold; letter-spacing: 3px; margin: 12px 0; padding: 6px; border-top: 2px solid {{ $site['receipt_accent'] }}; border-bottom: 2px solid {{ $site['receipt_accent'] }}; }
.kv td { padding: 7px 8px; border-bottom: 1px solid #e5d9bd; }
.kv td.k { width: 38%; color: #666; font-weight: bold; }
.total td { font-size: 14px; font-weight: bold; background: #fdf0d6; }
.small { font-size: 10px; color: #444; }
</style></head><body>
<div class="frame">
<table><tr>
    <td style="width:70px"><img src="{{ $logo }}" width="62" height="62"></td>
    <td><h1>{{ $site['org_name_en'] }}</h1><div class="small">{{ $site['site_name_en'] }}</div></td>
    <td style="text-align:right" class="hi"><b style="font-size:16px; color:{{ $site['receipt_accent'] }}">जय माता दी</b></td>
</tr></table>
<div class="title">PAYMENT RECEIPT</div>
<table class="kv">
    <tr><td class="k">Receipt Number</td><td><b>{{ $payment->receipt_number }}</b></td></tr>
    <tr><td class="k">Payment Date</td><td>{{ $payment->payment_date->format('d M Y') }}</td></tr>
    <tr><td class="k">Booking Token</td><td><b>{{ $booking->booking_token }}</b></td></tr>
    <tr><td class="k">Passenger Name</td><td class="{{ preg_match('/[^\x00-\x7F]/', $booking->full_name) ? 'hi' : '' }}">{{ $booking->full_name }}</td></tr>
    <tr><td class="k">Mobile Number</td><td>{{ $booking->mobile_number }}</td></tr>
    <tr><td class="k">Total Yatra Fee</td><td>{{ money($booking->ticket_amount) }}@if($booking->discount_amount > 0) &nbsp;(Discount: {{ money($booking->discount_amount) }}; Payable: {{ money($booking->payable) }})@endif</td></tr>
    <tr class="total"><td class="k">Amount Received (this receipt)</td><td>{{ money($payment->amount) }}</td></tr>
    <tr><td class="k">Total Paid (to date)</td><td>{{ money($paidToDate) }}</td></tr>
    <tr><td class="k">Remaining Balance</td><td><b>{{ money($balanceAfter) }}</b></td></tr>
    <tr><td class="k">Payment Method</td><td>{{ $payment->method_label }}@if($payment->transaction_reference) &nbsp;(Ref: {{ $payment->transaction_reference }})@endif</td></tr>
    <tr><td class="k">Payment Status</td><td>{{ strtoupper($balanceAfter <= 0.001 ? 'Paid' : 'Partially Paid') }}</td></tr>
    @if($payment->remarks)<tr><td class="k">Remarks</td><td>{{ $payment->remarks }}</td></tr>@endif
</table>
<p class="small hi" style="margin-top:12px">{{ $site['receipt_notes'] }}</p>
<table style="margin-top:20px"><tr>
    <td class="small" style="width:60%">Organizer: <b class="hi">{{ $site['organizer_name'] }}</b><br>Mobile: {{ $site['organizer_mobile'] }}<br>Email: {{ $site['email'] }}</td>
    <td style="text-align:center"><div style="border-top:1px solid #333; margin-top:34px; padding-top:3px" class="small">Authorised Signature</div></td>
</tr></table>
<p class="small" style="text-align:center; margin-top:14px">This is a payment receipt, separate from the Registration Ticket. Generated on {{ now()->format('d M Y, h:i A') }}</p>
</div></body></html>
