<?php

namespace App\Models\Concerns;

use App\Models\Redirect;
use Illuminate\Support\Str;

/**
 * Generates a unique slug and keeps old URLs alive with automatic 301 redirects
 * whenever the slug of an already-public record changes.
 */
trait HasUniqueSlug
{
    public static function bootHasUniqueSlug(): void
    {
        static::saving(function ($model) {
            $source = $model->{$model->slugSource()};
            $candidate = Str::slug($model->slug ?: $source) ?: Str::lower(Str::random(8));
            $model->slug = $model->uniqueSlug(Str::limit($candidate, 120, ''));
        });

        static::updated(function ($model) {
            if (! $model->wasChanged('slug')) {
                return;
            }
            $old = $model->pathForSlug($model->getOriginal('slug'));
            $new = $model->pathForSlug($model->slug);
            Redirect::where('from_path', $new)->delete();
            Redirect::where('to_path', $old)->update(['to_path' => $new]);
            Redirect::updateOrCreate(['from_path' => $old], ['to_path' => $new, 'status_code' => 301, 'is_auto' => true]);
            Redirect::flushCache();
        });
    }

    protected function slugSource(): string
    {
        return 'title';
    }

    protected function uniqueSlug(string $base): string
    {
        $slug = $base;
        $i = 2;
        $query = fn (string $s) => static::query()
            ->when(method_exists($this, 'bootSoftDeletes'), fn ($q) => $q->withTrashed())
            ->where('slug', $s)
            ->when($this->exists, fn ($q) => $q->whereKeyNot($this->getKey()))
            ->exists();
        while ($query($slug)) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    abstract public function pathForSlug(string $slug): string;

    public function publicPath(): string
    {
        return $this->pathForSlug($this->slug);
    }

    public function publicUrl(): string
    {
        return url($this->publicPath());
    }
}
