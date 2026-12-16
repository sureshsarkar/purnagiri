@extends('layouts.admin', ['title' => 'Manage Roles'])
@section('content')
<div class="mb-3 text-right">@can('roles.manage')<a class="btn btn-primary btn-sm" href="{{ route('admin.roles.create') }}">+ Create New Role</a>@endcan</div>
<div class="overflow-x-auto rounded-xl bg-white shadow-sm"><table class="w-full"><thead class="bg-stone-50"><tr><th class="th">Role</th><th class="th">Staff</th><th class="th">Permissions</th><th class="th">Actions</th></tr></thead><tbody>
@foreach($roles as $r)<tr class="border-t"><td class="td font-semibold">{{ $r->name }} @if($r->name === $super)🔒 <span class="text-xs text-stone-500">protected</span>@endif</td><td class="td">{{ $r->users_count }}</td><td class="td">{{ $r->name === $super ? 'All' : $r->permissions_count }}</td>
<td class="td whitespace-nowrap">@if($r->name !== $super)<a class="font-bold text-saffron-700" href="{{ route('admin.roles.edit', $r) }}">{{ auth()->user()->hasAccess('roles.manage') ? 'Edit permissions' : 'View' }}</a>
@can('roles.manage') · <form class="inline" method="POST" action="{{ route('admin.roles.destroy', $r) }}" onsubmit="return confirm('Delete this role?')">@csrf @method('DELETE')<button class="font-bold text-red-700">Delete</button></form>@endcan @endif</td></tr>@endforeach
</tbody></table></div>
@endsection
