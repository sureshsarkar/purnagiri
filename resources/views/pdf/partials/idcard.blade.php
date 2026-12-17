{{-- One side of a Yatra ID card. Vars: $b (Booking), $side ('front'|'back'), $qr, $logo, $banner, $schedule, $site, $cut (bool) --}}
@php
    $isHi = fn ($s) => (bool) preg_match('/[^\x00-\x7F]/', (string) $s);
    $nm = (string) $b->full_name;
    $len = mb_strlen($nm);
    $nmSize = $len <= 16 ? 16 : ($len <= 24 ? 13.5 : ($len <= 34 ? 11.5 : 10));
    $payBg = ['paid' => '#15803d', 'partial' => '#c2410c', 'pending' => '#b91c1c', 'refunded' => '#555555'][$b->payment_status] ?? '#555555';
    $bkBg = ['confirmed' => '#15803d', 'registered' => '#b45309', 'completed' => '#1d4ed8', 'cancelled' => '#555555'][$b->booking_status] ?? '#b45309';
@endphp
@if($side === 'front')
<div class="card {{ ($cut ?? false) ? 'cut' : '' }}">
    <div class="hdr">
        <div class="slot"></div>
        <table><tr>
            <td style="width:52pt; text-align:center"><img src="{{ $logo }}" width="40" height="40"></td>
            <td style="padding-right:8pt">
                <div class="t1">SHRI MATA PURNAGIRI DHAAM</div>
                <div class="t2">YATRA 2027</div>
                <div class="jmd hi">जय माता दी &nbsp;·&nbsp; <span style="font-family:'DejaVu Sans'; font-size:7pt; letter-spacing:1pt">YATRI ID CARD</span></div>
            </td>
        </tr></table>
    </div>
    <div class="stripe"></div><div class="stripe2"></div>
    <div class="mid">
        <table style="height:78pt"><tr>
            <td style="width:100pt; text-align:center"><div class="qrframe"><img src="{{ $qr }}" width="62" height="62"></div><div class="qrcap">SCAN TO VERIFY</div></td>
            <td style="padding-right:14pt">
                <div class="seatlab">SEAT NO.</div>
                <div class="seatno">{{ $b->seat_label ?? '—' }}</div>
                <div class="chip" style="background:{{ $bkBg }}">{{ strtoupper($b->booking_status_label) }}</div>
            </td>
        </tr></table>
    </div>
    <div class="namebox">
        <div class="lbl">PASSENGER NAME</div>
        <div class="name {{ $isHi($nm) ? 'hi' : '' }}" style="font-size:{{ $nmSize }}pt">{{ $nm }}</div>
        <div class="tok">{{ $b->booking_token }}</div>
    </div>
    <table class="det">
        <tr><td class="k">MOBILE</td><td class="v">{{ $b->mobile_number }}</td></tr>
        <tr><td class="k">AGE / GENDER</td><td class="v">{{ $b->age }} yrs / {{ $b->gender_label }}</td></tr>
        <tr><td class="k">AADHAAR</td><td class="v">{{ $b->masked_aadhaar ?: '—' }}</td></tr>
        <tr><td class="k">DEPARTURE</td><td class="v">{{ hdate($site['departure_date'], false) }}, {{ htime($site['departure_time'], false) }}</td></tr>
    </table>
    <table class="bot"><tr>
        <td style="width:54%; padding-right:8pt; vertical-align:middle"><div class="chip" style="background:{{ $payBg }}; margin:0">PAYMENT: {{ strtoupper($b->payment_status_label) }}</div></td>
        <td style="vertical-align:middle"><div class="sig" style="margin-top:12pt">Authorised Signature</div></td>
    </tr></table>
    <div class="ftr hi">॥ जय माता दी ॥</div>
</div>
@else
<div class="card {{ ($cut ?? false) ? 'cut' : '' }}">
    <div class="bhdr">YATRA SCHEDULE</div>
    <div class="stripe"></div>
    <table class="sched">
        @foreach($schedule->take(6) as $e)
            <tr>
                <td class="n">{{ $loop->iteration }}</td>
                <td class="{{ $isHi($e->title_en ?: $e->title) ? 'hi' : '' }}"><b>{{ $e->title_en ?: $e->title }}</b></td>
                <td class="d">{{ hdate($e->event_date, false) }}<br>{{ htime($e->event_time, false) }}</td>
            </tr>
        @endforeach
    </table>
    <div class="addr"><span class="lbl">ADDRESS</span><br><span class="{{ $isHi($b->address) ? 'hi' : '' }}">{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', (string) $b->address), 105) }}</span></div>
    <div class="ins"><span class="lbl">IMPORTANT</span><br>
        1. Wear / carry this card throughout the Yatra.<br>
        2. Carry a valid photo ID. Keep medicines with you.<br>
        3. Reach the boarding point on time; keep discipline.<br>
        4. If found, please contact the organiser below.</div>
    <div class="org">
        <div style="padding-top:5pt"><span class="lbl">ORGANISER</span><br><b class="hi">{{ $site['organizer_name'] }}</b> &nbsp; {{ $site['organizer_mobile'] }}</div>
        <div style="font-size:6.4pt; color:#555">{{ $site['email'] }}</div>
    </div>
    <div class="ftr hi">॥ जय माता दी ॥</div>
</div>
@endif
