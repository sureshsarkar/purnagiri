@extends('layouts.admin', ['title' => 'All Staff'])
@section('content')
<form method="GET" class="mb-4 flex flex-wrap items-end gap-2 rounded-xl bg-white p-3 shadow-sm">
    <input class="field max-w-xs" name="q" value="{{ request('q') }}" placeholder="Name, email, employee ID, mobile">
    <select class="field w-auto" name="role"><option value="">All roles</option>@foreach($roles as $r)<option @selected(request('role') === $r)>{{ $r }}</option>@endforeach</select>
    <select class="field w-auto" name="status"><option value="">All except archived</option>@foreach(\App\Models\User::STATUSES as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select>
    <button class="btn btn-primary btn-sm">Filter</button>
    @can('staff.create')<a href="{{ route('admin.staff.create') }}" class="btn btn-ghost btn-sm ml-auto">+ Add New Staff</a>@endcan
</form>
<div class="overflow-x-auto rounded-xl bg-white shadow-sm"><table class="w-full">
    <thead class="bg-stone-50"><tr><th class="th">Emp ID</th><th class="th">Name</th><th class="th">Role</th><th class="th">Scope</th><th class="th">Status</th><th class="th">Last login</th><th class="th">Actions</th></tr></thead><tbody>
    @foreach($users as $u)
        <tr class="border-t">
            <td class="td font-mono">{{ $u->employee_id ?? '—' }}</td>
            <td class="td"><div class="font-semibold">{{ $u->display_name }}</div><div class="text-xs text-stone-500">{{ $u->email }}</div></td>
            <td class="td">{{ $u->isSuperAdmin() ? 'Super Admin 🔒' : ($u->getRoleNames()->implode(', ') ?: '—') }}</td>
            <td class="td text-xs">{{ \App\Models\User::SCOPES[$u->data_access_scope] ?? $u->data_access_scope }}</td>
            <td class="td"><span class="rounded px-2 py-0.5 text-xs font-bold {{ $u->account_status === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">{{ ucfirst($u->account_status) }}</span></td>
            <td class="td text-xs">{{ $u->last_login_at?->format('d-m-Y H:i') ?? 'Never' }}</td>
            <td class="td whitespace-nowrap text-sm"><a class="font-bold text-saffron-700" href="{{ route('admin.staff.show', $u) }}">View</a>
                @if(! $u->isSuperAdmin() && ! $u->is(auth()->user()))
                    @can('staff.edit') · <a class="font-bold text-saffron-700" href="{{ route('admin.staff.edit', $u) }}">Edit</a>@endcan
                    @can('permissions.view') · <a class="font-bold text-saffron-700" href="{{ route('admin.staff.permissions', $u) }}">Permissions</a>@endcan
                    @if(auth()->user()->isSuperAdmin()) · <form method="POST" action="{{ route('admin.staff.destroy', $u) }}" class="inline" onsubmit="return confirm('यह staff account डिलीट करें? Trash से restore हो सकता है।')">@csrf @method('DELETE')<button class="font-bold text-red-700">Delete</button></form>@endif
                @endif</td>
        </tr>
    @endforeach
</tbody></table></div>
<div class="mt-4">{{ $users->links() }}</div>
@endsection
