<?php

namespace App\Support;

use App\Models\Setting;
use Throwable;

class Settings
{
    /** @var array<string, string|null>|null */
    protected static ?array $cache = null;

    /**
     * @return array<string, string|null>
     */
    public static function all(): array
    {
        if (static::$cache !== null) {
            return static::$cache;
        }

        try {
            static::$cache = Setting::query()->pluck('value', 'key')->all();
        } catch (Throwable) {
            // The settings table may not exist yet (fresh clone, console commands).
            static::$cache = [];
        }

        return static::$cache;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = static::all()[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    public static function set(string $key, ?string $value, string $group = 'general'): void
    {
        Setting::updateOrCreate(['key' => $key], ['value' => $value, 'group' => $group]);
        static::flush();
    }

    public static function flush(): void
    {
        static::$cache = null;
    }
}
