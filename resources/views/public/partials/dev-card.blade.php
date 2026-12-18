@php $devOn = ($site['dev_credit_enabled'] ?? '0') === '1' && trim((string) ($site['dev_name'] ?? '')) !== ''; @endphp
@if($devOn)
<div class="card mt-6 flex flex-col items-center gap-3 border-gold-300 p-5 text-center sm:flex-row sm:text-left">
    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-saffron-100 text-saffron-700"><i data-lucide="code" class="h-7 w-7"></i></span>
    <div class="min-w-0 flex-1">
        <p class="font-bold text-maroon-800">ऐसी वेबसाइट या ऐप अपने लिए बनवाना चाहते हैं?</p>
        <p class="text-sm text-stone-600">इस ऐप के डेवलपर <b>{{ $site['dev_name'] }}</b> से संपर्क करें।</p>
    </div>
    <a href="{{ route('developer') }}" class="btn btn-primary btn-sm shrink-0">जानकारी देखें</a>
</div>
@endif
