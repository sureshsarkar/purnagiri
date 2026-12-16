@extends('layouts.admin')
@section('title', 'Trash')
@section('content')
<h1 class="mb-1 text-2xl font-bold text-maroon-800">Trash</h1>
<p class="mb-4 text-sm text-stone-600">Deleted bookings and staff accounts. Only the Super Admin can see this page. "Delete forever" cannot be undone.</p>

<div class="mb-6 overflow-x-auto rounded-xl bg-white p-4 shadow-sm">
    <h2 class="mb-2 font-bold">Deleted bookings ({{ $bookings->total() }})</h2>
    <table class="w-full"><thead><tr><th class="th">Token</th><th class="th">Passenger</th><th class="th">Mobile</th><th class="th">Deleted at</th><th class="th"></th></tr></thead><tbody>
    @forelse($bookings as $b)
        <tr class="border-t">
            <td class="td font-mono font-bold">{{ $b->booking_token }}</td><td class="td">{{ $b->full_name }}</td><td class="td">{{ $b->mobile_number }}</td>
            <td class="td whitespace-nowrap">{{ $b->deleted_at->format('d-m-Y H:i') }}</td>
            <td class="td whitespace-nowrap">
                <form method="POST" action="{{ route('admin.trash.bookings.restore', $b->id) }}" class="inline">@csrf<button class="btn btn-ghost btn-sm">Restore</button></form>
                <form method="POST" action="{{ route('admin.trash.bookings.purge', $b->id) }}" class="inline" onsubmit="return confirm('{{ $b->booking_token }} हमेशा के लिए डिलीट करें? भुगतान, रिफंड और दस्तावेज़ भी हट जाएँगे। यह पूर्ववत नहीं होगा।')">@csrf @method('DELETE')<button class="btn btn-ghost btn-sm text-red-700">Delete forever</button></form>
            </td>
        </tr>
    @empty<tr><td class="td text-stone-500" colspan="5">No deleted bookings.</td></tr>@endforelse
    </tbody></table>
    <div class="mt-3">{{ $bookings->links() }}</div>
</div>

<div class="overflow-x-auto rounded-xl bg-white p-4 shadow-sm">
    <h2 class="mb-2 font-bold">Deleted staff ({{ $staff->count() }})</h2>
    <table class="w-full"><thead><tr><th class="th">Employee ID</th><th class="th">Name</th><th class="th">Email</th><th class="th">Deleted at</th><th class="th"></th></tr></thead><tbody>
    @forelse($staff as $u)
        <tr class="border-t"><td class="td font-mono">{{ $u->employee_id }}</td><td class="td">{{ $u->display_name }}</td><td class="td">{{ $u->email }}</td><td class="td whitespace-nowrap">{{ $u->deleted_at->format('d-m-Y H:i') }}</td>
            <td class="td"><form method="POST" action="{{ route('admin.trash.staff.restore', $u->id) }}">@csrf<button class="btn btn-ghost btn-sm">Restore</button></form></td></tr>
    @empty<tr><td class="td text-stone-500" colspan="5">No deleted staff.</td></tr>@endforelse
    </tbody></table>
</div>
@endsection
