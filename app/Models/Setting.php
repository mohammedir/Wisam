<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = ['id'];

    private static ?array $cache = null;

    public static function get(string $key, $default = null)
    {
        self::$cache ??= self::query()->pluck('value', 'key')->all();

        return self::$cache[$key] ?? $default;
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            self::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        self::$cache = null;
    }
}
