@php $devOn = ($site['dev_credit_enabled'] ?? '0') === '1' && trim((string) ($site['dev_name'] ?? '')) !== ''; @endphp
@if($devOn)
<div class="border-t border-white/10 bg-black/20 py-2.5 text-center text-xs text-cream/80 no-print">
    🌐 वेबसाइट / मोबाइल ऐप बनवाना है? · Developed by
    <a href="{{ route('developer') }}" class="font-bold text-gold-300 underline-offset-2 hover:underline">{{ $site['dev_name'] }}</a>
    @if(preg_match('/^\d{10,15}$/', (string) ($site['dev_whatsapp'] ?? '')))
        · <a href="https://wa.me/{{ $site['dev_whatsapp'] }}?text={{ rawurlencode('नमस्ते, मैंने श्री माता पूर्णागिरि यात्रा की वेबसाइट देखी। मुझे अपने लिए वेबसाइट/ऐप बनवानी है।') }}" target="_blank" rel="noopener" class="font-bold text-green-300 hover:underline">WhatsApp करें</a>
    @endif
</div>
@endif
