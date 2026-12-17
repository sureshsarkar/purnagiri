{{-- Shared styling for the Yatra ID card (PDF + browser print). Card size 92 x 130 mm = 261 x 368 pt. --}}
@php $acc = $site['ticket_accent'] ?? '#d9531e'; @endphp
.card { width: 261pt; height: 362pt; overflow: hidden; background: #fffaf0; color: #2b1d12; position: relative; }
.pgwrap { width: 261pt; height: 362pt; }
.card.cut { border: none; }
.card table { width: 100%; border-collapse: collapse; }
.card td { padding: 0; vertical-align: middle; }
.hdr { height: 68pt; background: #7f1d1d; text-align: center; }
.slot { width: 44pt; height: 9pt; margin: 7pt auto 0; background: #fffaf0; border-radius: 5pt; border: 0.75pt solid #d4a017; }
.hdr table { margin-top: 5pt; }
.hdr .t1 { color: #fcd34d; font-size: 7.4pt; font-weight: bold; letter-spacing: .4pt; text-align: left; line-height: 1.25; }
.hdr .t2 { color: #ffffff; font-size: 11.5pt; font-weight: bold; letter-spacing: 1.3pt; text-align: left; margin-top: 2pt; }
.hdr .jmd { color: #fcd34d; font-size: 9.5pt; font-weight: bold; text-align: left; }
.stripe { height: 4pt; background: #d4a017; }
.stripe2 { height: 1.5pt; background: #7f1d1d; }
.mid { height: 78pt; background: #fdecc8; }
.qrframe { width: 62pt; margin: 0 auto; padding: 4pt; background: #fff; border: 2.5pt solid #d4a017; }
.qrcap { font-size: 5.8pt; font-weight: bold; letter-spacing: .8pt; color: #7f1d1d; text-align: center; margin-top: 2pt; }
.seatlab { font-size: 7pt; color: #7f1d1d; font-weight: bold; letter-spacing: 1pt; text-align: center; }
.seatno { font-size: 26pt; font-weight: bold; color: #fff; background: #7f1d1d; text-align: center; border-radius: 6pt; padding: 3pt 0; line-height: 1.05; border: 1.5pt solid #d4a017; }
.chip { white-space: nowrap; font-size: 6.6pt; font-weight: bold; text-align: center; color: #fff; border-radius: 8pt; padding: 2pt 4pt; margin-top: 4pt; }
.namebox { height: 56pt; text-align: center; padding: 5pt 8pt 0; }
.lbl { font-size: 6.2pt; color: #7a6a58; font-weight: bold; letter-spacing: .8pt; }
.name { font-weight: bold; color: #7f1d1d; line-height: 1.15; margin-top: 1pt; }
.tok { font-size: 11pt; font-weight: bold; letter-spacing: 1.6pt; color: #2b1d12; margin-top: 3pt; }
.det { height: 64pt; padding: 0 12pt; }
.det td { border-bottom: 0.5pt solid #e7cf9b; font-size: 8pt; height: 15.5pt; }
.det td.k { width: 36%; color: #7a6a58; font-size: 6.6pt; font-weight: bold; letter-spacing: .5pt; }
.det td.v { font-weight: bold; }
.bot { height: 46pt; padding: 0 12pt; }
.sig { border-top: 0.75pt solid #444; font-size: 6.3pt; color: #555; padding-top: 2pt; text-align: center; margin-top: 0; }
.qrbox { text-align: center; font-size: 5.6pt; color: #555; line-height: 1.2; }
.ftr { height: 20pt; background: #7f1d1d; color: #fcd34d; text-align: center; font-size: 8.5pt; font-weight: bold; line-height: 1.1; padding-top: 4pt; letter-spacing: .5pt; }
/* back side */
.bhdr { height: 21pt; padding-top: 13pt; background: #7f1d1d; text-align: center; color: #fcd34d; font-weight: bold; font-size: 10pt; letter-spacing: 1.5pt; line-height: 1.1; }
.sched { padding: 4pt 10pt 0; height: 142pt; }
.sched td { font-size: 7pt; border-bottom: 0.5pt solid #e7cf9b; height: 21pt; vertical-align: middle; }
.sched td.n { width: 14pt; font-weight: bold; color: #d4a017; font-size: 8.5pt; }
.sched td.d { width: 60pt; text-align: right; color: #7a6a58; font-size: 6.4pt; }
.addr { padding: 4pt 12pt 0; height: 38pt; font-size: 7pt; line-height: 1.3; }
.ins { padding: 2pt 12pt 0; height: 58pt; font-size: 6.4pt; line-height: 1.32; color: #3b2a1c; }
.org { padding: 0 12pt; height: 44pt; font-size: 7pt; line-height: 1.3; background: #fdecc8; border-top: 1pt solid #d4a017; }
@if(empty($html))
@include('pdf.partials.fonts')
@else
body { font-family: 'Segoe UI', 'Nirmala UI', Arial, sans-serif; } .hi { font-family: 'Noto Sans Devanagari', 'Nirmala UI', sans-serif; }
@endif
