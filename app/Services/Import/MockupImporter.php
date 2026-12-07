<?php

namespace App\Services\Import;

use App\Models\Category;
use App\Models\ImportRun;
use App\Models\Mockup;
use App\Services\Media\MediaStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class MockupImporter
{
    public const MAX_IMAGE_BYTES = 12 * 1024 * 1024;

    private array $categoryCache = [];

    public function __construct(private MediaStore $media, private SafeHttp $http) {}

    /** Validates rows without writing anything. */
    public function preview(array $rows): array
    {
        $errors = [];
        $categories = [];
        foreach ($rows as $i => $row) {
            if ($message = $this->validate($row)) {
                $errors[] = ['row' => $i + 2, 'message' => $message];
            }
            if (! empty($row['category'])) {
                $categories[$row['category']] = true;
            }
        }
        $refs = array_filter(array_column($rows, 'external_ref'));

        return [
            'total' => count($rows),
            'valid' => count($rows) - count($errors),
            'errors' => array_slice($errors, 0, 50),
            'error_count' => count($errors),
            'categories' => array_slice(array_keys($categories), 0, 60),
            'existing' => $refs ? Mockup::withTrashed()->whereIn('external_ref', array_slice($refs, 0, 5000))->count() : 0,
            'with_images' => count(array_filter($rows, fn ($r) => ! empty($r['image_url']))),
            'sample' => array_slice($rows, 0, 5),
        ];
    }

    public function run(ImportRun $run, array $rows): ImportRun
    {
        @set_time_limit(0);
        $options = $run->options ?? [];
        $run->update(['status' => 'running', 'started_at' => now(), 'total' => count($rows)]);
        $log = [];
        $counts = ['created_count' => 0, 'updated_count' => 0, 'skipped_count' => 0, 'failed_count' => 0];

        foreach ($rows as $i => $row) {
            try {
                if ($message = $this->validate($row)) {
                    throw new \InvalidArgumentException($message);
                }
                $outcome = DB::transaction(fn () => $this->importRow($run, $row, $options));
                $counts[$outcome.'_count']++;
            } catch (\Throwable $e) {
                $counts['failed_count']++;
                if (count($log) < 200) {
                    $log[] = ['row' => $i + 2, 'title' => Str::limit((string) ($row['title'] ?? ''), 80), 'message' => Str::limit($e->getMessage(), 240)];
                }
                if (! $e instanceof \InvalidArgumentException && ! $e instanceof \RuntimeException) {
                    report($e);
                }
            }
            if ($i % 10 === 9) {
                $run->update($counts);
            }
        }

        $run->update([...$counts, 'log' => $log, 'status' => 'completed', 'finished_at' => now()]);

        return $run;
    }

    private function validate(array $row): ?string
    {
        $validator = Validator::make($row, [
            'title' => ['required', 'string', 'max:160'],
            'external_ref' => ['nullable', 'string', 'max:190'],
            'category' => ['nullable', 'string', 'max:400'],
            'summary' => ['nullable', 'string', 'max:400'],
            'content' => ['nullable', 'string', 'max:60000'],
            'image_url' => ['nullable', 'url:https', 'max:2000'],
            'gallery_urls' => ['nullable', 'array', 'max:8'],
            'gallery_urls.*' => ['url:https', 'max:2000'],
            'tags' => ['nullable', 'array', 'max:15'],
            'status' => ['nullable', 'in:draft,review,published'],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'seo_description' => ['nullable', 'string', 'max:320'],
            'focus_keyword' => ['nullable', 'string', 'max:120'],
            'image_alt' => ['nullable', 'string', 'max:200'],
            'dimensions' => ['nullable', 'string', 'max:80'],
            'license' => ['nullable', 'string', 'max:80'],
        ]);

        return $validator->fails() ? $validator->errors()->first() : null;
    }

    private function importRow(ImportRun $run, array $row, array $options): string
    {
        $ref = filled($row['external_ref'] ?? null) ? $row['external_ref'] : null;
        $mockup = $ref ? Mockup::withTrashed()->where('external_ref', $ref)->first() : null;

        if ($mockup && empty($options['update_existing'])) {
            return 'skipped';
        }
        $isNew = ! $mockup;
        $mockup ??= new Mockup(['source' => 'import', 'external_ref' => $ref]);
        if ($mockup->trashed()) {
            $mockup->restore();
        }

        $attributes = array_filter([
            'title' => $row['title'],
            'summary' => $row['summary'] ?? null,
            'content' => $row['content'] ?? null,
            'dimensions' => $row['dimensions'] ?? null,
            'license' => $row['license'] ?? null,
            'file_formats' => $row['file_formats'] ?? null,
            'seo_title' => $row['seo_title'] ?? null,
            'seo_description' => $row['seo_description'] ?? null,
            'focus_keyword' => $row['focus_keyword'] ?? null,
            'cover_alt' => $row['image_alt'] ?? null,
        ], fn ($v) => $v !== null && $v !== '' && $v !== []);

        foreach (['is_premium', 'is_featured'] as $flag) {
            if (array_key_exists($flag, $row)) {
                $attributes[$flag] = (bool) $row[$flag];
            }
        }
        if (! empty($row['category'])) {
            $attributes['category_id'] = $this->resolveCategory($row['category']);
        }
        if ($isNew) {
            $attributes['status'] = $row['status'] ?? ($options['default_status'] ?? 'draft');
            $attributes['import_run_id'] = $run->id;
        } elseif (! empty($row['status'])) {
            $attributes['status'] = $row['status'];
        }

        $mockup->fill($attributes)->save();

        if (! empty($row['tags'])) {
            $mockup->syncTagNames($row['tags']);
        }

        if (! empty($options['download_images'])) {
            if (! empty($row['image_url']) && ($isNew || blank($mockup->cover_path))) {
                $stored = $this->media->storeBinary($this->http->get($row['image_url'], self::MAX_IMAGE_BYTES), 'mockups/'.date('Y/m'), $mockup->slug);
                $mockup->update(['cover_path' => $stored['path'], 'cover_width' => $stored['width'], 'cover_height' => $stored['height'], 'cover_bytes' => $stored['bytes']]);
            }
            if ($isNew) {
                foreach (array_slice($row['gallery_urls'] ?? [], 0, 8) as $n => $url) {
                    $stored = $this->media->storeBinary($this->http->get($url, self::MAX_IMAGE_BYTES), 'mockups/'.date('Y/m'), $mockup->slug.'-'.($n + 2));
                    $mockup->images()->create([...$stored, 'sort_order' => $n, 'alt' => null]);
                }
            }
        }

        return $isNew ? 'created' : 'updated';
    }

    /** Resolves "Parent > Child" to a category id, creating missing levels as unpublished drafts. */
    private function resolveCategory(string $path): int
    {
        $key = Str::lower($path);
        if (isset($this->categoryCache[$key])) {
            return $this->categoryCache[$key];
        }

        $parentId = null;
        foreach (array_filter(array_map('trim', preg_split('/\s*(?:>|›|\/)\s*/u', $path))) as $name) {
            $name = Str::limit($name, 120, '');
            $category = Category::where('parent_id', $parentId)->whereRaw('LOWER(name) = ?', [Str::lower($name)])->first()
                ?? Category::create(['parent_id' => $parentId, 'name' => $name, 'is_published' => false, 'sort_order' => 999]);
            $parentId = $category->id;
        }

        return $this->categoryCache[$key] = (int) $parentId;
    }
}
