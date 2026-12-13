<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Mockup;
use App\Services\Content\ContentGenerationException;
use App\Services\Content\ContentGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Returns AI/template drafts as JSON. Nothing is saved until the editor accepts and saves the form. */
class ContentController extends Controller
{
    public function mockup(Request $request, ContentGenerator $generator): JsonResponse
    {
        $data = $request->validate([
            'id' => ['nullable', 'integer', 'exists:mockups,id'],
            'title' => ['required', 'string', 'max:160'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'summary' => ['nullable', 'string', 'max:400'],
            'dimensions' => ['nullable', 'string', 'max:80'],
            'license' => ['nullable', 'string', 'max:80'],
            'file_formats' => ['nullable', 'array', 'max:12'],
            'tags' => ['nullable', 'array', 'max:15'],
            'specs' => ['nullable', 'array', 'max:20'],
        ]);
        $mockup = isset($data['id']) ? Mockup::with(['category', 'tags'])->findOrFail($data['id']) : new Mockup;
        $data['specs'] = collect($data['specs'] ?? [])->filter(fn ($s) => filled($s['label'] ?? null))->mapWithKeys(fn ($s) => [$s['label'] => $s['value'] ?? ''])->all();

        return $this->respond(fn () => $generator->suggest($mockup, collect($data)->except('id')->all()));
    }

    public function category(Request $request, ContentGenerator $generator): JsonResponse
    {
        $data = $request->validate([
            'id' => ['nullable', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'tagline' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:600'],
        ]);
        $category = isset($data['id']) ? Category::findOrFail($data['id']) : new Category;

        return $this->respond(fn () => $generator->suggest($category, collect($data)->except('id')->all()));
    }

    private function respond(callable $work): JsonResponse
    {
        @set_time_limit(240);
        try {
            return response()->json(['draft' => $work()]);
        } catch (ContentGenerationException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
