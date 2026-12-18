<?php

use App\Models\Setting;
use App\Support\Hindi;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('parse_contacts')) {
    /**
     * Turn the "other contact numbers" setting into [['name' => 'Ramesh Ji', 'number' => '9876543210'], ...].
     * One per line, e.g.  "Ramesh Ji - 9876543210"  or just  "9876543210". A leading +91 / 91 / 0 is ignored.
     * Lines that do not contain exactly one 10-digit number are skipped (the settings form rejects them before saving).
     */
    function parse_contacts(?string $raw): array
    {
        $out = [];
        foreach (preg_split('/\R/', (string) $raw) as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $digits = preg_replace('/\D/', '', $line);
            if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
                $digits = substr($digits, 2);
            } elseif (strlen($digits) === 11 && $digits[0] === '0') {
                $digits = substr($digits, 1);
            }
            if (! preg_match('/^[6-9]\d{9}$/', $digits)) {
                continue;
            }
            $name = trim(preg_replace('/[\d+()\-:|,]+/u', ' ', $line));
            $out[] = ['name' => trim(preg_replace('/\s+/u', ' ', $name)), 'number' => $digits];
        }

        return $out;
    }
}

if (! function_exists('media_url')) {
    /** URL of an uploaded public image (served by /media, no storage symlink needed). */
    function media_url(?string $path): string
    {
        return url('media/'.implode('/', array_map('rawurlencode', explode('/', ltrim((string) $path, '/')))));
    }
}

if (! function_exists('money')) {
    function money(float|int|string|null $amount): string
    {
        return '₹ '.number_format((float) $amount, 2);
    }
}

if (! function_exists('hdate')) {
    function hdate($date, bool $hindi = true): string
    {
        return $date ? Hindi::date($date, $hindi) : '—';
    }
}

if (! function_exists('htime')) {
    function htime($time, bool $hindi = true): string
    {
        return $time ? Hindi::time($time, $hindi) : '—';
    }
}

if (! function_exists('ct')) {
    /**
     * Editable website text. Returns the admin's override (Admin > Website Text) for the current language,
     * else the built-in default from config/site_texts.php (English falls back to the Hindi text).
     */
    function ct(string $key): string
    {
        static $overrides = null;
        static $stamp = null;
        $raw = (string) (setting('site_texts') ?? '');
        if ($overrides === null || $stamp !== $raw) {
            $stamp = $raw;
            $overrides = json_decode($raw, true) ?: [];
        }
        $loc = app()->getLocale() === 'en' ? 'en' : 'hi';
        $def = (config('site_texts.texts') ?? [])[$key] ?? null;
        $custom = $overrides[$loc][$key] ?? null;
        if (is_string($custom) && trim($custom) !== '') {
            return $custom;
        }
        if (! $def) {
            return $key;
        }

        return ($loc === 'en' ? ($def[3] ?? null) : null) ?: $def[2];
    }
}
