<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Destination;
use App\Models\Gallery;
use App\Models\YatraSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Yatra schedule, destinations and gallery management. */
class ContentController extends Controller
{
    /* ------------------------------ Schedule ------------------------------ */
    public function schedules()
    {
        return view('admin.schedule.index', ['items' => YatraSchedule::ordered()->get(), 'edit' => null]);
    }

    public function scheduleEdit(YatraSchedule $schedule)
    {
        return view('admin.schedule.index', ['items' => YatraSchedule::ordered()->get(), 'edit' => $schedule]);
    }

    public function scheduleSave(Request $request, ?YatraSchedule $schedule = null)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'], 'title_en' => ['nullable', 'string', 'max:200'],
            'destination' => ['nullable', 'string', 'max:200'], 'event_date' => ['required', 'date'],
            'event_time' => ['required', 'date_format:H:i'], 'description' => ['nullable', 'string', 'max:1000'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:999'], 'status' => ['required', 'in:active,inactive'],
        ]);
        $data['display_order'] = $data['display_order'] ?? 0;
        $schedule = $schedule?->exists ? tap($schedule)->update($data) : YatraSchedule::create($data);
        AuditLog::record('schedule.saved', $schedule);

        return redirect()->route('admin.schedule')->with('success', 'यात्रा कार्यक्रम सुरक्षित हो गया।');
    }

    public function scheduleDelete(YatraSchedule $schedule)
    {
        AuditLog::record('schedule.deleted', $schedule);
        $schedule->delete();

        return back()->with('success', 'कार्यक्रम हटा दिया गया।');
    }

    /* ----------------------------- Destinations ----------------------------- */
    public function destinations()
    {
        return view('admin.destinations.index', ['items' => Destination::ordered()->get()]);
    }

    public function destinationForm(?Destination $destination = null)
    {
        return view('admin.destinations.form', ['d' => $destination ?? new Destination(['status' => 'active'])]);
    }

    public function destinationSave(Request $request, ?Destination $destination = null)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'], 'title_en' => ['nullable', 'string', 'max:200'],
            'slug' => ['nullable', 'alpha_dash', 'max:120', 'unique:destinations,slug,'.($destination?->id ?? 'NULL')],
            'tagline' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:5000'], 'history' => ['nullable', 'string', 'max:20000'],
            'significance' => ['nullable', 'string', 'max:20000'], 'darshan_info' => ['nullable', 'string', 'max:5000'],
            'instructions' => ['nullable', 'string', 'max:10000'], 'travel_info' => ['nullable', 'string', 'max:10000'],
            'documents_info' => ['nullable', 'string', 'max:5000'],
            'display_order' => ['nullable', 'integer', 'min:0'], 'status' => ['required', 'in:active,inactive'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ]);
        $data['slug'] = $data['slug'] ?: Str::slug($data['title_en'] ?? $data['title']) ?: 'destination-'.Str::random(5);
        $data['display_order'] = $data['display_order'] ?? 0;

        if ($request->hasFile('banner')) {
            if ($destination?->banner_image) {
                Storage::disk('public')->delete($destination->banner_image);
            }
            $data['banner_image'] = $request->file('banner')->store('destinations', 'public');
        }
        unset($data['banner']);

        $destination = $destination?->exists ? tap($destination)->update($data) : Destination::create($data);
        Cache::forget('sitemap');
        AuditLog::record('destination.saved', $destination);

        return redirect()->route('admin.destinations')->with('success', 'डेस्टिनेशन सुरक्षित हो गया।');
    }

    public function destinationDelete(Destination $destination)
    {
        if ($destination->banner_image) {
            Storage::disk('public')->delete($destination->banner_image);
        }
        AuditLog::record('destination.deleted', $destination);
        $destination->delete();
        Cache::forget('sitemap');

        return back()->with('success', 'डेस्टिनेशन हटा दिया गया।');
    }

    /* -------------------------------- Gallery -------------------------------- */
    public function gallery()
    {
        return view('admin.gallery.index', ['items' => Gallery::orderBy('display_order')->latest('id')->get()]);
    }

    public function galleryStore(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'], 'description' => ['nullable', 'string', 'max:500'],
            'display_order' => ['nullable', 'integer', 'min:0'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], ['image.required' => 'कृपया फोटो चुनें।']);
        $item = Gallery::create([
            'title' => $data['title'], 'description' => $data['description'] ?? null,
            'display_order' => $data['display_order'] ?? 0, 'status' => 'active',
            'image' => $request->file('image')->store('gallery', 'public'),
        ]);
        AuditLog::record('gallery.added', $item);

        return back()->with('success', 'फोटो जोड़ दी गई।');
    }

    public function galleryToggle(Gallery $gallery)
    {
        $gallery->update(['status' => $gallery->status === 'active' ? 'inactive' : 'active']);

        return back()->with('success', 'स्थिति बदल दी गई।');
    }

    public function galleryDelete(Gallery $gallery)
    {
        Storage::disk('public')->delete($gallery->image);
        AuditLog::record('gallery.deleted', $gallery);
        $gallery->delete();

        return back()->with('success', 'फोटो हटा दी गई।');
    }
}
