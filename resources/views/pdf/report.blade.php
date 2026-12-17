<!DOCTYPE html>
<html><head><meta charset="utf-8"><title>Report</title>
<style>
@include('pdf.partials.fonts')
@page { margin: 20px; }
body { font-size: 8.5px; }
h2 { font-size: 14px; margin: 0 0 4px; color: #7f1d1d; }
table { width: 100%; border-collapse: collapse; }
th { background: #c2410c; color: #fff; padding: 4px; text-align: left; }
td { padding: 3px 4px; border-bottom: 1px solid #ddd; }
</style></head><body>
<table style="width:100%; margin-bottom:6px"><tr>
<td style="width:60px">@isset($logo)<img src="{{ $logo }}" width="52" height="52">@endisset</td>
<td style="vertical-align:middle"><h2>{{ $site['site_name_en'] }} — {{ $title ?? 'Report' }}</h2><div class="hi" style="color:#c2410c; font-weight:bold; font-size:11px">जय माता दी</div></td>
<td style="width:70px; text-align:right">@isset($banner)<img src="{{ $banner }}" width="62" height="62">@endisset</td>
</tr></table>
<p>Generated {{ now()->format('d M Y, h:i A') }} &nbsp;|&nbsp; Rows: {{ count($rows) }} &nbsp;|&nbsp; Complete Aadhaar numbers and ID documents are never included in reports.</p>
<table><thead><tr>@foreach($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
<tbody>@foreach($rows as $r)<tr>@foreach($r as $c)<td class="hi">{{ $c }}</td>@endforeach</tr>@endforeach</tbody></table>
</body></html>
