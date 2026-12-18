{{-- Shared styling for the Yatri ID card (PDF + browser preview). PVC / Aadhaar-card size CR80 = 85.6 x 54 mm (landscape). --}}
.card { position: relative; width: 243pt; height: 152pt; overflow: hidden; background: #fffaf0; color: #2b1d12; }
.card .a { position: absolute; }
.card .c { text-align: center; }
.hdr { left: 0; top: 0; width: 243pt; height: 27pt; background: #7f1d1d; }
.t1 { color: #fcd34d; font-size: 5.6pt; font-weight: bold; letter-spacing: .4pt; line-height: 1.2; }
.t2 { color: #fff; font-size: 8.4pt; font-weight: bold; letter-spacing: .6pt; line-height: 1.2; }
.jmd { color: #fcd34d; font-size: 7.6pt; font-weight: bold; text-align: right; }
.stripe { left: 0; top: 27pt; width: 243pt; height: 2.5pt; background: #d4a017; }
.qpanel { left: 0; top: 29.5pt; width: 66pt; height: 108.5pt; background: #fdecc8; }
.qrframe { padding: 3pt; background: #fff; border: 1.5pt solid #d4a017; }
.qrcap { font-size: 4.8pt; font-weight: bold; letter-spacing: .6pt; color: #7f1d1d; text-align: center; }
.sig { border-top: 0.6pt solid #444; font-size: 4.8pt; color: #555; padding-top: 1.5pt; text-align: center; }
.seatbox { background: #7f1d1d; border: 1pt solid #d4a017; border-radius: 4pt; }
.seatlab2 { font-size: 4.8pt; color: #fcd34d; font-weight: bold; letter-spacing: .5pt; line-height: 1; padding-top: 4.5pt; }
.seatnum { font-size: 17pt; color: #fff; font-weight: bold; line-height: 1; margin-top: 2pt; }
.seatlab { font-size: 5.4pt; color: #7f1d1d; font-weight: bold; letter-spacing: .8pt; text-align: center; }
.seatno { font-size: 19pt; font-weight: bold; color: #fff; background: #7f1d1d; text-align: center; border-radius: 4pt; border: 1pt solid #d4a017; line-height: 1.15; }
.chip { white-space: nowrap; font-size: 5pt; font-weight: bold; text-align: center; color: #fff; border-radius: 6pt; padding: 1.6pt 0; line-height: 1.1; }
.name { font-weight: bold; color: #7f1d1d; line-height: 1.1; white-space: nowrap; }
.tok { font-size: 8.4pt; font-weight: bold; letter-spacing: 1.1pt; color: #2b1d12; }
.det { border-collapse: collapse; }
.det td { padding: 0; border-bottom: 0.4pt solid #e7cf9b; height: 11.5pt; vertical-align: middle; }
.det td.k { width: 47pt; color: #7a6a58; font-size: 4.8pt; font-weight: bold; letter-spacing: .4pt; }
.det td.v { font-size: 6.6pt; font-weight: bold; }
.dep { border: 0.8pt solid #d4a017; background: #fff; border-radius: 3pt; }
.deplab { font-size: 4.6pt; color: #7a6a58; font-weight: bold; letter-spacing: .6pt; }
.depval { font-size: 7.2pt; font-weight: bold; color: #7f1d1d; }
.ftr { left: 0; top: 137pt; width: 243pt; height: 10pt; padding-top: 5pt; background: #7f1d1d; color: #fcd34d; text-align: center; font-size: 6.6pt; font-weight: bold; line-height: 1; letter-spacing: .4pt; }
/* back side */
.bhdr { left: 0; top: 0; width: 243pt; height: 10.5pt; padding-top: 5.5pt; background: #7f1d1d; color: #fcd34d; text-align: center; font-weight: bold; font-size: 7.6pt; letter-spacing: 1.2pt; line-height: 1; }
.bstripe { left: 0; top: 16pt; width: 243pt; height: 2pt; background: #d4a017; }
.sched { border-collapse: collapse; }
.sched td { border-bottom: 0.4pt solid #e7cf9b; height: 10.2pt; line-height: 1; vertical-align: middle; font-size: 6pt; }
.sched td.n { width: 10pt; font-weight: bold; color: #d4a017; font-size: 6.6pt; }
.sched td.d { text-align: right; color: #7a6a58; font-size: 5.4pt; white-space: nowrap; }
.lbl { font-size: 4.6pt; color: #7a6a58; font-weight: bold; letter-spacing: .6pt; }
.addr { font-size: 6pt; line-height: 1.25; white-space: nowrap; overflow: hidden; height: 8pt; }
.ins { font-size: 5pt; line-height: 1.3; color: #3b2a1c; }
.org { left: 0; top: 111pt; width: 243pt; height: 26pt; background: #fdecc8; border-top: 0.8pt solid #d4a017; }
.orgtxt { font-size: 6.2pt; line-height: 1.3; }
@if(empty($html))
@include('pdf.partials.fonts')
@else
body { font-family: 'Segoe UI', 'Nirmala UI', Arial, sans-serif; } .hi { font-family: 'Noto Sans Devanagari', 'Nirmala UI', sans-serif; }
@endif
