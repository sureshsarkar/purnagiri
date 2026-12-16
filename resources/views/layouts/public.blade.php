<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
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
    <meta property="og:image" content="{{ asset($site['banner'] ? 'storage/'.$site['banner'] : 'images/emblem.png') }}">
    <meta name="theme-color" content="#8a1c1c">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="{ menu: false }">
@php
    $nav = [
        ['route' => 'home', 'label' => 'Home', 'match' => 'home'],
        ['route' => 'about', 'label' => 'About Yatra', 'match' => 'about'],
        ['url' => 'dest0', 'label' => 'Shri Mata Purnagiri Dhaam'],
        ['url' => 'dest1', 'label' => 'Siddh Baba Mandir – Nepal'],
        ['url' => 'dest2', 'label' => 'Gurudwara Nanak Matta Sahib'],
        ['route' => 'schedule', 'label' => 'Yatra Schedule', 'match' => 'schedule'],
        ['route' => 'booking.create', 'label' => 'Book Yatra Ticket', 'match' => 'booking.create', 'cta' => true],
        ['route' => 'booking.status', 'label' => 'Check Booking Status', 'match' => 'booking.status*'],
        ['route' => 'gallery', 'label' => 'Photo Gallery', 'match' => 'gallery'],
        ['route' => 'contact', 'label' => 'Contact Us', 'match' => 'contact'],
        ['route' => 'admin.login', 'label' => 'Admin Login', 'match' => 'admin.login'],
    ];
    $dest = \App\Models\Destination::active()->ordered()->get();
    $links = collect($nav)->map(function ($n) use ($dest) {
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
    🙏 जय माता दी 🙏 &nbsp;|&nbsp; {{ $site['org_name'] }}
</div>

<header class="sticky top-0 z-40 border-b-4 border-gold-400 bg-white/95 shadow backdrop-blur no-print">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-3 px-4 py-2">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <img src="{{ $site['logo'] ? asset('storage/'.$site['logo']) : asset('images/emblem.png') }}" alt="Logo" class="h-12 w-12 rounded-full" width="48" height="48">
            <span class="font-display text-base font-bold leading-tight text-maroon-800 sm:text-lg">{{ $site['site_name'] }}</span>
        </a>
        <nav class="order-last hidden w-full items-center justify-center gap-0.5 border-t border-stone-100 pt-1 xl:flex" aria-label="Main">
            @foreach($links as $l)
                @if(!empty($l['cta']))
                    <a href="{{ $l['href'] }}" class="btn btn-primary btn-sm ml-1 whitespace-nowrap">{{ __($l['label']) }}</a>
                @else
                    <a href="{{ $l['href'] }}" class="rounded-lg px-2 py-1.5 text-[13px] font-semibold leading-tight whitespace-nowrap hover:bg-saffron-100 {{ $l['active'] ? 'bg-saffron-100 text-saffron-700' : 'text-stone-700' }}">{{ __($l['label']) }}</a>
                @endif
            @endforeach
        </nav>
        <div class="flex items-center gap-2">
            <a href="{{ route('locale', app()->getLocale() === 'hi' ? 'en' : 'hi') }}" class="rounded-full border border-stone-300 px-3 py-1 text-sm font-bold text-stone-700 hover:bg-stone-100" title="Language"><i data-lucide="languages" class="mr-1 inline h-4 w-4"></i>{{ app()->getLocale() === 'hi' ? 'English' : 'हिन्दी' }}</a>
            <button class="rounded-lg p-2 xl:hidden" @click="menu = !menu" aria-label="Menu" :aria-expanded="menu"><i data-lucide="menu" class="h-7 w-7"></i></button>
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
            <p class="mt-3 font-display text-2xl text-gold-400">जय माता दी 🙏</p>
        </div>
        <div>
            <h3 class="font-bold text-gold-300">उपयोगी लिंक</h3>
            <ul class="mt-2 space-y-1 text-sm">
                <li><a class="hover:text-gold-300" href="{{ route('schedule') }}">{{ __('Yatra Schedule') }}</a></li>
                <li><a class="hover:text-gold-300" href="{{ route('booking.create') }}">{{ __('Book Yatra Ticket') }}</a></li>
                <li><a class="hover:text-gold-300" href="{{ route('booking.status') }}">{{ __('Check Booking Status') }}</a></li>
                <li><a class="hover:text-gold-300" href="{{ route('page', 'terms') }}">नियम एवं शर्तें</a></li>
                <li><a class="hover:text-gold-300" href="{{ route('page', 'privacy') }}">गोपनीयता नीति</a></li>
            </ul>
        </div>
        <div class="text-sm">
            <h3 class="font-bold text-gold-300">संपर्क करें</h3>
            <p class="mt-2">{{ $site['organizer_name'] }}</p>
            <p><a class="hover:text-gold-300" href="tel:+91{{ $site['organizer_mobile'] }}">📞 {{ $site['organizer_mobile'] }}</a></p>
            <p><a class="hover:text-gold-300" href="mailto:{{ $site['email'] }}">✉ {{ $site['email'] }}</a></p>
            <p class="mt-1 text-cream/80">{{ $site['office_address'] }}</p>
        </div>
    </div>
    <div class="border-t border-white/10 py-3 text-center text-xs text-cream/70">{{ $site['footer_text'] }}</div>
</footer>

{{-- Floating buttons --}}
<div class="fixed bottom-4 right-4 z-50 flex flex-col items-end gap-3 no-print">
    @if($site['whatsapp_number'])
        <a href="https://wa.me/{{ preg_replace('/\D/', '', $site['whatsapp_number']) }}?text={{ rawurlencode('जय माता दी! यात्रा के बारे में जानकारी चाहिए।') }}" target="_blank" rel="noopener" class="flex h-14 w-14 items-center justify-center rounded-full bg-green-600 text-white shadow-xl hover:bg-green-700" aria-label="WhatsApp"><i data-lucide="message-circle" class="h-7 w-7"></i></a>
    @endif
    <a href="{{ route('booking.create') }}" class="btn btn-gold floaty !px-5">🎫 {{ __('Book Yatra Ticket') }}</a>
</div>
@stack('scripts')
</body>
</html>
