<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Mockup;
use App\Models\Tag;
use App\Support\Markdown;
use App\Support\SeoMeta;
use App\Support\Settings;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    private const PER_PAGE = 24;

    public function index(Request $request)
    {
        $mockups = $this->listing($request, Mockup::published());
        $seo = SeoMeta::make('All Packaging Mockups | '.Settings::get('site_name'), 'Browse every packaging mockup in the library — boxes, pouches, bottles, cans, tubes, labels and more.', '/mockups')
            ->breadcrumbs([['Mockups', '/mockups']])
            ->paginate($mockups)
            ->schema($this->itemList($mockups));

        return view('site.listing', [
            'seo' => $seo, 'mockups' => $mockups, 'heading' => 'All mockups',
            'intro' => 'Every mockup in the library, newest first. Filter by format from the collections below.',
            'categories' => Category::published()->whereNull('parent_id')->orderBy('sort_order')->get(),
        ]);
    }

    public function category(Request $request, string $slug)
    {
        $category = Category::published()->where('slug', $slug)->with(['parent.parent', 'children' => fn ($q) => $q->published()])->firstOrFail();
        $mockups = $this->listing($request, Mockup::published()->whereIn('category_id', $category->branchIds()));

        $trail = $category->ancestors()->map(fn (Category $c) => [$c->name, $c->publicPath()])->all();
        $trail[] = [$category->name, $category->publicPath()];
        $faqs = Markdown::faqs($category->content);

        $seo = SeoMeta::make($category->metaTitle(), $category->metaDescription(), $category->publicPath(), $category->robots(), $category->coverUrl() ?: $mockups->first()?->coverUrl())
            ->breadcrumbs([['Mockups', '/mockups'], ...$trail])
            ->paginate($mockups)
            ->schema(['@type' => 'CollectionPage', 'name' => $category->name.' Mockups', 'description' => $category->metaDescription(), 'url' => $category->publicUrl()])
            ->schema($this->itemList($mockups))
            ->schema($this->faqSchema($faqs));

        return view('site.category', [
            'seo' => $seo, 'category' => $category, 'mockups' => $mockups,
            'siblings' => $category->parent_id ? Category::published()->where('parent_id', $category->parent_id)->whereKeyNot($category->id)->orderBy('sort_order')->get() : collect(),
        ]);
    }

    public function tag(Request $request, string $slug)
    {
        $tag = Tag::where('slug', $slug)->firstOrFail();
        $mockups = $this->listing($request, Mockup::published()->whereHas('tags', fn ($q) => $q->whereKey($tag->id)));
        abort_if($mockups->total() === 0, 404);

        $title = ucfirst($tag->name).' Mockups';
        $seo = SeoMeta::make($title.' | '.Settings::get('site_name'), "Browse {$mockups->total()} packaging mockups tagged “{$tag->name}”. Preview your artwork on realistic packaging and export presentation-ready images.", $tag->publicPath(),
            // Very small tag pages add little value to the index.
            $mockups->total() < 3 ? 'noindex, follow' : null)
            ->breadcrumbs([['Mockups', '/mockups'], [$title, $tag->publicPath()]])
            ->paginate($mockups)
            ->schema($this->itemList($mockups));

        return view('site.listing', ['seo' => $seo, 'mockups' => $mockups, 'heading' => $title, 'intro' => "Mockups tagged “{$tag->name}”.", 'categories' => collect()]);
    }

    public function search(Request $request)
    {
        $term = mb_substr(trim((string) $request->query('q', '')), 0, 80);
        $mockups = $term === ''
            ? Mockup::published()->whereRaw('1 = 0')->paginate(self::PER_PAGE)
            : $this->listing($request, Mockup::published()->search($term));

        $seo = SeoMeta::make('Search mockups | '.Settings::get('site_name'), 'Search the mockup library.', '/search', 'noindex, follow');

        return view('site.search', ['seo' => $seo, 'mockups' => $mockups, 'term' => $term]);
    }

    private function listing(Request $request, $query)
    {
        $sort = $request->query('sort') === 'popular' ? 'popular' : 'newest';

        return $query->with('category')
            ->when($sort === 'popular', fn ($q) => $q->orderByDesc('views'))
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(self::PER_PAGE)
            ->appends($request->only(['q']) + ($sort === 'popular' ? ['sort' => 'popular'] : []));
    }

    private function itemList($mockups): ?array
    {
        if ($mockups->isEmpty()) {
            return null;
        }

        return [
            '@type' => 'ItemList',
            'numberOfItems' => $mockups->total(),
            'itemListElement' => $mockups->values()->map(fn (Mockup $m, $i) => [
                '@type' => 'ListItem', 'position' => $mockups->firstItem() + $i, 'url' => $m->publicUrl(), 'name' => $m->title,
            ])->all(),
        ];
    }

    public static function faqSchema(array $faqs): ?array
    {
        return $faqs ? [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $faqs),
        ] : null;
    }
}
