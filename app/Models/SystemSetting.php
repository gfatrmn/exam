<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SystemSetting extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'value'];

    /**
     * Ambil nilai setting berdasarkan key (Cached).
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::rememberForever("system_setting.{$key}", function () use ($key, $default) {
            $setting = static::where('key', $key)->first();

            return $setting && ! is_null($setting->value) ? $setting->value : $default;
        });
    }

    /**
     * Set/Update nilai setting dan bersihkan cache terkait.
     */
    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );

        Cache::forget("system_setting.{$key}");
    }
}
