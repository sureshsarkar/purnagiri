<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @php
        $metaTitle = trim(($title ?? '') !== '' ? $title.' | '.$site['site_name'] : $site['site_name'].' — '.$site['org_name']);
        $metaDesc = $description ?? $site['hero_subtitle'].' — '.hdate($site['departure_date']).' से यात्रा। ऑनलाइन पंजीकरण करें, जय माता दी।';
    @endphp
    <title>{{ $metaTitle }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($metaDesc), 160) }}">
    @if(!empty($noindex))<meta name="robots" content="noindex, nofollow">@endif
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $metaTitle }}">
    <meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($metaDesc), 160) }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $site['banner'] ? media_url($site['banner']) : asset('images/emblem.png') }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @include('layouts.partials.pwa-head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ menu: false, more: false }" class="pb-[calc(6rem+env(safe-area-inset-bottom))] md:pb-0" @keydown.escape.window="more=false">
@php
    $nav = [
        ['route' => 'home', 'key' => 'home', 'label' => 'Home', 'match' => 'home'],
        ['route' => 'about', 'key' => 'about', 'label' => 'About Yatra', 'match' => 'about'],
        ['url' => 'dest0', 'key' => 'dest0', 'label' => 'Shri Mata Purnagiri Dhaam'],
        ['url' => 'dest1', 'key' => 'dest1', 'label' => 'Siddh Baba Mandir – Nepal'],
        ['url' => 'dest2', 'key' => 'dest2', 'label' => 'Gurudwara Nanak Matta Sahib'],
        ['route' => 'schedule', 'key' => 'schedule', 'label' => 'Yatra Schedule', 'match' => 'schedule'],
        ['route' => 'booking.create', 'key' => 'book', 'label' => 'Book Yatra Ticket', 'match' => 'booking.create', 'cta' => true],
        ['route' => 'booking.status', 'key' => 'status', 'label' => 'Check Booking Status', 'match' => 'booking.status*'],
        ['route' => 'gallery', 'key' => 'gallery', 'label' => 'Photo Gallery', 'match' => 'gallery'],
        ['route' => 'contact', 'key' => 'contact', 'label' => 'Contact Us', 'match' => 'contact'],
        ['route' => 'admin.login', 'key' => 'admin', 'label' => 'Admin Login', 'match' => 'admin.login'],
    ];
    $dest = \App\Models\Destination::active()->ordered()->get();
    $links = collect($nav)->map(function ($n) use ($dest) {
        $n['label'] = ct('nav.'.$n['key']);
        if (isset($n['url'])) {
            $d = $dest[(int) substr($n['url'], 4)] ?? null;
            $n['href'] = $d ? route('destination', $d) : '#';
            $n['active'] = $d && request()->is('destinations/'.$d->slug);
        } else {
            $n['href'] = route($n['route']);
            $n['active'] = request()->routeIs($n['match']);
        }
        return $n;
    });
@endphp

<div class="bg-maroon-900 text-gold-300 text-center text-sm py-1.5 font-bold tracking-wide">
    {{ ct('top.bar') }} &nbsp;|&nbsp; {{ $site['org_name'] }}
</div>

<header class="app-sticky sticky top-0 z-40 border-b-4 border-gold-400 bg-white/95 shadow backdrop-blur no-print">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-3 px-4 py-2">
        <a href="{{ route('home') }}" class="flex min-w-0 flex-1 items-center gap-2 sm:flex-none sm:gap-3">
            <img src="{{ $site['logo'] ? media_url($site['logo']) : asset('images/emblem.png') }}" alt="Logo" class="h-11 w-11 shrink-0 rounded-full sm:h-12 sm:w-12" width="48" height="48">
            <span class="font-display text-[15px] font-bold leading-tight text-maroon-800 sm:text-lg">{{ $site['site_name'] }}</span>
        </a>
        <nav class="order-last hidden w-full items-center justify-center gap-0.5 border-t border-stone-100 pt-1 xl:flex" aria-label="Main">
            @foreach($links as $l)
                @continue(($l['route'] ?? '') === 'about') {{-- About Yatra: hidden from the desktop menu, still in the phone menu --}}
                @if(!empty($l['cta']))
                    <a href="{{ $l['href'] }}" class="btn btn-primary btn-sm ml-1 whitespace-nowrap">{{ __($l['label']) }}</a>
                @else
                    <a href="{{ $l['href'] }}" class="rounded-lg px-2 py-1.5 text-[13px] font-semibold leading-tight whitespace-nowrap hover:bg-saffron-100 {{ $l['active'] ? 'bg-saffron-100 text-saffron-700' : 'text-stone-700' }}">{{ __($l['label']) }}</a>
                @endif
            @endforeach
        </nav>
        <div class="flex shrink-0 items-center gap-1 sm:gap-2">
            <button type="button" x-show="!$store.pwa.standalone" x-cloak @click="$store.pwa.install()" class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full border-2 border-saffron-600 bg-saffron-600 px-2.5 py-1 text-sm font-bold text-white shadow-sm hover:bg-saffron-700 sm:px-3" title="ऐप इंस्टॉल करें" aria-label="ऐप इंस्टॉल करें"><i data-lucide="download" class="h-4 w-4"></i><span class="hidden sm:inline">ऐप इंस्टॉल</span></button>
            <a href="{{ route('locale', app()->getLocale() === 'hi' ? 'en' : 'hi') }}" class="whitespace-nowrap rounded-full border border-stone-300 px-2.5 py-1 text-sm font-bold text-stone-700 hover:bg-stone-100" title="Language"><i data-lucide="languages" class="mr-1 inline h-4 w-4"></i>{{ app()->getLocale() === 'hi' ? 'English' : 'हिन्दी' }}</a>
            <button class="hidden rounded-lg p-2 md:block xl:hidden" @click="menu = !menu" aria-label="Menu" :aria-expanded="menu"><i data-lucide="menu" class="h-7 w-7"></i></button>
        </div>
    </div>
    <div x-show="menu" x-cloak x-transition class="border-t bg-white px-4 pb-4 xl:hidden">
        @foreach($links as $l)
            <a href="{{ $l['href'] }}" class="block border-b border-stone-100 py-3 text-lg font-semibold {{ !empty($l['cta']) ? 'text-saffron-700' : ($l['active'] ? 'text-saffron-700' : 'text-stone-800') }}">{{ __($l['label']) }}</a>
        @endforeach
    </div>
</header>

<main>
    @if(session('success'))<div class="mx-auto mt-4 max-w-4xl rounded-xl border border-green-300 bg-green-50 px-4 py-3 font-semibold text-green-800">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="mx-auto mt-4 max-w-4xl rounded-xl border border-red-300 bg-red-50 px-4 py-3 font-semibold text-red-800">{{ session('error') }}</div>@endif
    @yield('content')
</main>

<footer class="mt-16 bg-maroon-900 text-cream no-print">
    <div class="divider"></div>
    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 md:grid-cols-3">
        <div>
            <h3 class="font-display text-xl font-bold text-gold-300">{{ $site['site_name'] }}</h3>
            <p class="mt-2 text-sm text-cream/80">{{ $site['org_name'] }}</p>
            <p class="mt-3 font-display text-2xl text-gold-400">{{ ct('foot.jmd') }}</p>
        </div>
        <div>
            <h3 class="font-bold text-gold-300">{{ ct('foot.links') }}</h3>
            <ul class="mt-2 space-y-1 text-sm">
                <li><a class="hover:text-gold-300" href="{{ route('schedule') }}">{{ __('Yatra Schedule') }}</a></li>
                <li><a class="hover:text-gold-300" href="{{ route('booking.create') }}">{{ __('Book Yatra Ticket') }}</a></li>
                <li><a class="hover:text-gold-300" href="{{ route('booking.status') }}">{{ __('Check Booking Status') }}</a></li>
                <li><a class="hover:text-gold-300" href="{{ route('install') }}">{{ ct('foot.install') }}</a></li>
                <li><a class="hover:text-gold-300" href="{{ route('page', 'terms') }}">{{ ct('foot.terms') }}</a></li>
                <li><a class="hover:text-gold-300" href="{{ route('page', 'privacy') }}">{{ ct('foot.privacy') }}</a></li>
            </ul>
        </div>
        <div class="text-sm">
            <h3 class="font-bold text-gold-300">{{ ct('foot.contact') }}</h3>
            <p class="mt-2">{{ $site['organizer_name'] }}</p>
            <p><a class="hover:text-gold-300" href="tel:+91{{ $site['organizer_mobile'] }}">📞 {{ $site['organizer_mobile'] }}</a></p>
            @foreach(parse_contacts($site['extra_contacts'] ?? '') as $c)<p><a class="hover:text-gold-300" href="tel:+91{{ $c['number'] }}">📞 {{ $c['number'] }}@if($c['name'] !== '') <span class="text-cream/70">({{ $c['name'] }})</span>@endif</a></p>@endforeach
            <p><a class="hover:text-gold-300" href="mailto:{{ $site['email'] }}">✉ {{ $site['email'] }}</a></p>
            <p class="mt-1 text-cream/80">{{ $site['office_address'] }}</p>
        </div>
    </div>
    <div class="border-t border-white/10 py-3 text-center text-xs text-cream/70">{{ $site['footer_text'] }}</div>
    @include('public.partials.dev-credit')
</footer>

{{-- Floating buttons --}}
<div class="fixed bottom-[calc(7.25rem+env(safe-area-inset-bottom))] right-3 z-40 flex flex-col items-end gap-3 md:bottom-4 md:right-4 md:z-50 no-print">
    @if($site['whatsapp_number'])
        <a href="https://wa.me/{{ preg_replace('/\D/', '', $site['whatsapp_number']) }}?text={{ rawurlencode('जय माता दी! यात्रा के बारे में जानकारी चाहिए।') }}" target="_blank" rel="noopener" class="flex h-14 w-14 items-center justify-center rounded-full bg-green-600 text-white shadow-xl hover:bg-green-700" aria-label="WhatsApp"><i data-lucide="message-circle" class="h-7 w-7"></i></a>
    @endif
    <a href="{{ route('booking.create') }}" class="btn btn-gold floaty hidden !px-5 md:inline-flex">🎫 {{ __('Book Yatra Ticket') }}</a>
</div>

{{-- App-style bottom navigation (phones) --}}
@php
    $bn = [
        ['home', 'home', 'Home', 'home'],
        ['schedule', 'calendar', 'Yatra Schedule', 'schedule'],
        ['booking.create', 'ticket', 'Book Yatra Ticket', 'booking.create'],
        ['booking.status', 'search', 'Check Booking Status', 'booking.status*'],
    ];
    $bnShort = ['home' => ct('bn.home'), 'schedule' => ct('bn.schedule'), 'booking.create' => ct('bn.book'), 'booking.status' => ct('bn.status')];
@endphp
<nav class="app-bottom-nav md:hidden no-print" aria-label="App">
    @foreach($bn as [$rt, $ic, $lb, $mt])
        @if($rt === 'booking.create')
            <a href="{{ route($rt) }}" class="bn-item bn-fab {{ request()->routeIs($mt) ? 'is-active' : '' }}" aria-label="{{ __($lb) }}"><span class="bn-fab-icon"><i data-lucide="{{ $ic }}" class="h-6 w-6"></i></span><span class="bn-label">{{ app()->getLocale() === 'hi' ? $bnShort[$rt] : 'Book' }}</span></a>
        @else
            <a href="{{ route($rt) }}" class="bn-item {{ request()->routeIs($mt) ? 'is-active' : '' }}"><span class="bn-ico"><i data-lucide="{{ $ic }}" class="h-[22px] w-[22px]"></i></span><span class="bn-label">{{ app()->getLocale() === 'hi' ? $bnShort[$rt] : ['home' => 'Home', 'schedule' => 'Schedule', 'booking.status' => 'Status'][$rt] }}</span></a>
        @endif
    @endforeach
    <button type="button" class="bn-item" @click="more = true" aria-label="Menu" :aria-expanded="more"><span class="bn-ico"><i data-lucide="menu" class="h-[22px] w-[22px]"></i></span><span class="bn-label">{{ ct('bn.more') }}</span></button>
</nav>

{{-- "More" bottom sheet --}}
<div x-show="more" x-cloak class="fixed inset-0 z-[70] md:hidden no-print" role="dialog" aria-modal="true" aria-label="Menu">
    <div class="absolute inset-0 bg-black/50" x-show="more" x-transition.opacity @click="more=false"></div>
    <div class="sheet absolute inset-x-0 bottom-0 max-h-[85dvh] overflow-y-auto rounded-t-3xl bg-cream px-4 pb-[calc(1.25rem+env(safe-area-inset-bottom))] pt-2 shadow-2xl"
         x-show="more" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
         x-transition:leave="transition duration-200 ease-in" x-transition:leave-start="translate-y-0" x-transition:leave-end="translate-y-full">
        <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-stone-300"></div>
        <div class="mb-3 flex items-center justify-between">
            <div class="font-display text-lg font-bold text-maroon-800">🙏 जय माता दी</div>
            <button type="button" class="rounded-full p-2 hover:bg-stone-200" @click="more=false" aria-label="Close"><i data-lucide="x" class="h-6 w-6"></i></button>
        </div>
        <div class="grid grid-cols-2 gap-2">
            @foreach($links as $l)
                <a href="{{ $l['href'] }}" class="flex min-h-12 items-center rounded-xl border px-3 py-2 text-[15px] font-semibold leading-snug {{ !empty($l['cta']) ? 'border-saffron-600 bg-saffron-600 text-white' : ($l['active'] ? 'border-saffron-400 bg-saffron-100 text-saffron-700' : 'border-gold-300/60 bg-white text-stone-800') }}">{{ __($l['label']) }}</a>
            @endforeach
        </div>
        <div class="mt-3 grid grid-cols-2 gap-2">
            <a href="tel:+91{{ $site['organizer_mobile'] }}" class="btn btn-primary !py-3"><i data-lucide="phone" class="h-5 w-5"></i> कॉल करें</a>
            <a href="{{ route('locale', app()->getLocale() === 'hi' ? 'en' : 'hi') }}" class="btn btn-ghost !py-3"><i data-lucide="languages" class="h-5 w-5"></i> {{ app()->getLocale() === 'hi' ? 'English' : 'हिन्दी' }}</a>
        </div>
        <template x-if="!$store.pwa.standalone">
            <button type="button" class="btn btn-gold mt-3 w-full !py-3" @click="more=false; $store.pwa.install()"><i data-lucide="download" class="h-5 w-5"></i> ऐप इंस्टॉल करें</button>
        </template>
    </div>
</div>
{{-- "How to install the app" popup (opened by every Install button when the browser has no one-tap prompt) --}}
<div x-show="$store.pwa.guide" x-cloak x-transition.opacity class="fixed inset-0 z-[80] flex items-end justify-center bg-black/60 p-3 sm:items-center no-print" @keydown.escape.window="$store.pwa.guide=false" @click.self="$store.pwa.guide=false" role="dialog" aria-modal="true" aria-label="ऐप इंस्टॉल करें">
    <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-3xl border-4 border-gold-400 bg-white p-5 shadow-2xl">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3">
                <img src="{{ asset('pwa/icon-192.png') }}" alt="" width="56" height="56" class="h-14 w-14 rounded-2xl shadow">
                <div><h2 class="font-display text-xl font-bold text-maroon-800">ऐप इंस्टॉल करें</h2><p class="text-sm text-stone-600">जय माता दी 🙏 होम स्क्रीन पर पाएँ</p></div>
            </div>
            <button type="button" class="rounded-full p-2 text-stone-500 hover:bg-stone-100" @click="$store.pwa.guide=false" aria-label="बंद करें"><i data-lucide="x" class="h-6 w-6"></i></button>
        </div>
        <div class="mt-4">@include('public.partials.install-guide')</div>
        <button type="button" class="btn btn-primary mt-4 w-full" @click="$store.pwa.guide=false">ठीक है</button>
    </div>
</div>
@stack('scripts')
</body>
</html>
