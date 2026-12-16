@extends('layouts.public', ['title' => 'फोटो गैलरी'])
@section('content')
@include('public.partials.pagehead', ['h' => 'फोटो गैलरी'])
<div class="mx-auto max-w-7xl px-4 py-10" x-data="{ src: null, cap: '' }">
    @if($items->count())
        <div class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-4">
            @foreach($items as $g)
                <button type="button" class="group overflow-hidden rounded-xl text-left" @click="src='{{ $g->url }}'; cap=@js($g->title)">
                    <img src="{{ $g->url }}" alt="{{ $g->title }}" loading="lazy" class="h-44 w-full object-cover transition group-hover:scale-105">
                    <span class="block bg-white p-2 text-sm font-semibold">{{ $g->title }}</span>
                </button>
            @endforeach
        </div>
        <div class="mt-6">{{ $items->links() }}</div>
    @else
        <p class="text-center text-lg">फोटो शीघ्र जोड़ी जाएंगी।</p>
    @endif
    <div x-show="src" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4" @click="src=null" @keydown.escape.window="src=null">
        <figure class="max-h-full max-w-4xl"><img :src="src" :alt="cap" class="max-h-[80vh] rounded-lg"><figcaption class="mt-2 text-center text-white" x-text="cap"></figcaption></figure>
    </div>
</div>
@endsection
