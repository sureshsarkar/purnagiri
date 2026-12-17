{{--
  Permission matrix (modules = rows, actions = columns).
  mode "role"     : checkbox per permission  -> permissions[]
  mode "override" : tri-state per permission -> overrides[name] = allow | deny | '' (inherit from role)
  Vars: $matrix, $mode, $selected (names), $roleGrants (names), $overrides (name=>effect), $grantable (names), $roleMap (name=>names), $editable
--}}
@php
    $cols = collect(config('access.modules'))->flatMap(fn ($m) => $m['actions'])->unique()->sortBy(fn ($a) => array_search($a, array_keys(config('access.actions'))))->values()->all();
    $labels = config('access.actions');
    $state = [];
    foreach ($matrix as $m) { foreach ($m['cells'] as $name) { $state[$name] = $mode === 'role' ? (in_array($name, $selected ?? [], true) ? 'allow' : '') : ($overrides[$name] ?? ''); } }
    $payload = ['state' => $state, 'grantable' => array_values($grantable ?? []), 'roleGrants' => array_values($roleGrants ?? []), 'roleMap' => (object) ($roleMap ?? []), 'mode' => $mode, 'editable' => (bool) ($editable ?? true)];
@endphp
<div x-data="permMatrix(@js($payload))" class="rounded-xl bg-white p-3 shadow-sm">
    <div class="mb-3 flex flex-wrap items-center gap-2 no-print">
        <input type="search" x-model="q" placeholder="Search module or permission…" class="field w-full sm:max-w-xs" aria-label="Search permissions">
        <template x-if="editable">
            <div class="flex flex-wrap gap-2">
                <button type="button" class="btn btn-ghost btn-sm" @click="all(true)">Select all</button>
                <button type="button" class="btn btn-ghost btn-sm" @click="all(false)">Deselect all</button>
                <button type="button" class="btn btn-ghost btn-sm" @click="reset()">Reset</button>
            </div>
        </template>
        <button type="button" class="btn btn-ghost btn-sm" @click="expandAll(true)">Expand all</button>
        <button type="button" class="btn btn-ghost btn-sm" @click="expandAll(false)">Collapse all</button>
        @if($mode === 'role' && ! empty($roleMap))
            <template x-if="editable">
                <div class="flex w-full items-center gap-2 sm:ml-auto sm:w-auto">
                    <select x-model="copyFrom" class="field min-w-0 flex-1 sm:w-auto sm:flex-none" aria-label="Copy from role"><option value="">Copy from role…</option>@foreach($roleMap as $rn => $_)<option value="{{ $rn }}">{{ $rn }}</option>@endforeach</select>
                    <button type="button" class="btn btn-ghost btn-sm" @click="copy()">Apply</button>
                </div>
            </template>
        @endif
    </div>
    @if($mode === 'override')
        <p class="mb-2 text-xs text-stone-600">Click a cell to cycle: <b>inherit</b> (role decides) → <b class="text-green-700">allow</b> → <b class="text-red-700">deny</b>. An explicit deny always overrides the role.</p>
    @endif
    <div class="hidden overflow-x-auto md:block">
        <table class="w-full text-sm" data-no-cards>
            <thead class="bg-stone-50"><tr><th class="th min-w-[190px]">Module</th>@foreach($cols as $c)<th class="th text-center">{{ $labels[$c] ?? $c }}</th>@endforeach<th class="th text-center no-print">Row</th></tr></thead>
            <tbody>
            @foreach($matrix as $key => $m)
                <tr class="border-t" x-show="visible('{{ $key }}', @js($m['label']), @js(array_values($m['cells'])))">
                    <td class="td font-semibold">
                        <button type="button" class="mr-1 text-stone-500" @click="open['{{ $key }}'] = !open['{{ $key }}']" :aria-expanded="!!open['{{ $key }}']"><span x-text="open['{{ $key }}'] ? '▾' : '▸'"></span></button>{{ $m['label'] }}
                        <div x-show="open['{{ $key }}']" x-cloak class="mt-1 text-xs font-normal text-stone-500">@foreach($m['cells'] as $a => $name)<code class="mr-1">{{ $name }}</code>@endforeach</div>
                    </td>
                    @foreach($cols as $c)
                        <td class="td text-center">
                            @if(isset($m['cells'][$c]))
                                @php $n = $m['cells'][$c]; @endphp
                                @if($mode === 'role')
                                    <input type="checkbox" class="h-5 w-5 accent-saffron-600" :checked="state['{{ $n }}'] === 'allow'" :disabled="!can('{{ $n }}')" @change="state['{{ $n }}'] = $event.target.checked ? 'allow' : ''" aria-label="{{ $m['label'] }} {{ $labels[$c] ?? $c }}">
                                @else
                                    <button type="button" :disabled="!editable" @click="cycle('{{ $n }}')" class="h-7 w-9 rounded border text-sm font-bold" :class="cls('{{ $n }}')" x-text="sym('{{ $n }}')" title="{{ $n }}" aria-label="{{ $n }}"></button>
                                @endif
                            @else
                                <span class="text-stone-300">–</span>
                            @endif
                        </td>
                    @endforeach
                    <td class="td text-center no-print"><button type="button" x-show="editable" class="text-xs font-semibold text-saffron-700 underline" @click="row(@js(array_values($m['cells'])))">Select module</button></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    {{-- Phones: one card per module, tap targets instead of a wide table (same state as the table above) --}}
    <div class="space-y-2 md:hidden">
        @foreach($matrix as $key => $m)
            <div class="rounded-xl border border-stone-200 p-3" x-show="visible('{{ $key }}', @js($m['label']), @js(array_values($m['cells'])))">
                <div class="mb-2 flex items-center justify-between gap-2">
                    <div class="font-bold text-maroon-800">{{ $m['label'] }}</div>
                    <button type="button" x-show="editable" class="shrink-0 rounded-full border border-saffron-600 px-3 py-1 text-xs font-bold text-saffron-700" @click="row(@js(array_values($m['cells'])))">Select module</button>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    @foreach($m['cells'] as $a => $n)
                        @if($mode === 'role')
                            <label class="flex min-h-11 items-center gap-2 rounded-lg border border-stone-200 px-3 py-2 text-sm font-semibold" :class="state['{{ $n }}'] === 'allow' ? 'border-green-600 bg-green-50 text-green-800' : ''">
                                <input type="checkbox" class="h-5 w-5 shrink-0 accent-saffron-600" :checked="state['{{ $n }}'] === 'allow'" :disabled="!can('{{ $n }}')" @change="state['{{ $n }}'] = $event.target.checked ? 'allow' : ''">
                                <span class="min-w-0 break-words">{{ $labels[$a] ?? $a }}</span>
                            </label>
                        @else
                            <button type="button" :disabled="!editable" @click="cycle('{{ $n }}')" class="flex min-h-11 items-center justify-between gap-2 rounded-lg border px-3 py-2 text-left text-sm font-semibold" :class="cls('{{ $n }}')">
                                <span class="min-w-0 break-words">{{ $labels[$a] ?? $a }}</span><span class="shrink-0 font-bold" x-text="sym('{{ $n }}')"></span>
                            </button>
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
    {{-- Values submitted to the server. They are re-validated server-side; this UI is only a convenience. --}}
    <template x-if="mode === 'role'"><div><template x-for="(v, n) in state" :key="n"><input type="hidden" name="permissions[]" :value="n" :disabled="v !== 'allow'"></template></div></template>
    <template x-if="mode === 'override'"><div><template x-for="(v, n) in state" :key="n"><input type="hidden" :name="'overrides[' + n + ']'" :value="v"></template></div></template>
