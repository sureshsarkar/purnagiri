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
<h2>{{ $site['site_name_en'] }} — Report</h2>
<p>Generated {{ now()->format('d M Y, h:i A') }} &nbsp;|&nbsp; Rows: {{ count($rows) }} &nbsp;|&nbsp; Complete Aadhaar numbers and ID documents are never included in reports.</p>
<table><thead><tr>@foreach($headers as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
<tbody>@foreach($rows as $r)<tr>@foreach($r as $c)<td class="hi">{{ $c }}</td>@endforeach</tr>@endforeach</tbody></table>
</body></html>
