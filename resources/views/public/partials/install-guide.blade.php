{{-- Steps to install the website as an app. $inline=true renders it on a page, false inside the modal. --}}
@php $inline = $inline ?? false; @endphp
<div x-data="{ os: $store.pwa.ios ? 'ios' : ($store.pwa.android ? 'android' : 'desktop') }" class="text-left">
    <div class="flex flex-wrap gap-2" role="tablist" aria-label="Device">
        @foreach(['android' => '📱 Android', 'ios' => '🍎 iPhone / iPad', 'desktop' => '💻 Computer'] as $k => $lbl)
            <button type="button" role="tab" @click="os='{{ $k }}'" :aria-selected="os==='{{ $k }}'"
                    :class="os==='{{ $k }}' ? 'border-saffron-600 bg-saffron-600 text-white' : 'border-stone-300 bg-white text-stone-700'"
                    class="rounded-full border px-4 py-2 text-sm font-bold">{{ $lbl }}</button>
        @endforeach
    </div>
    <ol x-show="os==='android'" class="mt-4 list-decimal space-y-2 pl-5 text-[15px] leading-relaxed text-stone-800">
        <li><b>Chrome</b> में यह वेबसाइट खोलें।</li>
        <li>ऊपर दाएँ कोने में <b>⋮ (तीन बिंदु)</b> दबाएँ।</li>
        <li><b>“ऐप इंस्टॉल करें / Install app”</b> (या <b>“Add to Home screen”</b>) चुनें।</li>
        <li><b>Install</b> दबाएँ — ऐप आपकी होम स्क्रीन पर आ जाएगा।</li>
    </ol>
    <ol x-show="os==='ios'" x-cloak class="mt-4 list-decimal space-y-2 pl-5 text-[15px] leading-relaxed text-stone-800">
        <li>यह वेबसाइट <b>Safari</b> में खोलें (Chrome में iPhone पर यह विकल्प नहीं आता)।</li>
        <li>नीचे बीच में <b>Share ⬆️</b> बटन दबाएँ।</li>
        <li>नीचे स्क्रॉल करके <b>“Add to Home Screen”</b> चुनें।</li>
        <li>ऊपर दाएँ <b>Add</b> दबाएँ।</li>
    </ol>
    <ol x-show="os==='desktop'" x-cloak class="mt-4 list-decimal space-y-2 pl-5 text-[15px] leading-relaxed text-stone-800">
        <li><b>Chrome</b> या <b>Edge</b> में यह वेबसाइट खोलें।</li>
        <li>एड्रेस बार के दाएँ सिरे पर <b>⊕ / Install</b> आइकन दबाएँ (या <b>⋮ → “Install …”</b>)।</li>
        <li><b>Install</b> दबाएँ — ऐप अलग विंडो में खुलेगा।</li>
    </ol>
    <p class="mt-4 rounded-xl bg-cream-2 p-3 text-sm text-stone-700">✔ होम स्क्रीन से सीधे खुलता है &nbsp;·&nbsp; ✔ पूरी स्क्रीन (बिना एड्रेस बार) &nbsp;·&nbsp; ✔ तेज़ लोडिंग &nbsp;·&nbsp; ✔ कोई Play Store / App Store ज़रूरी नहीं।</p>
</div>