</div>
@once
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('permMatrix', (cfg) => ({
        state: cfg.state, initial: JSON.parse(JSON.stringify(cfg.state)), mode: cfg.mode, editable: cfg.editable,
        grantable: new Set(cfg.grantable), roleGrants: new Set(cfg.roleGrants), roleMap: cfg.roleMap,
        q: '', open: {}, copyFrom: '',
        can(n) { return this.editable && this.grantable.has(n); },
        visible(key, label, names) { const q = this.q.trim().toLowerCase(); return !q || label.toLowerCase().includes(q) || key.includes(q) || names.some(n => n.includes(q)); },
        all(on) { for (const n in this.state) { if (this.mode === 'role') { if (this.can(n)) this.state[n] = on ? 'allow' : ''; } else if (this.editable) { this.state[n] = on && this.grantable.has(n) ? 'allow' : ''; } } },
        row(names) { const on = names.some(n => this.state[n] !== 'allow'); names.forEach(n => { if (this.mode === 'role' ? this.can(n) : this.editable) this.state[n] = on && this.grantable.has(n) ? 'allow' : ''; }); },
        reset() { this.state = JSON.parse(JSON.stringify(this.initial)); },
        expandAll(on) { Object.keys(this.state).map(n => n.split('.')[0]).forEach(k => this.open[k] = on); },
        copy() { if (!this.copyFrom) return; const set = new Set(this.roleMap[this.copyFrom] || []); for (const n in this.state) { if (this.can(n)) this.state[n] = set.has(n) ? 'allow' : ''; } },
        cycle(n) { const cur = this.state[n]; this.state[n] = cur === '' ? (this.grantable.has(n) ? 'allow' : 'deny') : (cur === 'allow' ? 'deny' : ''); },
        sym(n) { const s = this.state[n]; return s === 'allow' ? '✓' : s === 'deny' ? '✗' : (this.roleGrants.has(n) ? '·✓' : '·'); },
        cls(n) { const s = this.state[n]; return s === 'allow' ? 'border-green-600 bg-green-100 text-green-800' : s === 'deny' ? 'border-red-600 bg-red-100 text-red-800' : (this.roleGrants.has(n) ? 'border-stone-300 bg-stone-50 text-stone-500' : 'border-stone-200 text-stone-300'); },
    }));
});
</script>
@endonce
