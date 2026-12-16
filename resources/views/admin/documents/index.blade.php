@extends('layouts.admin', ['title' => 'Passenger Documents'])
@section('content')
<p class="mb-3 rounded-lg bg-amber-50 p-3 text-sm font-semibold text-amber-900">Identity documents are stored privately and are never public. Every view, download and deletion is recorded in the Audit Log. Delete documents once they are no longer needed (see data retention in README).</p>
<form method="GET" class="mb-4 flex gap-2 rounded-xl bg-white p-3 shadow-sm"><input class="field max-w-xs" name="q" value="{{ request('q') }}" placeholder="Name / mobile / token"><button class="btn btn-primary btn-sm">Search</button></form>
<div class="overflow-x-auto rounded-xl bg-white shadow-sm"><table class="w-full"><thead class="bg-stone-50"><tr><th class="th">Token</th><th class="th">Passenger</th><th class="th">Type</th><th class="th">Size</th><th class="th">Uploaded</th><th class="th"></th></tr></thead><tbody>
    @forelse($documents as $d)
        <tr class="border-t"><td class="td font-mono font-bold">{{ $d->booking->booking_token }}</td><td class="td">{{ $d->booking->full_name }}</td><td class="td">{{ $d->type_label }}</td><td class="td">{{ round($d->file_size / 1024) }} KB</td><td class="td">{{ $d->created_at->format('d-m-Y') }}</td>
            <td class="td whitespace-nowrap">@can('view', $d)<a class="btn btn-ghost btn-sm" target="_blank" href="{{ route('admin.documents.show', $d) }}">View</a>@endcan @can('download', $d)<a class="btn btn-ghost btn-sm" href="{{ route('admin.documents.download', $d) }}">Download</a>@endcan
                @can('delete', $d)<form method="POST" action="{{ route('admin.documents.destroy', $d) }}" class="inline" onsubmit="return confirm('Permanently delete this document?')">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-red-700">Delete</button></form>@endcan</td></tr>
    @empty<tr><td class="td" colspan="6">No documents. (Identity collection is {{ \App\Models\Setting::flag('collect_identity') ? 'ON' : 'OFF' }}.)</td></tr>@endforelse
</tbody></table></div>
<div class="mt-4">{{ $documents->links() }}</div>
@endsection
