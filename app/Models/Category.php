<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class Category extends Model
{
    use HasFactory, HasSeo, HasUniqueSlug;

    protected $fillable = [
        'parent_id', 'name', 'slug', 'tagline', 'description', 'content', 'cover_path', 'cover_alt',
        'sort_order', 'is_published', 'seo_title', 'seo_description', 'focus_keyword', 'noindex', 'external_ref',
    ];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'noindex' => 'boolean'];
    }

    protected function slugSource(): string
    {
        return 'name';
    }

    public function pathForSlug(string $slug): string
    {
        return '/mockups/'.$slug;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function mockups(): HasMany
    {
        return $this->hasMany(Mockup::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /** IDs of this category and every descendant. */
    public function branchIds(): array
    {
        $all = self::query()->get(['id', 'parent_id'])->groupBy('parent_id');
        $ids = [$this->id];
        $stack = [$this->id];
        while ($stack) {
            foreach ($all->get(array_pop($stack), []) as $child) {
                $ids[] = $child->id;
                $stack[] = $child->id;
            }
        }

        return $ids;
    }

    /** Ancestors from root down to the direct parent. */
    public function ancestors(): Collection
    {
        $chain = collect();
        $node = $this->parent;
        $guard = 0;
        while ($node && $guard++ < 10) {
            $chain->prepend($node);
            $node = $node->parent;
        }

        return $chain;
    }

    public function fullName(): string
    {
        return $this->ancestors()->pluck('name')->push($this->name)->implode(' › ');
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }

    protected function seoFallbackTitle(): string
    {
        return $this->name.' Mockups';
    }

    protected function seoFallbackDescription(): ?string
    {
        return $this->description ?: $this->tagline;
    }
}
