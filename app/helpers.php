<?php

use App\Models\Setting;
use App\Support\Hindi;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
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
