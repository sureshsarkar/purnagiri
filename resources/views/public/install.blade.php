@extends('layouts.public')
@section('title', 'ऐप इंस्टॉल करें | '.$site['site_name'])
@section('content')
@include('public.partials.pagehead', ['h' => 'ऐप इंस्टॉल करें', 'sub' => 'श्री माता पूर्णागिरि धाम यात्रा — अपने फ़ोन की होम स्क्रीन पर'])
<section class="mx-auto max-w-2xl px-4 py-10">
    <div class="card border-deco p-6 text-center" x-data>
        <img src="{{ asset('pwa/icon-192.png') }}" alt="App icon" width="96" height="96" class="mx-auto h-24 w-24 rounded-3xl shadow">
        <h2 class="mt-3 font-display text-2xl font-bold text-maroon-800">{{ $site['site_name'] }}</h2>
        <p class="mt-1 text-stone-600">जय माता दी 🙏 — मुफ़्त, हल्का और तेज़।</p>
        <template x-if="$store.pwa.standalone">
            <p class="mt-5 rounded-xl bg-green-50 p-3 font-bold text-green-800">✅ आप पहले से ऐप में हैं।</p>
        </template>
        <template x-if="!$store.pwa.standalone">
            <button type="button" class="btn btn-primary mt-5 !px-8 !py-4 text-lg" @click="$store.pwa.install()"><i data-lucide="download" class="h-5 w-5"></i> ऐप इंस्टॉल करें</button>
        </template>
    </div>
    @include('public.partials.dev-card')
    <div class="card mt-6 p-6" x-data x-show="!$store.pwa.standalone">
        <h3 class="mb-3 font-display text-lg font-bold text-maroon-800">बटन से इंस्टॉल न हो तो ये करें</h3>
        @include('public.partials.install-guide', ['inline' => true])
    </div>
</section>
@endsection
