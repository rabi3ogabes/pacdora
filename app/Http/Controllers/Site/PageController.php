<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Support\Markdown;
use App\Support\SeoMeta;

class PageController extends Controller
{
    public function __invoke(string $slug)
    {
        $page = Page::where('slug', $slug)->where('is_published', true)->firstOrFail();

        $seo = SeoMeta::make($page->metaTitle(), $page->metaDescription(), $page->publicPath(), $page->robots())
            ->breadcrumbs([[$page->title, $page->publicPath()]])
            ->schema(['@type' => 'WebPage', 'name' => $page->title, 'url' => $page->publicUrl(), 'dateModified' => $page->updated_at?->toAtomString()])
            ->schema(CatalogController::faqSchema(Markdown::faqs($page->content)));

        return view('site.page', ['seo' => $seo, 'page' => $page]);
    }
}
