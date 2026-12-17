<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Response;

/** PWA endpoints: web app manifest, service worker and the offline page. */
class PwaController extends Controller
{
    /** Path prefix the app is served from ("" on a domain root, "/laravel/purnagiri" under XAMPP). */
    private function base(): string
    {
        return rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/');
    }

    public function manifest(): Response
    {
        $base = $this->base();
        $site = Setting::all_();
        $name = $site['site_name'] ?? config('app.name');
        $icon = fn (string $f) => asset('pwa/'.$f);

        $manifest = [
            'id' => $base.'/',
            'name' => $name,
            'short_name' => 'माता पूर्णागिरि यात्रा',
            'description' => ($site['hero_subtitle'] ?? '').' — जय माता दी',
            'lang' => 'hi',
            'dir' => 'ltr',
            'start_url' => $base.'/?source=pwa',
            'scope' => $base.'/',
            'display' => 'standalone',
            'display_override' => ['standalone', 'minimal-ui'],
            'orientation' => 'portrait',
            'theme_color' => '#8a1c1c',
            'background_color' => '#8a1c1c',
            'categories' => ['lifestyle', 'travel'],
            'icons' => [
                ['src' => $icon('icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => $icon('icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => $icon('icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'shortcuts' => [
                ['name' => 'यात्रा टिकट बुक करें', 'short_name' => 'टिकट बुक', 'url' => $base.'/book-ticket', 'icons' => [['src' => $icon('icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png']]],
                ['name' => 'बुकिंग की स्थिति देखें', 'short_name' => 'बुकिंग स्थिति', 'url' => $base.'/booking-status', 'icons' => [['src' => $icon('icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png']]],
                ['name' => 'यात्रा कार्यक्रम', 'short_name' => 'कार्यक्रम', 'url' => $base.'/yatra-schedule', 'icons' => [['src' => $icon('icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png']]],
            ],
        ];

        return response(json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 200, [
            'Content-Type' => 'application/manifest+json; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    public function worker(): Response
    {
        $manifest = public_path('build/manifest.json');
        $version = 'v'.(is_file($manifest) ? filemtime($manifest) : 1).'-'.@filemtime(resource_path('pwa/sw.js'));
        $js = str_replace(
            ['__VERSION__', '__BASE__', '__ASSET__'],
            [$version, $this->base(), rtrim((string) parse_url(asset('x'), PHP_URL_PATH), 'x/')],
            file_get_contents(resource_path('pwa/sw.js')),
        );

        return response($js, 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'no-cache, max-age=0',
            'Service-Worker-Allowed' => $this->base().'/',
        ]);
    }

    public function offline()
    {
        return response()->view('offline', ['site' => Setting::all_()])->header('Cache-Control', 'no-store');
    }
}
