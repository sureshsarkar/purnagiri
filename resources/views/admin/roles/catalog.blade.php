@extends('layouts.admin', ['title' => 'Module Permissions'])
@section('content')
<div class="mb-3 flex items-center justify-between"><p class="text-sm text-stone-600">Every permission below lives in the database and is enforced on each request. Roles holding it are listed on the right.</p>
    @can('permissions.manage')<form method="POST" action="{{ route('admin.modules.sync') }}">@csrf<button class="btn btn-ghost btn-sm">Sync catalogue</button></form>@endcan</div>
<div class="space-y-3">@foreach($modules as $key => $m)
    <div class="rounded-xl bg-white p-4 shadow-sm"><h2 class="font-bold text-maroon-800">{{ $m['label'] }} <code class="text-xs text-stone-500">{{ $key }}</code></h2>
        <div class="overflow-x-auto"><table class="mt-2 w-full text-sm"><tbody>@foreach(($rows[$key] ?? collect()) as $p)
            <tr class="border-t"><td class="td font-mono">{{ $p->name }}</td><td class="td">{{ $actions[explode('.', $p->name)[1]] ?? '' }}</td><td class="td text-xs text-stone-600">{{ $roles->filter(fn ($r) => $r->permissions->contains('name', $p->name))->pluck('name')->implode(', ') ?: '—' }}</td></tr>@endforeach
        </tbody></table></div></div>@endforeach</div>
@endsection
