@extends('layouts.admin', ['title' => $u->display_name])
@section('content')
@php $manage = ! $u->isSuperAdmin() && ! $u->is(auth()->user()); @endphp
<div class="grid gap-4 lg:grid-cols-3">
    <div class="rounded-xl bg-white p-5 shadow-sm lg:col-span-2">
        <div class="flex items-start gap-4">
            @if($u->photo_url)<img src="{{ $u->photo_url }}" alt="" class="h-20 w-20 rounded-full object-cover">@endif
            <div><h2 class="text-xl font-bold text-maroon-800">{{ $u->display_name }}</h2>
                <div class="text-sm text-stone-600">{{ $u->designation }} · <span class="font-mono">{{ $u->employee_id ?? '—' }}</span></div>
                <div class="mt-1 text-sm">{{ $u->email }} · {{ $u->mobile_number }}</div></div>
        </div>
        <dl class="mt-4 grid gap-2 text-sm sm:grid-cols-2">
            <div><dt class="font-bold">Role</dt><dd>{{ $u->isSuperAdmin() ? 'Super Admin (protected)' : ($u->getRoleNames()->implode(', ') ?: '—') }}</dd></div>
            <div><dt class="font-bold">Data scope</dt><dd>{{ \App\Models\User::SCOPES[$u->data_access_scope] ?? '' }}</dd></div>
            <div><dt class="font-bold">Status</dt><dd>{{ ucfirst($u->account_status) }}</dd></div>
            <div><dt class="font-bold">Last login</dt><dd>{{ $u->last_login_at?->format('d-m-Y H:i') ?? 'Never' }} {{ $u->last_login_ip ? '('.$u->last_login_ip.')' : '' }}</dd></div>
            <div><dt class="font-bold">Created by</dt><dd>{{ $u->creator?->display_name ?? '—' }}</dd></div>
            <div><dt class="font-bold">Must change password</dt><dd>{{ $u->must_change_password ? 'Yes' : 'No' }}</dd></div>
        </dl>
        @if($manage)
        <div class="mt-5 flex flex-wrap gap-2 border-t pt-4">
            @can('staff.edit')<a class="btn btn-ghost btn-sm" href="{{ route('admin.staff.edit', $u) }}">Edit</a>@endcan
            @can('permissions.view')<a class="btn btn-ghost btn-sm" href="{{ route('admin.staff.permissions', $u) }}">Individual permissions</a>@endcan
            @can('staff.deactivate')
                @foreach(['active' => 'Activate', 'inactive' => 'Deactivate', 'blocked' => 'Block login'] as $st => $lb)
                    @if($u->account_status !== $st)<form method="POST" action="{{ route('admin.staff.status', $u) }}">@csrf<input type="hidden" name="status" value="{{ $st }}"><button class="btn btn-ghost btn-sm">{{ $lb }}</button></form>@endif
                @endforeach
                <form method="POST" action="{{ route('admin.staff.revoke', $u) }}" onsubmit="return confirm('Sign this person out of all devices?')">@csrf<button class="btn btn-ghost btn-sm">Revoke sessions</button></form>
            @endcan
            @can('staff.reset_password')<form method="POST" action="{{ route('admin.staff.reset', $u) }}" onsubmit="return confirm('Generate a new temporary password?')">@csrf<button class="btn btn-ghost btn-sm">Reset password (auto)</button></form>@endcan
            @if(auth()->user()->isSuperAdmin() && ! $u->isSuperAdmin() && ! $u->is(auth()->user()))
            <details class="w-full rounded-lg border p-3"><summary class="cursor-pointer text-sm font-bold text-maroon-800">Set a new password</summary>
                <form method="POST" action="{{ route('admin.staff.reset', $u) }}" class="mt-2 grid gap-2 sm:grid-cols-2" autocomplete="off">@csrf
                    <input class="field" type="password" name="password" placeholder="New password (min 6)" required minlength="6" autocomplete="new-password">
                    <input class="field" type="password" name="password_confirmation" placeholder="Confirm password" required autocomplete="new-password">
                    <label class="flex items-center gap-2 text-sm sm:col-span-2"><input type="checkbox" name="must_change" value="1" class="h-4 w-4"> Ask the staff member to change it at next login</label>
                    @error('password')<p class="err sm:col-span-2">{{ $message }}</p>@enderror
                    <button class="btn btn-primary btn-sm sm:col-span-2">Save password</button>
                </form></details>
            @endif
            @if(auth()->user()->isSuperAdmin() && ! $u->isSuperAdmin())<form method="POST" action="{{ route('admin.staff.destroy', $u) }}" onsubmit="return confirm('यह staff account डिलीट करें? Login बंद हो जाएगा; Trash से restore कर सकते हैं।')">@csrf @method('DELETE')<button class="btn btn-sm" style="background:#b91c1c;color:#fff">Delete account</button></form>@endif
            @can('staff.archive')<form method="POST" action="{{ route('admin.staff.archive', $u) }}" onsubmit="return confirm('Archive this account? Login will be blocked.')">@csrf<button class="btn btn-ghost btn-sm text-red-700">Archive</button></form>@endcan
        </div>
        @endif
    </div>
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <h3 class="font-bold">Permission overrides</h3>
        <ul class="mt-2 space-y-1 text-sm">@forelse($overrides as $o)<li><code>{{ $o->permission->name }}</code> <b class="{{ $o->effect === 'deny' ? 'text-red-700' : 'text-green-700' }}">{{ $o->effect }}</b></li>@empty<li class="text-stone-500">None – role permissions only.</li>@endforelse</ul>
        <h3 class="mt-4 font-bold">Effective permissions</h3>
        <p class="text-sm text-stone-600">{{ $u->isSuperAdmin() ? 'Everything' : count($effective).' permission(s)' }}</p>
    </div>
</div>
<div class="mt-4 overflow-x-auto rounded-xl bg-white p-4 shadow-sm"><h3 class="mb-2 font-bold">Recent activity</h3>
    <table class="w-full"><thead><tr><th class="th">Time</th><th class="th">Action</th><th class="th">Record</th><th class="th">Status</th><th class="th">IP</th></tr></thead><tbody>
    @forelse($logs as $l)<tr class="border-t"><td class="td whitespace-nowrap">{{ $l->created_at->format('d-m-Y H:i') }}</td><td class="td font-semibold">{{ $l->action }}</td><td class="td">{{ $l->entity_type }} {{ $l->entity_id ? '#'.$l->entity_id : '' }}</td><td class="td">{{ $l->status }}</td><td class="td">{{ $l->ip_address }}</td></tr>@empty<tr><td class="td" colspan="5">No activity yet.</td></tr>@endforelse
    </tbody></table></div>
@endsection
