<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Mockup;
use App\Models\Page;
use App\Models\Tag;
use App\Support\Settings;

class SitemapController extends Controller
{
    public function index()
    {
        $chunks = (int) max(1, ceil(Mockup::published()->where('noindex', false)->count() / config('seo.sitemap_chunk')));
        $latest = Mockup::published()->max('updated_at');

        return $this->xml(view('site.sitemap-index', ['chunks' => $chunks, 'latest' => $latest]));
    }

    public function pages()
    {
        $urls = collect([
            ['loc' => url('/'), 'lastmod' => Mockup::published()->max('updated_at'), 'priority' => '1.0'],
            ['loc' => url('/mockups'), 'lastmod' => Mockup::published()->max('updated_at'), 'priority' => '0.9'],
        ]);
        Category::published()->where('noindex', false)->get()->each(fn (Category $c) => $urls->push(['loc' => $c->publicUrl(), 'lastmod' => $c->updated_at, 'priority' => $c->parent_id ? '0.7' : '0.8']));
        Page::where('is_published', true)->where('noindex', false)->get()->each(fn (Page $p) => $urls->push(['loc' => $p->publicUrl(), 'lastmod' => $p->updated_at, 'priority' => '0.4']));
        Tag::withCount(['mockups' => fn ($q) => $q->published()])->get()->where('mockups_count', '>=', 3)
            ->each(fn (Tag $t) => $urls->push(['loc' => url($t->publicPath()), 'lastmod' => null, 'priority' => '0.3']));

        return $this->xml(view('site.sitemap', ['urls' => $urls]));
    }

    public function mockups(int $page)
    {
        $size = config('seo.sitemap_chunk');
        $mockups = Mockup::published()->where('noindex', false)->orderBy('id')->skip(($page - 1) * $size)->take($size)
            ->get(['id', 'slug', 'title', 'cover_path', 'cover_alt', 'updated_at']);
        abort_if($mockups->isEmpty() && $page > 1, 404);

        $urls = $mockups->map(fn (Mockup $m) => [
            'loc' => $m->publicUrl(), 'lastmod' => $m->updated_at, 'priority' => '0.6',
            'image' => $m->coverUrl(), 'image_title' => $m->cover_alt ?: $m->title,
        ]);

        return $this->xml(view('site.sitemap', ['urls' => $urls]));
    }

    public function robots()
    {
        $lines = Settings::get('indexing_enabled')
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /search', 'Allow: /']
            : ['User-agent: *', 'Disallow: /'];
        if ($extra = trim((string) Settings::get('robots_extra'))) {
            $lines[] = '';
            $lines[] = $extra;
        }
        $lines[] = '';
        $lines[] = 'Sitemap: '.url('/sitemap.xml');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function xml($view)
    {
        return response($view->render(), 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }
}
