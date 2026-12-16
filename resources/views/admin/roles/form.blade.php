@extends('layouts.admin', ['title' => $role->exists ? 'Edit Role – '.$role->name : 'Create New Role'])
@section('content')
@php $editable = auth()->user()->hasAccess('roles.manage'); @endphp
<form method="POST" action="{{ $role->exists ? route('admin.roles.update', $role) : route('admin.roles.store') }}" class="space-y-4">
    @csrf @if($role->exists) @method('PUT') @endif
    <div class="rounded-xl bg-white p-4 shadow-sm"><label class="label" for="rn">Role name *</label><input class="field max-w-md" id="rn" name="name" value="{{ old('name', $role->name) }}" required @disabled(! $editable)>@error('name')<p class="err">{{ $message }}</p>@enderror</div>
    @include('admin.staff._matrix', ['mode' => 'role', 'selected' => old('permissions', $selected), 'grantable' => $grantable, 'roleMap' => $roleMap, 'editable' => $editable, 'overrides' => [], 'roleGrants' => []])
    <p class="text-xs text-stone-500">You can only grant permissions that you hold yourself. Changes apply on each staff member's next request.</p>
    @if($editable)<div class="flex gap-2"><button class="btn btn-primary">Save role</button><a class="btn btn-ghost" href="{{ route('admin.roles.index') }}">Cancel</a></div>@endif
</form>
@endsection
