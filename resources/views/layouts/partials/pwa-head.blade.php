{{-- PWA / app-style meta: manifest, theme colour, iOS home-screen icon + launch screens --}}
<link rel="manifest" href="{{ route('pwa.manifest') }}">
<meta name="theme-color" content="#8a1c1c">
<meta name="application-name" content="माता पूर्णागिरि यात्रा">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="माता पूर्णागिरि यात्रा">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="format-detection" content="telephone=no">
<meta name="sw-url" content="{{ route('pwa.worker') }}">
<link rel="apple-touch-icon" href="{{ asset('pwa/apple-touch-icon.png') }}">
<link rel="icon" href="{{ asset('pwa/favicon-32.png') }}" type="image/png" sizes="32x32">
@foreach([[430,932,3],[393,852,3],[428,926,3],[390,844,3],[375,812,3],[414,896,2],[414,896,3],[375,667,2],[820,1180,2],[768,1024,2]] as [$w, $h, $r])
<link rel="apple-touch-startup-image" media="(device-width: {{ $w }}px) and (device-height: {{ $h }}px) and (-webkit-device-pixel-ratio: {{ $r }}) and (orientation: portrait)" href="{{ asset('pwa/splash-'.($w*$r).'x'.($h*$r).'.png') }}">
@endforeach
