@extends($print ? 'layouts.bare' : 'layouts.admin', ['title' => $title])
@section('content')
<div class="mb-3 flex flex-wrap items-center justify-between gap-2 no-print">
    <a href="{{ route('admin.reports') }}" class="btn btn-ghost btn-sm">← Reports</a>
    <div class="flex gap-2">@if(! empty($canExport)) @foreach(['xlsx' => 'Excel', 'csv' => 'CSV', 'pdf' => 'PDF'] as $fmt => $l)<a class="btn btn-ghost btn-sm" href="{{ route('admin.reports.run', $type) }}?{{ http_build_query(array_merge($query, ['format' => $fmt])) }}">{{ $l }}</a>@endforeach @endif
        <button class="btn btn-primary btn-sm" onclick="window.print()">Print</button></div>
</div>
<h2 class="mb-2 text-xl font-bold text-maroon-800">{{ $site['site_name'] }} — {{ $title }}</h2>
<p class="mb-2 text-sm text-stone-500">Generated {{ now()->format('d-m-Y h:i A') }} · {{ count($rows) }} rows</p>
<div class="overflow-x-auto rounded-xl bg-white shadow-sm"><table class="w-full"><thead class="bg-stone-50"><tr>@foreach($headers as $h)<th class="th">{{ $h }}</th>@endforeach</tr></thead>
    <tbody>@forelse($rows as $r)<tr class="border-t">@foreach($r as $c)<td class="td">{{ $c }}</td>@endforeach</tr>@empty<tr><td class="td" colspan="{{ count($headers) }}">No data.</td></tr>@endforelse</tbody></table></div>
@if($print)<script>window.addEventListener('load', () => window.print());</script>@endif
@endsection
