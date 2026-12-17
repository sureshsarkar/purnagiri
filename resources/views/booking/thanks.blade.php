@extends('layouts.public', ['title' => 'धन्यवाद', 'noindex' => true])
@section('content')
<div class="mx-auto max-w-3xl px-4 py-10">
    <div class="card border-deco p-6 text-center sm:p-10">
        <img src="{{ asset('images/emblem.png') }}" alt="" class="mx-auto h-20 w-20" width="80" height="80">
        <h1 class="mt-3 font-display text-4xl font-bold text-saffron-700">जय माता दी!</h1>
        <div class="divider my-4"></div>
        <div class="space-y-3 text-lg leading-relaxed">
            <p>आपका यात्रा पंजीकरण सफलतापूर्वक हो गया है।</p>
            <p>श्री माता पूर्णागिरि धाम यात्रा 2027 में आपका हार्दिक स्वागत है।</p>
            <p>आपका यात्रा टोकन नंबर नीचे दिया गया है। कृपया इसे सुरक्षित रखें।</p>
        </div>

        <div class="my-6 rounded-2xl bg-gradient-to-r from-maroon-800 to-saffron-700 p-5 text-white">
            <p class="text-sm">यात्रा टोकन नंबर</p>
            <p class="font-mono text-3xl font-bold tracking-widest text-gold-300 sm:text-4xl">{{ $booking->booking_token }}</p>
            @if($booking->seat_label)<p class="mt-3 text-sm">आपका सीट नंबर</p><p class="font-mono text-3xl font-bold tracking-widest text-white">{{ $booking->seat_label }}</p><p class="mt-1 text-xs text-cream/80">किसी बुकिंग के रद्द होने पर सीट नंबर आगे-पीछे हो सकता है। अंतिम सीट नंबर आयोजन समिति बताएगी।</p>@endif
        </div>

        <dl class="mx-auto grid max-w-xl gap-2 text-left sm:grid-cols-2">
            @foreach([
                'यात्री का नाम' => $booking->full_name, 'पंजीकरण तिथि' => $booking->created_at->format('d-m-Y, h:i A'),
                'बुकिंग स्थिति' => __($booking->booking_status_label), 'भुगतान स्थिति' => __($booking->payment_status_label),
                'प्रस्थान' => hdate($site['departure_date']).' | '.htime($site['departure_time']), 'आयोजक संपर्क' => $site['organizer_mobile'],
            ] as $k => $v)
                <div class="rounded-lg bg-cream-2 p-3"><dt class="text-xs font-bold text-stone-500">{{ $k }}</dt><dd class="font-bold">{{ $v }}</dd></div>
            @endforeach
        </dl>

        <p class="mt-6 text-lg">यात्रा शुल्क एवं टिकट की अंतिम पुष्टि के लिए हमारी आयोजन समिति जल्द ही आपसे संपर्क करेगी।</p>
        <p class="mt-3 font-display text-xl font-bold text-maroon-800">माता रानी की कृपा आप एवं आपके परिवार पर सदैव बनी रहे।</p>

        <div class="mt-8 grid gap-3 sm:grid-cols-2">
            <a href="{{ route('ticket.download', $booking->access_key) }}" class="btn btn-primary">⬇ यात्रा टिकट डाउनलोड करें</a>
            <a href="{{ route('ticket.print', $booking->access_key) }}" target="_blank" class="btn btn-gold">🖨 टिकट प्रिंट करें</a>
            <a href="{{ route('booking.private', $booking->access_key) }}" class="btn btn-ghost">बुकिंग की स्थिति देखें</a>
            <a href="{{ route('home') }}" class="btn btn-ghost">होम पेज पर जाएँ</a>
        </div>
        <p class="mt-5 rounded-lg bg-saffron-50 p-3 text-sm text-stone-700">इस पेज का लिंक निजी है — कृपया इसे दूसरों से साझा न करें। बाद में स्थिति देखने के लिए केवल अपना टोकन नंबर "बुकिंग की स्थिति देखें" पेज पर लिखें।</p>
    </div>
</div>
@endsection
