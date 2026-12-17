@extends('layouts.public', ['title' => 'संपर्क करें'])
@section('content')
@include('public.partials.pagehead', ['h' => 'संपर्क करें', 'sub' => 'आयोजन समिति'])
<div class="mx-auto max-w-3xl px-4 py-10">
    <div class="card border-deco space-y-4 p-6 text-lg">
        <p><b>आयोजक:</b> {{ $site['organizer_name'] }}</p>
        <p><b>मोबाइल:</b> <a class="text-saffron-700 underline" href="tel:+91{{ $site['organizer_mobile'] }}">{{ $site['organizer_mobile'] }}</a></p>
        @foreach(parse_contacts($site['extra_contacts'] ?? '') as $c)
            <p><b>{{ $c['name'] !== '' ? $c['name'] : 'मोबाइल' }}:</b> <a class="text-saffron-700 underline" href="tel:+91{{ $c['number'] }}">{{ $c['number'] }}</a></p>
        @endforeach
        @if($site['whatsapp_number'])<p><b>WhatsApp:</b> <a class="text-green-700 underline" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/\D/', '', $site['whatsapp_number']) }}">संदेश भेजें</a></p>@endif
        <p><b>ईमेल:</b> <a class="text-saffron-700 underline" href="mailto:{{ $site['email'] }}">{{ $site['email'] }}</a></p>
        <p><b>कार्यालय:</b> {{ $site['office_address'] }}</p>
    </div>
    <p class="mt-6 text-center text-xl font-bold text-maroon-800">जय माता दी 🙏</p>
</div>
@endsection
