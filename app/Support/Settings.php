<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class Settings
{
    public const DEFAULTS = [
        'site_name' => 'Maquette',
        'site_tagline' => 'Premium packaging mockups, ready for your brand',
        'default_meta_description' => 'A curated library of professional packaging mockups — boxes, pouches, bottles, cans and more. Preview your design on photorealistic packaging in minutes.',
        'home_seo_title' => null,
        'home_headline' => 'Packaging mockups that sell the idea before the sample exists',
        'home_intro' => 'A curated, studio-grade library of packaging mockups. Browse by format, drop in your artwork and present with confidence.',
        'organization_name' => null,
        'twitter_handle' => null,
        'contact_email' => null,
        'robots_extra' => null,
        'head_scripts' => null,
        'google_site_verification' => null,
        'bing_site_verification' => null,
        'indexing_enabled' => true,
        'ai_brand_voice' => 'Confident, precise and warm. Written for brand designers and packaging professionals. No hype, no filler.',
    ];

    public static function all(): array
    {
        try {
            $stored = Cache::rememberForever('settings.all', fn () => Setting::query()->pluck('value', 'key')->all());
        } catch (\Throwable) {
            $stored = [];
        }

        return array_merge(self::DEFAULTS, array_filter($stored, fn ($v) => $v !== null && $v !== ''));
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::all()[$key] ?? $default;
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, self::DEFAULTS)) {
                continue;
            }
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('settings.all');
    }
}
