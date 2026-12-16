@extends('layouts.admin', ['title' => 'Permissions – '.$u->display_name])
@section('content')
<p class="mb-3 text-sm text-stone-600">Role: <b>{{ $u->isSuperAdmin() ? 'Super Admin' : ($u->getRoleNames()->implode(', ') ?: 'none') }}</b>. Individual allow / deny entries below are applied on top of the role; <b>deny always wins</b>.</p>
@if($u->isSuperAdmin())<div class="rounded-lg bg-amber-50 p-3 text-amber-900">Super Admin accounts are protected and always have full access.</div>
@else
<form method="POST" action="{{ route('admin.staff.permissions.update', $u) }}" class="space-y-4">
    @csrf @method('PUT')
    @include('admin.staff._matrix', ['mode' => 'override', 'overrides' => $overrides, 'roleGrants' => $roleGrants, 'grantable' => $grantable, 'editable' => $canEdit, 'selected' => [], 'roleMap' => []])
    @if($canEdit)<div class="flex gap-2"><button class="btn btn-primary">Save permissions</button><a class="btn btn-ghost" href="{{ route('admin.staff.show', $u) }}">Back</a></div>@endif
</form>
@endif
@endsection
