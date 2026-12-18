@extends('layouts.public')
@section('content')
{{-- Hero --}}
<section class="relative isolate overflow-hidden text-white">
    @php $heroDesk = $site['hero_image'] ? media_url($site['hero_image']) : asset('images/hero-bg.svg'); $heroMob = $site['hero_image_mobile'] ? media_url($site['hero_image_mobile']) : null; $ov = max(0, min(80, (int) ($site['hero_overlay'] ?? 35))) / 100; @endphp
    <picture>
        @if($heroMob)<source media="(max-width: 639px)" srcset="{{ $heroMob }}">@endif
        <img src="{{ $heroDesk }}" alt="" class="absolute inset-0 -z-10 h-full w-full object-cover object-center" fetchpriority="high">
    </picture>
    <div class="absolute inset-0 -z-10" style="background: linear-gradient(to bottom, rgba(0,0,0,{{ $ov + .1 }}), rgba(0,0,0,{{ $ov }}) 45%, rgba(0,0,0,{{ min(.9, $ov + .25) }}))"></div>
    <div class="mx-auto max-w-5xl px-4 py-16 text-center sm:py-24">
        <img src="{{ asset('images/emblem.png') }}" alt="ॐ" class="mx-auto mb-4 h-24 w-24 floaty" width="96" height="96">
        <p class="font-display text-4xl font-bold text-gold-300 drop-shadow sm:text-6xl">{{ ct('home.jmd') }}</p>
        <h1 class="mt-4 text-3xl font-bold drop-shadow-lg sm:text-5xl">{{ $site['hero_title'] }}</h1>
        <p class="mt-3 text-lg sm:text-2xl">{{ $site['hero_subtitle'] }}</p>
        <p class="mx-auto mt-5 inline-block rounded-full bg-black/40 px-6 py-2 text-lg font-bold text-gold-300 sm:text-2xl">
            {{ hdate($site['departure_date']) }} | {{ htime($site['departure_time']) }}
        </p>
        <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
            <a href="{{ route('booking.create') }}" class="btn btn-gold !px-8 !py-4 text-lg">{{ ct('home.btn_book') }}</a>
            <a href="{{ route('schedule') }}" class="btn btn-outline !px-8 !py-4 text-lg">{{ ct('home.btn_details') }}</a>
        </div>
        <div class="mt-4" x-data x-show="!$store.pwa.standalone" x-cloak>
            <button type="button" @click="$store.pwa.install()" class="inline-flex items-center gap-2 rounded-full border border-white/70 bg-black/35 px-5 py-2 font-bold text-white backdrop-blur hover:bg-black/50"><i data-lucide="download" class="h-5 w-5"></i> {{ ct('home.btn_install') }}</button>
        </div>
        @unless($open)<p class="mt-4 rounded-lg bg-red-900/80 px-4 py-2 font-bold">{{ ct('home.closed') }}</p>@endunless
        @if($open && $seatsLeft !== null)<p class="mt-4 font-bold text-gold-300">{{ ct('home.seats_left') }} {{ $seatsLeft }}</p>@endif
    </div>
</section>

{{-- Countdown --}}
<section class="relative z-10 mx-auto -mt-8 max-w-3xl px-4" aria-label="Countdown">
    <div class="card border-deco p-5 text-center shadow-xl" x-data="countdown('{{ $departure->toIso8601String() }}')">
        <p class="font-bold text-maroon-800">{{ ct('home.countdown_title') }}</p>
        <template x-if="!over">
            <div class="mt-2 grid grid-cols-4 gap-2 sm:gap-4">
                @foreach(['d' => ct('home.cd_d'), 'h' => ct('home.cd_h'), 'm' => ct('home.cd_m'), 's' => ct('home.cd_s')] as $k => $lbl)
                    <div class="rounded-xl bg-gradient-to-b from-saffron-600 to-maroon-800 py-3 text-white"><div class="text-3xl font-bold sm:text-5xl" x-text="{{ $k }}">0</div><div class="text-xs sm:text-sm">{{ $lbl }}</div></div>
                @endforeach
            </div>
        </template>
        <p x-show="over" x-cloak class="mt-2 text-xl font-bold text-saffron-700">{{ ct('home.over') }}</p>
    </div>
</section>

{{-- Welcome --}}
<section class="mx-auto mt-16 max-w-4xl px-4 text-center reveal">
    <h2 class="section-title">{{ ct('home.welcome_title') }}</h2>
    <div class="divider my-4"></div>
    <div class="space-y-4 text-lg leading-loose">
        @foreach(preg_split('/\n\s*\n/', $site['welcome_text']) as $p)<p>{{ $p }}</p>@endforeach
    </div>
    <p class="mt-4 font-display text-3xl font-bold text-saffron-700">{{ ct('home.welcome_jmd') }}</p>
</section>

{{-- Destinations --}}
<section class="mx-auto mt-16 max-w-7xl px-4">
    <h2 class="section-title text-center reveal">{{ ct('home.dest_title') }}</h2>
    <div class="divider my-4"></div>
    <div class="grid gap-6 md:grid-cols-3">
        @foreach($destinations as $d)
            <a href="{{ route('destination', $d) }}" class="card reveal group overflow-hidden transition hover:-translate-y-1 hover:shadow-xl">
                <img src="{{ $d->banner_url }}" alt="{{ $d->title }}" loading="lazy" class="h-48 w-full object-cover transition group-hover:scale-105" width="800" height="300">
                <div class="p-5">
                    <h3 class="text-xl font-bold text-maroon-800">{{ $d->title }}</h3>
                    <p class="mt-1 text-sm text-stone-600">{{ \Illuminate\Support\Str::limit($d->tagline ?: $d->description, 110) }}</p>
                    <span class="mt-3 inline-flex items-center gap-1 font-bold text-saffron-700">{{ ct('home.dest_more') }} <i data-lucide="arrow-right" class="h-4 w-4"></i></span>
                </div>
            </a>
        @endforeach
    </div>
