@extends('layouts.admin', ['title' => 'Website Text'])
@section('content')
@php
    $ov = json_decode($site['site_texts'] ?? '', true) ?: [];
    $byGroup = collect($texts)->groupBy(fn ($t) => $t[0], true);
@endphp
<form method="POST" action="{{ route('admin.texts.update') }}" class="max-w-5xl space-y-4" x-data="{ q: '' }">
    @csrf @method('PUT')
    <div class="rounded-xl bg-white p-4 shadow-sm">
        <p class="text-sm text-stone-700">वेबसाइट पर दिखने वाले <b>शीर्षक, बटन और छोटे शब्द</b> यहाँ से बदलें। जो खाना <b>खाली</b> छोड़ेंगे या पुराने जैसा रखेंगे, वहाँ मूल शब्द ही दिखेगा। लंबे पैराग्राफ़ (स्वागत संदेश, परिचय, निर्देश, FAQ) <a class="font-bold text-saffron-700 underline" href="{{ route('admin.content') }}">Website Content</a> में, और नाम/फोन/ईमेल/पता <a class="font-bold text-saffron-700 underline" href="{{ route('admin.settings') }}">Website Settings</a> में बदलें।</p>
        <input type="search" x-model="q" class="field mt-3" placeholder="🔎 शब्द खोजें… (जैसे: बटन, गैलरी, फुटर)">
    </div>
    @foreach($groups as $gk => $gl)
        <section class="rounded-xl bg-white shadow-sm">
            <h2 class="rounded-t-xl bg-maroon-800 px-4 py-2 font-bold text-gold-300">{{ $gl }}</h2>
            <div class="divide-y">
                @foreach(($byGroup[$gk] ?? collect()) as $key => $t)
                    <div class="grid gap-2 p-3 md:grid-cols-[12rem_1fr_1fr]" x-show="!q || '{{ \Illuminate\Support\Str::lower($t[1].' '.$t[2].' '.($t[3] ?? '')) }}'.includes(q.toLowerCase())">
                        <div class="text-sm font-semibold text-stone-700">{{ $t[1] }}<span class="block text-[11px] font-normal text-stone-400">{{ $key }}</span></div>
                        <div><label class="text-[11px] font-bold text-stone-500">हिन्दी</label><input class="field" name="hi[{{ $key }}]" value="{{ $ov['hi'][$key] ?? $t[2] }}" maxlength="400"></div>
                        <div><label class="text-[11px] font-bold text-stone-500">English</label><input class="field" name="en[{{ $key }}]" value="{{ $ov['en'][$key] ?? ($t[3] ?? $t[2]) }}" maxlength="400"></div>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
    <div class="sticky bottom-20 z-10 flex flex-wrap items-center gap-3 rounded-xl bg-white p-3 shadow-lg md:bottom-3">
        <button class="btn btn-primary">सुरक्षित करें</button>
        <span class="text-xs text-stone-500">किसी खाने में पूरा मिटाकर सुरक्षित करने पर वह मूल शब्द पर लौट जाएगा।</span>
    </div>
</form>
@endsection
