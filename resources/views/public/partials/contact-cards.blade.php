{{-- Organiser contact cards: 1 column on phones, 2 on tablets, 3 on desktop. Used on the home page and the contact page. --}}
@php
    $people = collect([['name' => $site['organizer_name'], 'number' => $site['organizer_mobile'], 'main' => true]])
        ->merge(collect(parse_contacts($site['extra_contacts'] ?? ''))->map(fn ($c) => ['name' => $c['name'], 'number' => $c['number'], 'main' => false]))
        ->filter(fn ($p) => preg_match('/^\d{10}$/', (string) $p['number']));
@endphp
<div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
    @foreach($people as $p)
        <div class="flex items-center gap-2.5 rounded-xl border px-3 py-2 text-left shadow-sm {{ $p['main'] ? 'border-maroon-800 bg-gradient-to-br from-saffron-600 to-maroon-800 text-white sm:col-span-2 lg:col-span-1' : 'border-gold-300 bg-white' }}">
            <div class="min-w-0 flex-1">
                <span class="block break-words text-xs font-semibold leading-tight {{ $p['main'] ? 'text-gold-200' : 'text-stone-600' }}">{{ $p['name'] !== '' ? $p['name'] : ($p['main'] ? ct('contact.main') : ct('contact.other')) }}</span>
                <span class="block text-lg font-extrabold leading-tight tracking-wide {{ $p['main'] ? '' : 'text-maroon-800' }}">{{ $p['number'] }}</span>
            </div>
            <a href="tel:+91{{ $p['number'] }}" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full shadow {{ $p['main'] ? 'bg-white text-maroon-800' : 'bg-saffron-600 text-white hover:bg-saffron-700' }}" aria-label="Call {{ $p['number'] }}" title="Call"><i data-lucide="phone-call" class="h-5 w-5"></i></a>
        </div>
    @endforeach
</div>
<div class="mt-4 grid gap-3 text-left sm:grid-cols-2">
    <a href="mailto:{{ $site['email'] }}" class="flex items-center gap-3 rounded-2xl border border-gold-300 bg-cream-2 p-3 hover:bg-white">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-saffron-100 text-saffron-700"><i data-lucide="mail" class="h-5 w-5"></i></span>
        <span class="min-w-0"><span class="block text-xs font-semibold text-stone-500">{{ ct('contact.email') }}</span><span class="block break-all font-bold text-stone-800">{{ $site['email'] }}</span></span>
    </a>
    <div class="flex items-center gap-3 rounded-2xl border border-gold-300 bg-cream-2 p-3">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-saffron-100 text-saffron-700"><i data-lucide="map-pin" class="h-5 w-5"></i></span>
        <span class="min-w-0"><span class="block text-xs font-semibold text-stone-500">{{ ct('contact.office') }}</span><span class="block font-bold leading-snug text-stone-800">{{ $site['office_address'] }}</span></span>
    </div>
</div>
