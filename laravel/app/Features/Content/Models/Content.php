<?php

namespace App\Features\Content\Models;

use Illuminate\Database\Eloquent\Model;

class Content extends Model
{
    protected $table = 'contents';

    protected $guarded = ['id'];

    /** @var array<string, string>|null */
    protected static ?array $cache = null;

    public static function get(string $key, ?string $default = null): string
    {
        if (static::$cache === null) {
            static::$cache = static::query()->pluck('value', 'key')->all();
        }
        $value = static::$cache[$key] ?? null;
        if ($value === null || $value === '') {
            return $default ?? (string) config("afh.content.$key.1", '');
        }

        return $value;
    }

    public static function flush(): void
    {
        static::$cache = null;
    }
}