</section>

{{-- Schedule --}}
<section class="mx-auto mt-16 max-w-3xl px-4">
    <h2 class="section-title text-center reveal">{{ ct('home.sched_title') }}</h2>
    <div class="divider my-4"></div>
    @include('public.partials.timeline', ['schedule' => $schedule])
    <p class="mt-6 text-center"><a href="{{ route('schedule') }}" class="btn btn-ghost">{{ ct('home.sched_more') }}</a></p>
</section>

{{-- About + instructions --}}
<section class="mx-auto mt-16 grid max-w-7xl gap-8 px-4 lg:grid-cols-2">
    <div class="card reveal p-6">
        <h2 class="text-2xl font-bold text-maroon-800">{{ ct('home.about_title') }}</h2>
        <div class="mt-3 space-y-3">@foreach(preg_split('/\n\s*\n/', $site['about_text']) as $p)<p>{{ $p }}</p>@endforeach</div>
        <a href="{{ route('about') }}" class="mt-3 inline-block font-bold text-saffron-700">{{ ct('home.about_more') }}</a>
    </div>
    <div class="card reveal border-saffron-400 bg-saffron-50 p-6">
        <h2 class="text-2xl font-bold text-maroon-800">{{ ct('home.instr_title') }}</h2>
        <ul class="mt-3 space-y-2">
            @foreach(array_filter(array_map('trim', explode("\n", $site['instructions']))) as $i)
                <li class="flex gap-2"><span class="text-saffron-600">✦</span><span>{{ $i }}</span></li>
            @endforeach
        </ul>
    </div>
</section>

{{-- Booking CTA --}}
<section class="mx-auto mt-16 max-w-5xl px-4">
    <div class="rounded-3xl bg-gradient-to-r from-maroon-800 via-saffron-700 to-maroon-800 p-8 text-center text-white shadow-xl reveal">
        <h2 class="font-display text-3xl font-bold text-gold-300">{{ ct('home.cta_title') }}</h2>
        <p class="mt-2 text-lg">{{ ct('home.cta_text') }}</p>
        @if((float) $site['ticket_price'] > 0)<p class="mt-2 text-xl font-bold">{{ ct('home.fee_label') }} {{ money($site['ticket_price']) }} {{ ct('home.fee_suffix') }}</p>@endif
        <div class="mt-5 flex flex-col justify-center gap-3 sm:flex-row">
            <a href="{{ route('booking.create') }}" class="btn btn-gold !px-8 !py-4 text-lg">{{ ct('home.cta_book') }}</a>
            <a href="{{ route('booking.status') }}" class="btn btn-outline !px-8 !py-4 text-lg">{{ ct('home.cta_status') }}</a>
        </div>
    </div>
</section>

{{-- Gallery --}}
@if($gallery->count())
<section class="mx-auto mt-16 max-w-7xl px-4">
    <h2 class="section-title text-center reveal">{{ ct('home.gallery_title') }}</h2>
    <div class="divider my-4"></div>
    <div class="grid grid-cols-2 gap-3 md:grid-cols-3">
        @foreach($gallery as $g)
            <figure class="reveal overflow-hidden rounded-xl"><img src="{{ $g->url }}" alt="{{ $g->title }}" loading="lazy" class="h-44 w-full object-cover transition hover:scale-105 sm:h-56" width="600" height="400"></figure>
        @endforeach
    </div>
    <p class="mt-5 text-center"><a href="{{ route('gallery') }}" class="btn btn-ghost">{{ ct('home.gallery_more') }}</a></p>
</section>
@endif

{{-- FAQ --}}
@if($faqs)
<section class="mx-auto mt-16 max-w-3xl px-4" x-data="{ open: 0 }">
    <h2 class="section-title text-center reveal">{{ ct('home.faq_title') }}</h2>
    <div class="divider my-4"></div>
    <div class="space-y-3">
        @foreach($faqs as $i => $f)
            <div class="card overflow-hidden">
                <button class="flex w-full items-center justify-between gap-3 px-5 py-4 text-left font-bold text-maroon-800" @click="open = open === {{ $i + 1 }} ? 0 : {{ $i + 1 }}" :aria-expanded="open === {{ $i + 1 }}">
                    <span>{{ $f['q'] }}</span><i data-lucide="chevron-down" class="h-5 w-5 shrink-0"></i>
                </button>
                <div x-show="open === {{ $i + 1 }}" x-cloak x-transition class="border-t border-gold-300/50 px-5 py-4">{{ $f['a'] }}</div>
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- Organizer --}}
<section class="mx-auto mt-16 max-w-5xl px-4">
    <div class="card border-deco p-4 sm:p-6">
        <div class="text-center">
            <h2 class="text-2xl font-bold text-maroon-800">{{ ct('home.contact_title') }}</h2>
            <p class="mt-1 text-lg font-bold">{{ $site['organizer_name'] }}</p>
        </div>
        <div class="mt-4">@include('public.partials.contact-cards')</div>
    </div>
</section>
@endsection
