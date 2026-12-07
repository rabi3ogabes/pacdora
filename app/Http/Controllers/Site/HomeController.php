<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Mockup;
use App\Support\SeoMeta;
use App\Support\Settings;

class HomeController extends Controller
{
    public function __invoke()
    {
        $categories = Category::published()->whereNull('parent_id')->orderBy('sort_order')->orderBy('name')
            ->with(['children' => fn ($q) => $q->published()])->get();

        // One representative cover and a live count per top-level category.
        $categories->each(function (Category $category) {
            $ids = [$category->id, ...$category->children->pluck('id')];
            $category->setAttribute('mockup_count', Mockup::published()->whereIn('category_id', $ids)->count());
            $category->setRelation('sample', Mockup::published()->whereIn('category_id', $ids)->whereNotNull('cover_path')
                ->orderByDesc('is_featured')->latest('published_at')->first());
        });

        $seo = SeoMeta::make(
            Settings::get('home_seo_title') ?: Settings::get('site_name').' – '.Settings::get('site_tagline'),
            Settings::get('default_meta_description'),
            '/',
        );

        return view('site.home', [
            'seo' => $seo,
            'categories' => $categories,
            'featured' => Mockup::published()->where('is_featured', true)->with('category')->latest('published_at')->limit(8)->get(),
            'latest' => Mockup::published()->with('category')->latest('published_at')->limit(12)->get(),
            'total' => Mockup::published()->count(),
        ]);
    }
}
