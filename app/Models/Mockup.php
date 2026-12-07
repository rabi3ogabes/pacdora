<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasUniqueSlug;
use App\Services\Media\MediaStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Mockup extends Model
{
    use HasFactory, HasSeo, HasUniqueSlug, SoftDeletes;

    public const STATUSES = ['draft', 'review', 'published'];

    protected $fillable = [
        'category_id', 'import_run_id', 'title', 'slug', 'summary', 'content', 'specs', 'file_formats', 'dimensions',
        'license', 'status', 'is_featured', 'is_premium', 'published_at', 'cover_path', 'cover_alt', 'cover_width',
        'cover_height', 'cover_bytes', 'seo_title', 'seo_description', 'focus_keyword', 'noindex', 'source',
        'external_ref', 'content_generated_at',
    ];

    protected function casts(): array
    {
        return [
            'specs' => 'array',
            'file_formats' => 'array',
            'is_featured' => 'boolean',
            'is_premium' => 'boolean',
            'noindex' => 'boolean',
            'published_at' => 'datetime',
            'content_generated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Mockup $mockup) {
            if ($mockup->status === 'published' && ! $mockup->published_at) {
                $mockup->published_at = now();
            }
        });

        static::forceDeleted(function (Mockup $mockup) {
            app(MediaStore::class)->delete($mockup->cover_path);
        });
    }

    public function pathForSlug(string $slug): string
    {
        return '/mockup/'.$slug;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(MockupImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')->where('published_at', '<=', now());
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }
        $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';

        return $query->where(fn (Builder $q) => $q
            ->where('title', 'like', $like)
            ->orWhere('summary', 'like', $like)
            ->orWhereHas('tags', fn (Builder $t) => $t->where('name', 'like', $like)));
    }

    public function isPublished(): bool
    {
        return $this->status === 'published' && $this->published_at && $this->published_at->lte(now());
    }

    public function coverUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url($this->cover_path) : null;
    }

    public function coverThumbUrl(): ?string
    {
        return $this->cover_path ? Storage::disk('public')->url(MediaStore::thumbPath($this->cover_path)) : null;
    }

    public function syncTagNames(array $names): void
    {
        $ids = collect($names)->map(fn ($n) => trim((string) $n))->filter()->unique(fn ($n) => Str::slug($n))->take(15)
            ->map(fn ($name) => Tag::firstOrCreate(['slug' => Str::slug($name)], ['name' => Str::limit($name, 80, '')])->id);
        $this->tags()->sync($ids->all());
    }

    /** 0–100 editorial completeness, used to steer the admin toward records that need work. */
    public function completeness(): int
    {
        $score = 0;
        foreach ([
            [filled($this->cover_path), 20], [filled($this->cover_alt), 10], [filled($this->summary), 10],
            [str_word_count(strip_tags((string) $this->content)) >= 250, 25], [filled($this->seo_title), 10],
            [filled($this->seo_description), 10], [filled($this->focus_keyword), 5], [filled($this->category_id), 5],
            [! empty($this->specs), 5],
        ] as [$ok, $weight]) {
            $score += $ok ? $weight : 0;
        }

        return $score;
    }

    protected function seoFallbackTitle(): string
    {
        return $this->title;
    }

    protected function seoFallbackDescription(): ?string
    {
        return $this->summary ?: Str::limit(strip_tags(Str::markdown((string) $this->content)), 200);
    }
}
