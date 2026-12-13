<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateContentBatch;
use App\Models\Category;
use App\Models\Mockup;
use App\Models\MockupImage;
use App\Services\Media\MediaStore;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class MockupController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(Mockup::STATUSES)],
            'category' => ['nullable', 'integer'],
            'quality' => ['nullable', Rule::in(['missing_cover', 'missing_content', 'missing_seo', 'uncategorised'])],
            'sort' => ['nullable', Rule::in(['updated', 'title', 'views'])],
        ]);

        $query = Mockup::query()->with('category:id,name')
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['category'] ?? null, fn ($q, $id) => $q->whereIn('category_id', Category::find($id)?->branchIds() ?? [$id]))
            ->when($filters['quality'] ?? null, fn ($q, $quality) => match ($quality) {
                'missing_cover' => $q->whereNull('cover_path'),
                'missing_content' => $q->where(fn ($w) => $w->whereNull('content')->orWhere('content', '')),
                'missing_seo' => $q->where(fn ($w) => $w->whereNull('seo_title')->orWhereNull('seo_description')),
                'uncategorised' => $q->whereNull('category_id'),
            });

        match ($filters['sort'] ?? 'updated') {
            'title' => $query->orderBy('title'),
            'views' => $query->orderByDesc('views'),
            default => $query->latest('updated_at'),
        };

        return Inertia::render('Mockups/Index', [
            'mockups' => $query->paginate(25)->withQueryString()->through(fn (Mockup $m) => [
                'id' => $m->id, 'title' => $m->title, 'status' => $m->status, 'category' => $m->category?->name,
                'thumb' => $m->coverThumbUrl(), 'is_featured' => $m->is_featured, 'is_premium' => $m->is_premium, 'views' => $m->views,
                'completeness' => $m->completeness(), 'public_url' => $m->publicPath(), 'updated_at' => $m->updated_at?->toIso8601String(),
            ]),
            'filters' => (object) array_filter($filters, fn ($v) => $v !== null && $v !== ''),
            'categories' => $this->categoryOptions(),
            'counts' => ['all' => Mockup::count(), ...Mockup::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all()],
        ]);
    }

    public function create()
    {
        return Inertia::render('Mockups/Form', ['mockup' => null, 'categories' => $this->categoryOptions()]);
    }

    public function edit(Mockup $mockup)
    {
        $mockup->load(['images', 'tags']);

        return Inertia::render('Mockups/Form', [
            'mockup' => [
                ...$mockup->only(['id', 'category_id', 'title', 'slug', 'summary', 'content', 'dimensions', 'license', 'status', 'is_featured',
                    'is_premium', 'cover_alt', 'cover_width', 'cover_height', 'cover_bytes', 'seo_title', 'seo_description', 'focus_keyword', 'noindex', 'views', 'source']),
                'file_formats' => $mockup->file_formats ?? [],
                'specs' => collect($mockup->specs ?? [])->map(fn ($value, $label) => ['label' => (string) $label, 'value' => (string) $value])->values(),
                'tags' => $mockup->tags->pluck('name'),
                'cover_url' => $mockup->coverUrl(),
                'images' => $mockup->images->map(fn (MockupImage $i) => ['id' => $i->id, 'url' => $i->url(), 'thumb' => $i->thumbUrl(), 'alt' => $i->alt]),
                'public_url' => $mockup->publicPath(),
                'completeness' => $mockup->completeness(),
                'published_at' => $mockup->published_at?->toIso8601String(),
            ],
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function store(Request $request, MediaStore $media)
    {
        $mockup = new Mockup(['source' => 'manual']);
        $this->persist($request, $mockup, $media);

        return redirect()->route('admin.mockups.edit', $mockup)->with('success', 'Mockup created.');
    }

    public function update(Request $request, Mockup $mockup, MediaStore $media)
    {
        $this->persist($request, $mockup, $media);

        return back()->with('success', 'Mockup saved.');
    }

    public function destroy(Mockup $mockup)
    {
        $mockup->delete();

        return redirect()->route('admin.mockups.index')->with('success', 'Mockup moved to the bin.');
    }

    public function bulk(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['publish', 'draft', 'feature', 'unfeature', 'delete', 'generate'])],
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer'],
        ]);
        $mockups = Mockup::whereKey($data['ids'])->get();

        if ($data['action'] === 'generate') {
            $ids = $mockups->take(config('content.bulk_limit'))->pluck('id')->all();
            GenerateContentBatch::dispatchAfterResponse($ids);

            return back()->with('success', 'Generating content for '.count($ids).' mockup(s) in the background. Empty fields only — existing copy is kept.');
        }

        // Saved one by one so model events (publish date, redirects) still fire.
        foreach ($mockups as $mockup) {
            match ($data['action']) {
                'publish' => $mockup->update(['status' => 'published']),
                'draft' => $mockup->update(['status' => 'draft']),
                'feature' => $mockup->update(['is_featured' => true]),
                'unfeature' => $mockup->update(['is_featured' => false]),
                'delete' => $mockup->delete(),
            };
        }

        return back()->with('success', $mockups->count().' mockup(s) updated.');
    }

    public function storeImages(Request $request, Mockup $mockup, MediaStore $media)
    {
        $request->validate([
            'images' => ['required', 'array', 'max:8'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);
        if ($mockup->images()->count() + count($request->file('images')) > 12) {
            return back()->with('error', 'A mockup can have at most 12 gallery images.');
        }

        $order = (int) $mockup->images()->max('sort_order');
        foreach ($request->file('images') as $file) {
            $mockup->images()->create([...$media->storeUpload($file, 'mockups/'.date('Y/m'), $mockup->slug), 'sort_order' => ++$order]);
        }

        return back()->with('success', 'Gallery updated.');
    }

    public function updateImage(Request $request, Mockup $mockup, MockupImage $image)
    {
        abort_unless($image->mockup_id === $mockup->id, 404);
        $image->update($request->validate(['alt' => ['nullable', 'string', 'max:200']]));

        return back();
    }

    public function destroyImage(Mockup $mockup, MockupImage $image)
    {
        abort_unless($image->mockup_id === $mockup->id, 404);
        $image->delete();

        return back()->with('success', 'Image removed.');
    }

    private function persist(Request $request, Mockup $mockup, MediaStore $media): void
    {
        $data = $request->validate([
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'title' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('mockups', 'slug')->ignore($mockup->id)],
            'summary' => ['nullable', 'string', 'max:400'],
            'content' => ['nullable', 'string', 'max:60000'],
            'dimensions' => ['nullable', 'string', 'max:80'],
            'license' => ['nullable', 'string', 'max:80'],
            'status' => ['required', Rule::in(Mockup::STATUSES)],
            'is_featured' => ['boolean'],
            'is_premium' => ['boolean'],
            'cover_alt' => ['nullable', 'string', 'max:200'],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'focus_keyword' => ['nullable', 'string', 'max:120'],
            'noindex' => ['boolean'],
            'file_formats' => ['nullable', 'array', 'max:12'],
            'file_formats.*' => ['string', 'max:20'],
            'tags' => ['nullable', 'array', 'max:15'],
            'tags.*' => ['string', 'max:80'],
            'specs' => ['nullable', 'array', 'max:20'],
            'specs.*.label' => ['required', 'string', 'max:60'],
            'specs.*.value' => ['required', 'string', 'max:160'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'remove_cover' => ['boolean'],
        ]);

        if ($request->boolean('remove_cover') || $request->hasFile('cover')) {
            $media->delete($mockup->cover_path);
            $mockup->fill(['cover_path' => null, 'cover_width' => null, 'cover_height' => null, 'cover_bytes' => null]);
        }
        if ($request->hasFile('cover')) {
            $stored = $media->storeUpload($request->file('cover'), 'mockups/'.date('Y/m'), $data['slug'] ?? $data['title']);
            $mockup->fill(['cover_path' => $stored['path'], 'cover_width' => $stored['width'], 'cover_height' => $stored['height'], 'cover_bytes' => $stored['bytes']]);
        }

        $mockup->fill([
            ...collect($data)->except(['cover', 'remove_cover', 'tags', 'specs'])->all(),
            'specs' => collect($data['specs'] ?? [])->mapWithKeys(fn ($s) => [$s['label'] => $s['value']])->all() ?: null,
            'file_formats' => array_values($data['file_formats'] ?? []) ?: null,
        ])->save();

        $mockup->syncTagNames($data['tags'] ?? []);
    }

    private function categoryOptions(): array
    {
        $all = Category::orderBy('sort_order')->orderBy('name')->get(['id', 'parent_id', 'name'])->groupBy(fn ($c) => $c->parent_id ?? 0);
        $options = [];
        $walk = function (int $parent, int $depth) use (&$walk, &$options, $all) {
            foreach ($all->get($parent, []) as $c) {
                $options[] = ['id' => $c->id, 'label' => str_repeat('— ', $depth).$c->name];
                $walk($c->id, $depth + 1);
            }
        };
        $walk(0, 0);

        return $options;
    }
}
