<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $fillable = ['setting_key', 'setting_value'];

    public static function all_(): array
    {
        // Only the stored rows are cached; defaults are merged on every read so a newly added setting
        // never shows up as a missing key from an older cache (e.g. right after a deploy).
        $stored = Cache::rememberForever('yatra.settings.stored', function () {
            try {
                return array_filter(self::query()->pluck('setting_value', 'setting_key')->all(), fn ($v) => $v !== null);
            } catch (\Throwable) {
                return [];
            }
        });

        return array_merge(config('yatra.defaults'), $stored);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all_();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function set(string $key, ?string $value): void
    {
        self::updateOrCreate(['setting_key' => $key], ['setting_value' => $value]);
        Cache::forget('yatra.settings.stored');
    }

    public static function flag(string $key): bool
    {
        return (string) self::get($key, '0') === '1';
    }
}
