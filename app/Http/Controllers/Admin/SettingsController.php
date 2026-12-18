<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    /** Keys editable per screen => validation rule. */
    private const SETTINGS = [
        'site_name' => 'required|string|max:200', 'site_name_en' => 'required|string|max:200',
        'org_name' => 'required|string|max:200', 'org_name_en' => 'required|string|max:200',
        'departure_date' => 'required|date', 'departure_time' => 'required|date_format:H:i',
        'return_date' => 'required|date|after_or_equal:departure_date',
        'ticket_price' => 'required|numeric|min:0|max:1000000', 'seat_limit' => 'required|integer|min:0|max:100000',
        'organizer_name' => 'required|string|max:120', 'organizer_mobile' => 'required|digits:10',
        'whatsapp_number' => 'nullable|digits_between:10,15', 'email' => 'required|email',
        'extra_contacts' => 'nullable|string|max:1500',
        'office_address' => 'required|string|max:500', 'footer_text' => 'nullable|string|max:300',
        'dev_name' => 'nullable|string|max:80', 'dev_title' => 'nullable|string|max:120', 'dev_whatsapp' => 'nullable|digits_between:10,15',
        'dev_tagline' => 'nullable|string|max:250', 'dev_services' => 'nullable|string|max:900',
        'terms' => 'nullable|string|max:20000', 'privacy' => 'nullable|string|max:20000',
        'ticket_notes' => 'nullable|string|max:600', 'receipt_notes' => 'nullable|string|max:600',
        'ticket_accent' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'], 'receipt_accent' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
        'retention_days' => 'required|integer|min:1|max:3650',
    ];

    private const CONTENT = [
        'hero_title' => 'required|string|max:200', 'hero_subtitle' => 'required|string|max:300',
        'welcome_text' => 'required|string|max:5000', 'about_text' => 'required|string|max:10000',
        'instructions' => 'required|string|max:5000',
    ];

    public function edit()
    {
        return view('admin.settings');
    }

    public function update(Request $request)
    {
        $request->validate(['extra_contacts' => [function ($attr, $value, $fail) {
            $lines = count(array_filter(array_map('trim', preg_split('/\R/', (string) $value)), 'strlen'));
            if ($lines > 10) {
                $fail('अधिकतम 10 अतिरिक्त नंबर जोड़े जा सकते हैं।');
            } elseif ($lines !== count(parse_contacts($value))) {
                $fail('हर पंक्ति में एक सही 10 अंकों का मोबाइल नंबर होना चाहिए, जैसे: रमेश जी - 9876543210');
            }
        }]]);
        $data = $request->validate(self::SETTINGS + [
            'logo_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'banner_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'hero_image_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:6144',
            'hero_image_mobile_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:6144',
            'hero_overlay' => 'nullable|integer|min:0|max:80',
        ]);
        Setting::set('hero_overlay', (string) ($data['hero_overlay'] ?? 35));
        foreach (['hero_image' => 'remove_hero_image', 'hero_image_mobile' => 'remove_hero_image_mobile'] as $key => $flag) {
            if ($request->boolean($flag) && ($old = setting($key))) {
                Storage::disk('public')->delete($old);
                Setting::set($key, '');
            }
        }

        // A bare 10-digit Indian mobile gets the 91 country code so wa.me links work.
        if (isset($data['dev_whatsapp']) && strlen($data['dev_whatsapp']) === 10) {
            $data['dev_whatsapp'] = '91'.$data['dev_whatsapp'];
        }
        foreach (self::SETTINGS as $key => $_) {
            Setting::set($key, (string) ($data[$key] ?? ''));
        }
        // Checkboxes (absent when unticked).
        foreach (['bookings_enabled', 'collect_identity', 'identity_required', 'identity_allow_aadhaar_number', 'dev_credit_enabled'] as $flag) {
            Setting::set($flag, $request->boolean($flag) ? '1' : '0');
        }
        foreach (['logo' => 'logo_file', 'banner' => 'banner_file', 'hero_image' => 'hero_image_file', 'hero_image_mobile' => 'hero_image_mobile_file'] as $key => $field) {
            if ($request->hasFile($field)) {
                if ($old = setting($key)) {
                    Storage::disk('public')->delete($old);
                }
                Setting::set($key, $request->file($field)->store('branding', 'public'));
            }
        }
        AuditLog::record('settings.updated', null, ['identity_collection' => $request->boolean('collect_identity')]);

        return back()->with('success', 'सेटिंग्स सुरक्षित हो गईं।');
    }

    public function texts()
    {
        return view('admin.texts', ['groups' => config('site_texts.groups'), 'texts' => config('site_texts.texts')]);
    }

    public function updateTexts(Request $request)
    {
        $request->validate(['hi' => 'nullable|array', 'hi.*' => 'nullable|string|max:400', 'en' => 'nullable|array', 'en.*' => 'nullable|string|max:400']);
        $known = config('site_texts.texts');
        $out = ['hi' => [], 'en' => []];
        foreach (['hi', 'en'] as $loc) {
            foreach ((array) $request->input($loc, []) as $key => $value) {
                $value = trim((string) $value);
                $default = $loc === 'en' ? ($known[$key][3] ?? $known[$key][2] ?? null) : ($known[$key][2] ?? null);
                // Only known keys; a blank or unchanged box means "use the built-in text".
                if (isset($known[$key]) && $value !== '' && $value !== $default) {
                    $out[$loc][$key] = $value;
                }
            }
        }
        Setting::set('site_texts', json_encode($out, JSON_UNESCAPED_UNICODE));
        AuditLog::record('texts.updated', null, ['changed' => count($out['hi']) + count($out['en'])]);

        return back()->with('success', 'वेबसाइट के शब्द सुरक्षित हो गए।');
    }

    public function content()
    {
        return view('admin.content');
    }

    public function updateContent(Request $request)
    {
        $data = $request->validate(self::CONTENT + ['faq_q' => 'nullable|array|max:20', 'faq_q.*' => 'nullable|string|max:300', 'faq_a' => 'nullable|array|max:20', 'faq_a.*' => 'nullable|string|max:2000']);
        foreach (self::CONTENT as $key => $_) {
            Setting::set($key, $data[$key]);
        }
        $faqs = [];
        foreach (($data['faq_q'] ?? []) as $i => $q) {
            if (trim((string) $q) !== '' && trim((string) ($data['faq_a'][$i] ?? '')) !== '') {
                $faqs[] = ['q' => trim($q), 'a' => trim($data['faq_a'][$i])];
            }
        }
        Setting::set('faqs', json_encode($faqs, JSON_UNESCAPED_UNICODE));
        AuditLog::record('content.updated');

        return back()->with('success', 'वेबसाइट कंटेंट सुरक्षित हो गया।');
    }
}
