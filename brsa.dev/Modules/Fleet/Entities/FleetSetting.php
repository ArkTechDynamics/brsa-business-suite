<?php

namespace Modules\Fleet\Entities;

use Illuminate\Database\Eloquent\Model;

class FleetSetting extends Model
{
    protected $table = 'fleet_settings';

    protected $fillable = ['key', 'value'];

    /** @var array<string, mixed> */
    protected static array $cache = [];

    public static function get(string $key, $default = null)
    {
        if (array_key_exists($key, self::$cache)) {
            return self::$cache[$key];
        }

        $value = static::query()->where('key', $key)->value('value');

        return self::$cache[$key] = $value ?? $default;
    }

    public static function set(string $key, $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        self::$cache[$key] = $value;
    }

    public static function flushCache(): void
    {
        self::$cache = [];
    }
}
