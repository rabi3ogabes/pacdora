<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Mockup;
use App\Services\Media\MediaStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class CategoryController extends Controller
{
    public function index()
    {
        $counts = Mockup::selectRaw('category_id, count(*) as total')->groupBy('category_id')->pluck('total', 'category_id');
        $all = Category::orderBy('sort_order')->orderBy('name')->get()->groupBy(fn ($c) => $c->parent_id ?? 0);

        $build = function (int $parentId) use (&$build, $all, $counts): array {
            return $all->get($parentId, collect())->map(fn (Category $c) => [
                'id' => $c->id, 'name' => $c->name, 'slug' => $c->slug, 'is_published' => $c->is_published,
                'mockups_count' => (int) ($counts[$c->id] ?? 0), 'public_url' => $c->publicPath(),
                'has_content' => filled($c->content), 'has_seo' => filled($c->seo_title) && filled($c->seo_description),
                'children' => $build($c->id),
            ])->values()->all();
        };

        return Inertia::render('Categories/Index', ['tree' => $build(0), 'total' => Category::count()]);
    }

    public function create(Request $request)
    {
        return Inertia::render('Categories/Form', [
            'category' => null,
            'parents' => $this->parentOptions(),
            'defaults' => ['parent_id' => $request->integer('parent') ?: null],
        ]);
    }

    public function edit(Category $category)
    {
        return Inertia::render('Categories/Form', [
            'category' => [
                ...$category->only(['id', 'parent_id', 'name', 'slug', 'tagline', 'description', 'content', 'cover_alt', 'is_published', 'seo_title', 'seo_description', 'focus_keyword', 'noindex']),
                'cover_url' => $category->coverUrl(),
                'public_url' => $category->publicPath(),
                'mockups_count' => $category->mockups()->count(),
            ],
            'parents' => $this->parentOptions($category),
            'defaults' => null,
        ]);
    }

    public function store(Request $request, MediaStore $media)
    {
        $category = new Category;
        $this->persist($request, $category, $media);

        return redirect()->route('admin.categories.edit', $category)->with('success', 'Category created.');
    }

    public function update(Request $request, Category $category, MediaStore $media)
    {
        $this->persist($request, $category, $media);

        return back()->with('success', 'Category saved.');
    }

    public function destroy(Category $category, MediaStore $media)
    {
        if ($category->children()->exists()) {
            return back()->with('error', 'Move or delete the sub-categories first.');
        }
        $media->delete($category->cover_path);
        $category->delete();
        $this->flush();

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted. Its mockups are now uncategorised.');
    }

    public function reorder(Request $request)
    {
        $data = $request->validate(['ids' => ['required', 'array', 'max:500'], 'ids.*' => ['integer', 'exists:categories,id']]);
        foreach ($data['ids'] as $position => $id) {
            Category::whereKey($id)->update(['sort_order' => $position]);
        }
        $this->flush();

        return back();
    }

    private function persist(Request $request, Category $category, MediaStore $media): void
    {
        $blocked = $category->exists ? $category->branchIds() : [];
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id'), Rule::notIn($blocked)],
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:140', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('categories', 'slug')->ignore($category->id)],
            'tagline' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:600'],
            'content' => ['nullable', 'string', 'max:60000'],
            'cover_alt' => ['nullable', 'string', 'max:200'],
            'is_published' => ['boolean'],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'focus_keyword' => ['nullable', 'string', 'max:120'],
            'noindex' => ['boolean'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'remove_cover' => ['boolean'],
        ], ['parent_id.not_in' => 'A category cannot be placed inside itself.']);

        if ($request->boolean('remove_cover') || $request->hasFile('cover')) {
            $media->delete($category->cover_path);
            $category->cover_path = null;
        }
        if ($request->hasFile('cover')) {
            $category->cover_path = $media->storeUpload($request->file('cover'), 'categories', $data['name'])['path'];
        }
        if (! $category->exists) {
            $category->sort_order = (int) Category::where('parent_id', $data['parent_id'] ?? null)->max('sort_order') + 1;
        }

        $category->fill(collect($data)->except(['cover', 'remove_cover'])->all())->save();
        $this->flush();
    }

    private function parentOptions(?Category $except = null): array
    {
        $blocked = $except ? $except->branchIds() : [];
        $all = Category::orderBy('sort_order')->orderBy('name')->get(['id', 'parent_id', 'name'])->groupBy(fn ($c) => $c->parent_id ?? 0);
        $options = [];
        $walk = function (int $parent, int $depth) use (&$walk, &$options, $all, $blocked) {
            foreach ($all->get($parent, []) as $c) {
                if (in_array($c->id, $blocked, true)) {
                    continue;
                }
                $options[] = ['id' => $c->id, 'label' => str_repeat('— ', $depth).$c->name];
                $walk($c->id, $depth + 1);
            }
        };
        $walk(0, 0);

        return $options;
    }

    private function flush(): void
    {
        Cache::forget('site.nav');
    }
}
