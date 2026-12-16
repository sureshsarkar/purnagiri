@extends('layouts.admin', ['title' => 'Individual Permissions'])
@section('content')
<div class="overflow-x-auto rounded-xl bg-white shadow-sm"><table class="w-full"><thead class="bg-stone-50"><tr><th class="th">Staff</th><th class="th">Role</th><th class="th">Overrides</th><th class="th"></th></tr></thead><tbody>
@foreach($users as $u)<tr class="border-t"><td class="td font-semibold">{{ $u->display_name }}</td><td class="td">{{ $u->isSuperAdmin() ? 'Super Admin' : ($u->getRoleNames()->implode(', ') ?: '—') }}</td><td class="td">{{ $u->overrides_count }}</td>
<td class="td">@unless($u->isSuperAdmin())<a class="font-bold text-saffron-700" href="{{ route('admin.staff.permissions', $u) }}">Open matrix</a>@endunless</td></tr>@endforeach
</tbody></table></div><div class="mt-4">{{ $users->links() }}</div>
@endsection
