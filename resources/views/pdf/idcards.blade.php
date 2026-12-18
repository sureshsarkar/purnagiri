<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Yatra ID Cards</title>
<style>
@include('pdf.partials.idcard-css')
@if($layout === 'sheet')
@page { margin: 18pt 27.5pt; }
body { margin: 0; }
.sheet { position: relative; width: 540pt; height: 790pt; page-break-after: always; }
.sheet.last { page-break-after: auto; }
.cell { position: absolute; width: 243pt; height: 152pt; }
.sh-top { position: absolute; left: 0; top: 0; width: 540pt; height: 16pt; border-bottom: 1pt solid #d4a017; }
.sh-top td { font-size: 7.2pt; color: #7f1d1d; font-weight: bold; letter-spacing: .4pt; padding-bottom: 2pt; vertical-align: bottom; }
.sh-bot { position: absolute; left: 0; top: 778pt; width: 540pt; text-align: center; font-size: 6.6pt; color: #777; }
.mk { position: absolute; background: #6b7280; }
@else
@page { margin: 0; }
body { margin: 0; }
.pg { page-break-after: always; width: 243pt; height: 152pt; }
.pg.last { page-break-after: auto; }
.pg .card { height: 154pt; }      /* page = card: no white strip at the bottom edge */
.pg .ftr { height: 12pt; }
@endif
@if(! empty($html))
@media screen { body { background: #e5e7eb; } .sheet, .pg { margin: 10px auto; width: max-content; background: #e5e7eb; } }
@endif
</style></head><body>
@if($layout === 'sheet')
    {{-- A4: four passengers per page, each as a row: FRONT on the left, BACK right beside it (PVC/CR80 size cards) --}}
    @php $pages = $items->chunk(4)->map(fn ($c) => $c->values())->values(); $np = $pages->count(); @endphp
    @foreach($pages as $pi => $chunk)
        @php
            $seats = $chunk->map(fn ($i) => $i['b']->seat_label)->filter()->values();
            $range = $seats->count() ? ($seats->first() === $seats->last() ? 'Seat '.$seats->first() : 'Seats '.$seats->first().' – '.$seats->last()) : '';
        @endphp
        <div class="sheet {{ $pi === $np - 1 ? 'last' : '' }}">
            <table class="sh-top"><tr>
                <td style="text-align:left">SHRI MATA PURNAGIRI DHAAM YATRA 2027 &nbsp;·&nbsp; YATRI ID CARDS</td>
                <td style="text-align:right">SHEET {{ $pi + 1 }} OF {{ $np }}@if($range) &nbsp;·&nbsp; {{ $range }}@endif</td>
            </tr></table>
            @foreach($chunk as $k => $it)
                @foreach(['front' => 17, 'back' => 280] as $side => $x)
                    <div class="cell" style="left:{{ $x }}pt; top:{{ 30 + $k * 168 }}pt">
                        @include('pdf.partials.idcard', ['b' => $it['b'], 'qr' => $it['qr'], 'side' => $side, 'cut' => true])
                        {{-- crop marks --}}
                        @foreach([[-9, 0, 6, 0.6], [246, 0, 6, 0.6], [-9, 151.4, 6, 0.6], [246, 151.4, 6, 0.6], [0, -9, 0.6, 6], [242.4, -9, 0.6, 6], [0, 155, 0.6, 6], [242.4, 155, 0.6, 6]] as [$mx, $my, $mw, $mh])
                            <div class="mk" style="left:{{ $mx }}pt; top:{{ $my }}pt; width:{{ $mw }}pt; height:{{ $mh }}pt"></div>
                        @endforeach
                    </div>
                @endforeach
            @endforeach
            <div class="sh-bot">FRONT (left) &nbsp;·&nbsp; BACK (right) &nbsp;·&nbsp; Card size 85.6 × 54 mm (PVC / Aadhaar size) &nbsp;·&nbsp; Cut along the corner marks, paste back to back &nbsp;·&nbsp; <span class="hi">जय माता दी</span></div>
        </div>
    @endforeach
@else
    @foreach($items as $i => $it)
        <div class="pg">@include('pdf.partials.idcard', ['b' => $it['b'], 'qr' => $it['qr'], 'side' => 'front', 'cut' => false])</div>
        <div class="pg {{ $loop->last ? 'last' : '' }}">@include('pdf.partials.idcard', ['b' => $it['b'], 'qr' => $it['qr'], 'side' => 'back', 'cut' => false])</div>
    @endforeach
@endif
</body></html>
