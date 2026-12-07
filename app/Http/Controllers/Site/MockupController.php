<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Mockup;
use App\Services\Seo\InternalRenderer;
use App\Support\Markdown;
use App\Support\SeoMeta;
use App\Support\Settings;
use Illuminate\Http\Request;

class MockupController extends Controller
{
    public function __invoke(Request $request, string $slug)
    {
        $mockup = Mockup::where('slug', $slug)->with(['category.parent.parent', 'images', 'tags'])->firstOrFail();

        // Signed-in staff may preview unpublished work; everyone else gets a 404.
        $preview = ! $mockup->isPublished();
        abort_if($preview && ! $request->user(), 404);

        if (! $preview && ! $request->hasHeader(InternalRenderer::HEADER)) {
            Mockup::withoutTimestamps(fn () => $mockup->newQuery()->whereKey($mockup->id)->increment('views'));
        }

        $trail = [['Mockups', '/mockups']];
        if ($mockup->category) {
            foreach ($mockup->category->ancestors()->push($mockup->category) as $c) {
                /** @var Category $c */
                $trail[] = [$c->name, $c->publicPath()];
            }
        }
        $trail[] = [$mockup->title, $mockup->publicPath()];

        $faqs = Markdown::faqs($mockup->content);
        $images = collect([$mockup->coverUrl()])->merge($mockup->images->map->url())->filter()->values()->all();

        $seo = SeoMeta::make($mockup->metaTitle(), $mockup->metaDescription(), $mockup->publicPath(), $preview ? 'noindex, nofollow' : $mockup->robots(), $mockup->coverUrl(), 'article')
            ->breadcrumbs($trail)
            ->schema(array_filter([
                '@type' => 'CreativeWork',
                '@id' => $mockup->publicUrl().'#mockup',
                'name' => $mockup->title,
                'headline' => $mockup->title,
                'description' => $mockup->metaDescription(),
                'url' => $mockup->publicUrl(),
                'image' => $images ?: null,
                'genre' => $mockup->category?->name,
                'keywords' => $mockup->tags->pluck('name')->implode(', ') ?: null,
                'datePublished' => $mockup->published_at?->toAtomString(),
                'dateModified' => $mockup->updated_at?->toAtomString(),
                'isAccessibleForFree' => ! $mockup->is_premium,
                'publisher' => ['@id' => url('/').'#organization'],
            ], fn ($v) => $v !== null))
            ->schema($mockup->cover_path ? array_filter([
                '@type' => 'ImageObject',
                'contentUrl' => $mockup->coverUrl(),
                'name' => $mockup->cover_alt ?: $mockup->title,
                'width' => $mockup->cover_width,
                'height' => $mockup->cover_height,
                'creditText' => Settings::get('site_name'),
            ]) : null)
            ->schema(CatalogController::faqSchema($faqs));

        $related = Mockup::published()->whereKeyNot($mockup->id)->with('category')
            ->when($mockup->category_id, fn ($q) => $q->where('category_id', $mockup->category_id))
            ->orderByDesc('is_featured')->latest('published_at')->limit(8)->get();
        if ($related->count() < 4) {
            $related = $related->merge(Mockup::published()->whereKeyNot($mockup->id)->whereNotIn('id', $related->pluck('id'))->with('category')->latest('published_at')->limit(8 - $related->count())->get());
        }

        return view('site.mockup', ['seo' => $seo, 'mockup' => $mockup, 'related' => $related, 'preview' => $preview]);
    }
}
