<?php

namespace App\Services\Content;

use App\Models\Category;
use App\Models\Mockup;
use App\Support\Settings;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ContentGenerator
{
    public function writer(): ContentWriter
    {
        $driver = config('content.driver', 'auto');
        $hasKey = filled(config('content.anthropic.api_key'));

        return match (true) {
            $driver === 'template', $driver === 'auto' && ! $hasKey => new TemplateWriter,
            $driver === 'anthropic' && ! $hasKey => throw new ContentGenerationException('ANTHROPIC_API_KEY is not configured.'),
            default => new AnthropicWriter(config('content.anthropic')),
        };
    }

    public function driverName(): string
    {
        try {
            return $this->writer()->name();
        } catch (ContentGenerationException) {
            return 'unconfigured';
        }
    }

    /**
     * Returns suggested field values. Nothing is saved: the editor reviews the draft first.
     *
     * @param  array  $overrides  Unsaved form values (title, category_id…) that should win over the stored record.
     */
    public function suggest(Mockup|Category $model, array $overrides = []): array
    {
        $brief = $model instanceof Mockup ? $this->mockupBrief($model, $overrides) : $this->categoryBrief($model, $overrides);
        if (blank($brief['name'])) {
            throw new InvalidArgumentException('A name is required to generate content.');
        }

        $writer = $this->writer();
        $draft = $writer->write($brief);

        return [
            'summary' => Str::limit(trim((string) ($draft['summary'] ?? '')), 400, ''),
            'content' => trim((string) ($draft['content'] ?? '')),
            'seo_title' => Str::limit(trim((string) ($draft['seo_title'] ?? '')), 120, ''),
            'seo_description' => Str::limit(trim((string) ($draft['seo_description'] ?? '')), 320, ''),
            'focus_keyword' => Str::limit(Str::lower(trim((string) ($draft['focus_keyword'] ?? ''))), 120, ''),
            'image_alt' => Str::limit(trim((string) ($draft['image_alt'] ?? '')), 200, ''),
            'tags' => collect($draft['tags'] ?? [])->map(fn ($t) => Str::lower(trim((string) $t)))->filter()->unique()->take(8)->values()->all(),
            'driver' => $writer->name(),
        ];
    }

    /** Generates and saves content, filling only what is empty unless $overwrite is set. */
    public function apply(Mockup|Category $model, bool $overwrite = false): array
    {
        $draft = $this->suggest($model);
        $map = $model instanceof Mockup
            ? ['summary' => 'summary', 'content' => 'content', 'seo_title' => 'seo_title', 'seo_description' => 'seo_description', 'focus_keyword' => 'focus_keyword', 'cover_alt' => 'image_alt']
            : ['description' => 'summary', 'content' => 'content', 'seo_title' => 'seo_title', 'seo_description' => 'seo_description', 'focus_keyword' => 'focus_keyword', 'cover_alt' => 'image_alt'];

        foreach ($map as $column => $key) {
            if (($overwrite || blank($model->{$column})) && filled($draft[$key])) {
                $model->{$column} = $draft[$key];
            }
        }
        if ($model instanceof Mockup) {
            $model->content_generated_at = now();
            if ($draft['tags'] && ($overwrite || $model->tags()->doesntExist())) {
                $model->syncTagNames($draft['tags']);
            }
        }
        $model->save();

        return $draft;
    }

    private function base(string $type, string $name): array
    {
        return [
            'type' => $type,
            'name' => trim($name),
            'site_name' => Settings::get('site_name'),
            'voice' => Settings::get('ai_brand_voice'),
        ];
    }

    private function mockupBrief(Mockup $mockup, array $o): array
    {
        $category = isset($o['category_id']) ? Category::find($o['category_id']) : $mockup->category;
        $related = Mockup::published()
            ->when($mockup->exists, fn ($q) => $q->whereKeyNot($mockup->id))
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->inRandomOrder()->limit(3)->get()
            ->map(fn (Mockup $m) => ['title' => $m->title, 'url' => $m->publicPath()]);
        if ($category) {
            $related->push(['title' => $category->name.' mockups', 'url' => $category->publicPath()]);
        }

        return [
            ...$this->base('mockup', (string) ($o['title'] ?? $mockup->title)),
            'category' => $category?->fullName(),
            'existing_summary' => $o['summary'] ?? $mockup->summary,
            'specs' => $o['specs'] ?? $mockup->specs,
            'file_formats' => $o['file_formats'] ?? $mockup->file_formats,
            'dimensions' => $o['dimensions'] ?? $mockup->dimensions,
            'license' => $o['license'] ?? $mockup->license,
            'is_premium' => $mockup->is_premium,
            'tags' => $o['tags'] ?? ($mockup->exists ? $mockup->tags->pluck('name')->all() : []),
            'related' => $related->all(),
        ];
    }

    private function categoryBrief(Category $category, array $o): array
    {
        $ids = $category->exists ? $category->branchIds() : [];

        return [
            ...$this->base('category', (string) ($o['name'] ?? $category->name)),
            'parent_category' => $category->parent?->fullName(),
            'tagline' => $o['tagline'] ?? $category->tagline,
            'existing_summary' => $o['description'] ?? $category->description,
            'mockup_count' => $ids ? Mockup::published()->whereIn('category_id', $ids)->count() : 0,
            'children' => $category->exists
                ? $category->children()->published()->get()->map(fn (Category $c) => ['title' => $c->name, 'url' => $c->publicPath()])->all()
                : [],
            'related' => $ids
                ? Mockup::published()->whereIn('category_id', $ids)->orderByDesc('is_featured')->limit(4)->get()->map(fn (Mockup $m) => ['title' => $m->title, 'url' => $m->publicPath()])->all()
                : [],
        ];
    }
}
