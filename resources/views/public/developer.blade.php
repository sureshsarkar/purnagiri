@extends('layouts.public', ['title' => 'वेबसाइट / ऐप डेवलपर'])
@section('content')
@include('public.partials.pagehead', ['h' => 'वेबसाइट / ऐप डेवलपर', 'sub' => 'इस ऐप को बनाने वाले'])
@php
    $wa = preg_match('/^\d{10,15}$/', (string) ($site['dev_whatsapp'] ?? '')) ? $site['dev_whatsapp'] : null;
    $services = array_values(array_filter(array_map('trim', preg_split('/\R/', (string) ($site['dev_services'] ?? '')))));
    $msg = rawurlencode('नमस्ते '.$site['dev_name'].' जी, मैंने श्री माता पूर्णागिरि यात्रा की वेबसाइट देखी। मुझे अपने लिए वेबसाइट/ऐप बनवानी है।');
@endphp
<section class="mx-auto max-w-2xl px-4 py-10">
    <div class="card border-deco p-6 text-center">
        <span class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-saffron-100 text-saffron-700"><i data-lucide="code" class="h-8 w-8"></i></span>
        <h2 class="mt-3 font-display text-2xl font-bold text-maroon-800">{{ $site['dev_name'] }}</h2>
        @if(!empty($site['dev_title']))<p class="font-semibold text-stone-600">{{ $site['dev_title'] }}</p>@endif
        @if(!empty($site['dev_tagline']))<p class="mt-3 text-lg">{{ $site['dev_tagline'] }}</p>@endif
        @if($wa)
            <div class="mt-5 flex flex-col items-center justify-center gap-3 sm:flex-row">
                <a href="https://wa.me/{{ $wa }}?text={{ $msg }}" target="_blank" rel="noopener" class="btn btn-gold !px-8 !py-4 text-lg"><i data-lucide="message-circle" class="h-5 w-5"></i> WhatsApp पर बात करें</a>
                <a href="tel:+{{ $wa }}" class="btn btn-primary !px-8 !py-4 text-lg"><i data-lucide="phone-call" class="h-5 w-5"></i> कॉल करें</a>
            </div>
        @endif
    </div>
    @if($services)
    <div class="card mt-6 p-6">
        <h3 class="mb-3 font-display text-lg font-bold text-maroon-800">मैं क्या बनाता हूँ</h3>
        <ul class="space-y-2">@foreach($services as $s)<li class="flex items-start gap-2"><i data-lucide="check-circle" class="mt-0.5 h-5 w-5 shrink-0 text-green-600"></i><span>{{ $s }}</span></li>@endforeach</ul>
        <p class="mt-4 rounded-xl bg-cream-2 p-3 text-sm text-stone-700">यह वेबसाइट और ऐप ({{ $site['site_name'] }}) इसी का एक उदाहरण है — ऑनलाइन बुकिंग, ऑफ़लाइन भुगतान, PDF टिकट, ID कार्ड, एडमिन पैनल और मोबाइल ऐप सहित।</p>
    </div>
    @endif
    <p class="mt-6 text-center"><a href="{{ route('home') }}" class="btn btn-ghost">← होम पेज</a></p>
</section>
@endsection
