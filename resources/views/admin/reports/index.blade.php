@extends('layouts.admin', ['title' => 'Reports'])
@section('content')
<p class="mb-3 rounded-lg bg-amber-50 p-3 text-sm font-semibold text-amber-900">Reports never contain complete Aadhaar numbers or identity documents. Each report generation is logged.</p>
<div class="grid gap-4 md:grid-cols-2">
    @foreach($types as $key => $label)
        <form method="GET" action="{{ route('admin.reports.run', $key) }}" class="rounded-xl bg-white p-4 shadow-sm">
            <h2 class="font-bold text-maroon-800">{{ $label }}</h2>
            <div class="mt-2 flex flex-wrap items-end gap-2">
                @if($key === 'gender')<select class="field w-auto" name="gender"><option value="">All genders</option><option value="male">Male</option><option value="female">Female</option><option value="other">Other</option></select>@endif
                @unless(in_array($key, ['passenger_list']))
                    <div><label class="label text-xs">From</label><input class="field" type="date" name="from"></div><div><label class="label text-xs">To</label><input class="field" type="date" name="to"></div>
                @endunless
            </div>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach(['html' => 'View', 'print' => 'Print', 'xlsx' => 'Excel', 'csv' => 'CSV', 'pdf' => 'PDF'] as $fmt => $fl)
                    @continue(in_array($fmt, ['xlsx','csv','pdf']) && ! $canExport)
                    @continue($fmt === 'print' && ! $canExport && ! auth()->user()->hasAccess('reports.print'))
                    <button name="format" value="{{ $fmt }}" class="btn btn-ghost btn-sm" @if($fmt === 'print') formtarget="_blank" @endif>{{ $fl }}</button>
                @endforeach
            </div>
        </form>
    @endforeach
</div>
@endsection
