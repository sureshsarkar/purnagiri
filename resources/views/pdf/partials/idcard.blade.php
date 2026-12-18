{{-- One side of a Yatri ID card (PVC size 85.6 x 54 mm, landscape). Vars: $b, $side ('front'|'back'), $qr, $logo, $banner, $schedule, $site --}}
@php
    $isHi = fn ($s) => (bool) preg_match('/[^\x00-\x7F]/', (string) $s);
    $nm = (string) $b->full_name;
    $len = mb_strlen($nm);
    $nmSize = $len <= 16 ? 10.5 : ($len <= 22 ? 9 : ($len <= 30 ? 7.6 : 6.6));
    $payBg = ['paid' => '#15803d', 'partial' => '#c2410c', 'pending' => '#b91c1c', 'refunded' => '#555555'][$b->payment_status] ?? '#555555';
    $payTxt = ['paid' => 'PAID', 'partial' => 'PART PAID', 'pending' => 'PENDING', 'refunded' => 'REFUNDED'][$b->payment_status] ?? strtoupper($b->payment_status_label);
    $bkBg = ['confirmed' => '#15803d', 'registered' => '#b45309', 'completed' => '#1d4ed8', 'cancelled' => '#555555'][$b->booking_status] ?? '#b45309';
@endphp
@if($side === 'front')
<div class="card">
    <div class="a hdr"></div>
    <img class="a" style="left:5pt; top:3.5pt" src="{{ $logo }}" width="20" height="20">
    <div class="a t1" style="left:30pt; top:3.6pt">SHRI MATA PURNAGIRI DHAAM</div>
    <div class="a t2" style="left:30pt; top:11pt">YATRA 2027 &nbsp;·&nbsp; YATRI ID CARD</div>
    <div class="a jmd hi" style="left:150pt; top:9.5pt; width:87pt">जय माता दी</div>
    <div class="a stripe"></div>

    <div class="a qpanel"></div>
    <div class="a qrframe" style="left:4.5pt; top:35pt"><img src="{{ $qr }}" width="48" height="48"></div>
    <div class="a qrcap" style="left:0; top:94pt; width:66pt">SCAN TO VERIFY</div>
    <div class="a sig" style="left:7pt; top:121pt; width:52pt">Authorised Signature</div>

    <div class="a name {{ $isHi($nm) ? 'hi' : '' }}" style="left:72pt; top:34pt; width:122pt; font-size:{{ $nmSize }}pt">{{ $nm }}</div>
    <div class="a tok" style="left:72pt; top:48.5pt; width:122pt">{{ $b->booking_token }}</div>
    <table class="a det" style="left:72pt; top:61pt; width:122pt">
        <tr><td class="k">MOBILE</td><td class="v">{{ $b->mobile_number }}</td></tr>
        <tr><td class="k">AGE / GENDER</td><td class="v">{{ $b->age }} yrs / {{ $b->gender_label }}</td></tr>
        <tr><td class="k">AADHAAR</td><td class="v">{{ $b->masked_aadhaar ?: '—' }}</td></tr>
    </table>
    <div class="a dep c" style="left:72pt; top:101pt; width:120pt; height:26pt">
        <div class="deplab" style="margin-top:3pt">DEPARTURE</div>
        <div class="depval" style="margin-top:1.5pt">{{ hdate($site['departure_date'], false) }}, {{ htime($site['departure_time'], false) }}</div>
    </div>

    <div class="a seatbox c" style="left:200pt; top:33.5pt; width:36pt; height:33pt">
        <div class="seatlab2">SEAT NO.</div>
        <div class="seatnum">{{ $b->seat_label ?? '—' }}</div>
    </div>

    <div class="a ftr hi">॥ जय माता दी ॥</div>
</div>
@else
<div class="card">
    <div class="a bhdr">YATRA SCHEDULE</div>
    <div class="a bstripe"></div>
    <table class="a sched" style="left:8pt; top:20pt; width:227pt">
        @foreach($schedule->take(5) as $e)
            <tr>
                <td class="n">{{ $loop->iteration }}</td>
                <td class="{{ $isHi($e->title_en ?: $e->title) ? 'hi' : '' }}"><b>{{ $e->title_en ?: $e->title }}</b></td>
                <td class="d">{{ hdate($e->event_date, false) }}, {{ htime($e->event_time, false) }}</td>
            </tr>
        @endforeach
    </table>
    <div class="a addr {{ $isHi($b->address) ? 'hi' : '' }}" style="left:8pt; top:80pt; width:227pt"><span class="lbl">ADDRESS &nbsp;</span>{{ \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', (string) $b->address), 56) }}</div>
    <div class="a ins" style="left:8pt; top:94pt; width:227pt">Wear this card during the Yatra &nbsp;·&nbsp; Carry a valid photo ID &nbsp;·&nbsp; Reach the boarding point on time &nbsp;·&nbsp; If found, please contact the organiser.</div>
    <div class="a org"></div>
    <div class="a orgtxt" style="left:8pt; top:114.5pt; width:227pt"><span class="lbl">ORGANISER &nbsp;</span><b class="hi">{{ $site['organizer_name'] }}</b> &nbsp; {{ $site['organizer_mobile'] }}<br><span style="color:#555; font-size:5.6pt">{{ $site['email'] }}</span></div>
    <div class="a ftr hi">॥ जय माता दी ॥</div>
</div>
@endif
