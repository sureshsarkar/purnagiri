<section class="relative isolate overflow-hidden bg-gradient-to-r from-maroon-900 via-maroon-800 to-saffron-700 {{ ($compact ?? false) ? 'py-3' : 'py-12' }} text-center text-white">
    @isset($img)<img src="{{ $img }}" alt="" class="absolute inset-0 -z-10 h-full w-full object-cover opacity-60"><div class="absolute inset-0 -z-10 bg-black/40"></div>@endisset
    <p class="font-display text-xl text-gold-300">{{ ct('ph.jmd') }}</p>
    <h1 class="mx-auto {{ ($compact ?? false) ? '' : 'mt-2' }} max-w-4xl px-4 {{ ($compact ?? false) ? 'text-2xl sm:text-3xl' : 'text-3xl sm:text-5xl' }} font-bold">{{ $h }}</h1>
    @isset($sub)<p class="{{ ($compact ?? false) ? 'text-sm' : 'mt-2 text-lg' }} px-4 text-cream/90">{{ $sub }}</p>@endisset
</section>
