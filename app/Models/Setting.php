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
        return Cache::rememberForever('yatra.settings', function () {
            try {
                $stored = self::query()->pluck('setting_value', 'setting_key')->all();
            } catch (\Throwable) {
                $stored = [];
            }

            return array_merge(config('yatra.defaults'), array_filter($stored, fn ($v) => $v !== null));
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all_();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function set(string $key, ?string $value): void
    {
        self::updateOrCreate(['setting_key' => $key], ['setting_value' => $value]);
        Cache::forget('yatra.settings');
    }

    public static function flag(string $key): bool
    {
        return (string) self::get($key, '0') === '1';
    }
}
