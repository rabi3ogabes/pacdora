<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Redirect extends Model
{
    protected $fillable = ['from_path', 'to_path', 'status_code', 'is_auto'];

    protected function casts(): array
    {
        return ['is_auto' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::flushCache());
        static::deleted(fn () => static::flushCache());
    }

    public static function normalize(string $path): string
    {
        $path = '/'.trim(parse_url($path, PHP_URL_PATH) ?: '/', '/');

        return strtolower($path);
    }

    /** @return array<string, array{0:string,1:int,2:int}> */
    public static function map(): array
    {
        return Cache::rememberForever('redirects.map', fn () => static::query()
            ->get(['id', 'from_path', 'to_path', 'status_code'])
            ->mapWithKeys(fn ($r) => [$r->from_path => [$r->to_path, $r->status_code, $r->id]])
            ->all());
    }

    public static function flushCache(): void
    {
        Cache::forget('redirects.map');
    }
}
