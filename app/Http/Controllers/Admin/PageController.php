<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PageController extends Controller
{
    public function index()
    {
        return Inertia::render('Pages/Index', [
            'pages' => Page::orderBy('title')->get()->map(fn (Page $p) => [
                'id' => $p->id, 'title' => $p->title, 'slug' => $p->slug, 'is_published' => $p->is_published,
                'has_seo' => filled($p->seo_title) && filled($p->seo_description), 'updated_at' => $p->updated_at?->toIso8601String(),
            ]),
        ]);
    }

    public function create()
    {
        return Inertia::render('Pages/Form', ['page' => null]);
    }

    public function edit(Page $page)
    {
        return Inertia::render('Pages/Form', ['page' => [
            ...$page->only(['id', 'title', 'slug', 'content', 'is_published', 'show_in_footer', 'seo_title', 'seo_description', 'focus_keyword', 'noindex']),
            'public_url' => $page->publicPath(),
        ]]);
    }

    public function store(Request $request)
    {
        $page = new Page;
        $this->persist($request, $page);

        return redirect()->route('admin.pages.edit', $page)->with('success', 'Page created.');
    }

    public function update(Request $request, Page $page)
    {
        $this->persist($request, $page);

        return back()->with('success', 'Page saved.');
    }

    public function destroy(Page $page)
    {
        $page->delete();
        Cache::forget('site.footer_pages');

        return redirect()->route('admin.pages.index')->with('success', 'Page deleted.');
    }

    private function persist(Request $request, Page $page): void
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::notIn(Page::RESERVED), Rule::unique('pages', 'slug')->ignore($page->id)],
            'content' => ['nullable', 'string', 'max:100000'],
            'is_published' => ['boolean'],
            'show_in_footer' => ['boolean'],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'focus_keyword' => ['nullable', 'string', 'max:120'],
            'noindex' => ['boolean'],
        ], ['slug.not_in' => 'That URL is reserved by the site.']);

        $page->fill($data)->save();
        Cache::forget('site.footer_pages');
    }
}
