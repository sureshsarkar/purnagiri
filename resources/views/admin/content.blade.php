@extends('layouts.admin', ['title' => 'Website Content'])
@section('content')
@php $faqs = old('faq_q') ? collect(old('faq_q'))->map(fn ($q, $i) => ['q' => $q, 'a' => old('faq_a')[$i] ?? ''])->all() : (json_decode($site['faqs'] ?? '[]', true) ?: []); @endphp
<form method="POST" action="{{ route('admin.content.update') }}" class="max-w-4xl space-y-4 rounded-xl bg-white p-5 shadow-sm" x-data='{ faqs: @json($faqs) }'>
    @csrf @method('PUT')
    <div><label class="label">Hero title</label><input class="field" name="hero_title" value="{{ old('hero_title', $site['hero_title']) }}"></div>
    <div><label class="label">Hero subtitle</label><input class="field" name="hero_subtitle" value="{{ old('hero_subtitle', $site['hero_subtitle']) }}"></div>
    <div><label class="label">Welcome message (blank line = new paragraph)</label><textarea class="field" rows="6" name="welcome_text">{{ old('welcome_text', $site['welcome_text']) }}</textarea></div>
    <div><label class="label">About the Yatra</label><textarea class="field" rows="6" name="about_text">{{ old('about_text', $site['about_text']) }}</textarea></div>
    <div><label class="label">Passenger instructions (one per line)</label><textarea class="field" rows="6" name="instructions">{{ old('instructions', $site['instructions']) }}</textarea></div>
    <div><h2 class="mb-2 font-bold text-maroon-800">FAQs</h2>
        <template x-for="(f, i) in faqs" :key="i"><div class="mb-3 rounded-lg border p-3"><input class="field mb-2" name="faq_q[]" x-model="f.q" placeholder="Question"><textarea class="field" rows="2" name="faq_a[]" x-model="f.a" placeholder="Answer"></textarea><button type="button" class="mt-1 text-sm font-bold text-red-700" @click="faqs.splice(i,1)">Remove</button></div></template>
        <button type="button" class="btn btn-ghost btn-sm" @click="faqs.push({q:'',a:''})">+ Add FAQ</button></div>
    <button class="btn btn-primary">Save content</button>
</form>
@endsection
