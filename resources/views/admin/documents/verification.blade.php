@extends('layouts.admin', ['title' => 'Document Verification'])
@section('content')
<form method="GET" class="mb-4 flex gap-2 rounded-xl bg-white p-3 shadow-sm"><select class="field w-auto" name="status"><option value="">All</option>@foreach(['pending','verified','approved','rejected'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select><button class="btn btn-primary btn-sm">Filter</button></form>
<div class="space-y-3">
@forelse($documents as $d)
    <div class="rounded-xl bg-white p-4 shadow-sm"><div class="flex flex-wrap items-center justify-between gap-2">
        <div><span class="font-mono font-bold">{{ $d->booking->booking_token }}</span> · {{ $d->booking->full_name }} · {{ $d->type_label }} · <b>{{ $d->verification_status }}</b>@if($d->verification_remarks) <span class="text-stone-500">— {{ $d->verification_remarks }}</span>@endif</div>
        @can('view', $d)<a class="btn btn-ghost btn-sm" target="_blank" href="{{ route('admin.documents.show', $d) }}">Open document</a>@endcan</div>
        <form method="POST" action="{{ route('admin.documents.decide', $d) }}" class="mt-2 flex flex-wrap items-center gap-2">@csrf
            <input class="field max-w-xs" name="remarks" placeholder="Verification remarks">
            @foreach(['verify' => 'Verify', 'approve' => 'Approve', 'reject' => 'Reject'] as $k => $l)@can('verify', [$d, $k])<button name="decision" value="{{ $k }}" class="btn btn-ghost btn-sm">{{ $l }}</button>@endcan @endforeach
            @can('delete', $d)<button form="del-doc-{{ $d->id }}" class="btn btn-ghost btn-sm text-red-700" onclick="return confirm('दस्तावेज़ डिलीट करें?')">Delete</button>@endcan
        </form>@can('delete', $d)<form id="del-doc-{{ $d->id }}" method="POST" action="{{ route('admin.documents.destroy', $d) }}">@csrf @method('DELETE')</form>@endcan</div>
@empty<p class="rounded-xl bg-white p-4">No documents to verify.</p>@endforelse
</div><div class="mt-4">{{ $documents->links() }}</div>
@endsection
