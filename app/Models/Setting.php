<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'institution_name_fr' => "Académie Arabe des Sciences Bancaires et Financières – Djibouti",
        'institution_name_ar' => 'الأكاديمية العربية للعلوم المصرفية والمالية – جيبوتي',
        'institution_name_en' => 'Arab Academy for Banking and Financial Sciences – Djibouti',
        'city' => 'Djibouti',
        'default_max_groups' => '3',
        'default_hourly_rate' => '5000',
        'currency' => 'DJF',
        'logo_path' => null,
        'signatory_name' => '',
        'signatory_title' => 'Directeur',
        'contract_prefix' => 'AABFS-DJ',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = Cache::rememberForever('settings.all', function () {
            if (! Schema::hasTable('settings')) {
                return [];
            }
            return static::query()->pluck('value', 'key')->all();
        });

        return $all[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('settings.all');
    }

    public static function institutionName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        return (string) (static::get("institution_name_{$locale}") ?: static::get('institution_name_fr'));
    }

    public static function logoUrl(): string
    {
        $path = static::get('logo_path');
        return $path ? asset($path) : asset('images/logo-placeholder.svg');
    }
}
