<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\Gallery;
use App\Models\YatraSchedule;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PublicController extends Controller
{
    public function home(BookingService $bookings)
    {
        return view('public.home', [
            'destinations' => Destination::active()->ordered()->get(),
            'schedule' => YatraSchedule::active()->ordered()->get(),
            'gallery' => Gallery::active()->orderBy('display_order')->limit(6)->get(),
            'faqs' => json_decode(setting('faqs', '[]'), true) ?: [],
            'seatsLeft' => $bookings->seatsLeft(),
            'open' => $bookings->bookingsOpen(),
            'departure' => $this->departure(),
        ]);
    }

    public function about()
    {
        return view('public.about', ['destinations' => Destination::active()->ordered()->get()]);
    }

    public function schedule()
    {
        return view('public.schedule', ['schedule' => YatraSchedule::active()->ordered()->get(), 'departure' => $this->departure()]);
    }

    public function destination(Destination $destination)
    {
        abort_unless($destination->status === 'active', 404);

        return view('public.destination', [
            'destination' => $destination,
            'events' => YatraSchedule::active()->ordered()->where('destination', $destination->title)->get(),
        ]);
    }

    public function gallery()
    {
        return view('public.gallery', ['items' => Gallery::active()->orderBy('display_order')->paginate(18)]);
    }

    public function contact()
    {
        return view('public.contact');
    }

    public function developer()
    {
        abort_unless(setting('dev_credit_enabled') === '1' && trim((string) setting('dev_name')) !== '', 404);

        return view('public.developer');
    }

    public function install()
    {
        return view('public.install');
    }

    public function page(string $page)
    {
        abort_unless(in_array($page, ['terms', 'privacy'], true), 404);

        return view('public.page', ['page' => $page, 'title' => $page === 'terms' ? 'नियम एवं शर्तें' : 'गोपनीयता नीति', 'body' => setting($page)]);
    }

    public function locale(Request $request, string $locale)
    {
        if (in_array($locale, ['hi', 'en'], true)) {
            $request->session()->put('locale', $locale);
        }

        return back();
    }

    public function sitemap()
    {
        $xml = Cache::remember('sitemap', 3600, function () {
            $urls = [url('/'), route('about'), route('schedule'), route('gallery'), route('contact'), route('booking.create'), route('booking.status')];
            foreach (Destination::active()->get() as $d) {
                $urls[] = route('destination', $d);
            }

            return view('public.sitemap', ['urls' => $urls])->render();
        });

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    private function departure(): Carbon
    {
        return Carbon::parse(setting('departure_date').' '.setting('departure_time'));
    }
}
