<?php

namespace App\Models;

use App\Models\Concerns\HasSeo;
use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Page extends Model
{
    use HasSeo, HasUniqueSlug;

    public const RESERVED = ['admin', 'mockups', 'mockup', 'tags', 'search', 'sitemap', 'storage', 'build', 'up', 'robots', 'login'];

    protected $fillable = ['title', 'slug', 'content', 'is_published', 'show_in_footer', 'seo_title', 'seo_description', 'focus_keyword', 'noindex'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'show_in_footer' => 'boolean', 'noindex' => 'boolean'];
    }

    public function pathForSlug(string $slug): string
    {
        return '/'.$slug;
    }

    protected function seoFallbackTitle(): string
    {
        return $this->title;
    }

    protected function seoFallbackDescription(): ?string
    {
        return Str::limit(strip_tags(Str::markdown((string) $this->content)), 200);
    }
}
