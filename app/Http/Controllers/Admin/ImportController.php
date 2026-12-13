<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\RunImport;
use App\Models\ImportRun;
use App\Services\Import\ImportParser;
use App\Services\Import\MockupImporter;
use App\Services\Import\SafeHttp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class ImportController extends Controller
{
    private const MAX_FEED_BYTES = 20 * 1024 * 1024;

    public function index()
    {
        return Inertia::render('Imports/Index', [
            'runs' => ImportRun::with('user:id,name')->latest('id')->paginate(15)->through(fn (ImportRun $r) => $this->present($r)),
            'fields' => ImportParser::FIELDS,
        ]);
    }

    public function show(ImportRun $import)
    {
        return Inertia::render('Imports/Show', ['run' => [...$this->present($import->load('user:id,name')), 'log' => $import->log ?? [], 'options' => $import->options ?? []]]);
    }

    public function template(string $format)
    {
        $sample = [
            'external_ref' => 'MB-0001', 'title' => 'Kraft Mailer Box Mockup', 'category' => 'Boxes & Cartons > Mailer Boxes',
            'summary' => 'Front three-quarter view of a kraft mailer box.', 'content' => '', 'tags' => 'kraft|ecommerce|shipping',
            'image_url' => 'https://assets.example.com/mockups/kraft-mailer.jpg', 'gallery_urls' => '', 'image_alt' => 'Kraft mailer box on a neutral backdrop',
            'dimensions' => '4000 × 3000 px', 'file_formats' => 'PSD|PNG', 'license' => 'Commercial', 'is_premium' => '0', 'is_featured' => '0',
            'status' => 'draft', 'seo_title' => '', 'seo_description' => '', 'focus_keyword' => 'kraft mailer box mockup',
        ];

        if ($format === 'json') {
            $sample['tags'] = explode('|', $sample['tags']);
            $sample['file_formats'] = explode('|', $sample['file_formats']);
            $sample['gallery_urls'] = [];

            return response()->json(['mockups' => [$sample]], 200, ['Content-Disposition' => 'attachment; filename="mockups-template.json"'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        $out = fopen('php://temp', 'r+');
        fputcsv($out, array_keys($sample), ',', '"', '');
        fputcsv($out, array_values($sample), ',', '"', '');
        rewind($out);

        return response(stream_get_contents($out), 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="mockups-template.csv"']);
    }

    /** Dry run: parse and validate, write nothing. */
    public function preview(Request $request, ImportParser $parser, MockupImporter $importer, SafeHttp $http)
    {
        [$contents, $format] = $this->read($request, $http);

        try {
            return response()->json(['preview' => $importer->preview($parser->parse($contents, $format))]);
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }
    }

    public function store(Request $request, ImportParser $parser, SafeHttp $http)
    {
        $request->validate([
            'rights_confirmed' => ['accepted'],
            'update_existing' => ['boolean'],
            'download_images' => ['boolean'],
            'default_status' => ['required', 'in:draft,review,published'],
        ], ['rights_confirmed.accepted' => 'Confirm that you own or are licensed to publish these assets.']);

        [$contents, $format, $label] = $this->read($request, $http);
        try {
            $total = count($parser->parse($contents, $format));
        } catch (\RuntimeException $e) {
            throw ValidationException::withMessages(['file' => $e->getMessage()]);
        }

        $path = 'imports/'.Str::uuid().'.'.$format;
        Storage::disk('local')->put($path, $contents);

        $run = ImportRun::create([
            'user_id' => $request->user()->id,
            'source' => $request->filled('feed_url') ? 'feed' : $format,
            'label' => Str::limit($label, 200, ''),
            'status' => 'pending',
            'total' => $total,
            'options' => [
                'update_existing' => $request->boolean('update_existing'),
                'download_images' => $request->boolean('download_images'),
                'default_status' => $request->input('default_status'),
                'rights_confirmed_by' => $request->user()->email,
            ],
        ]);

        RunImport::dispatchAfterResponse($run, $path, $format);

        return redirect()->route('admin.imports.show', $run)->with('success', 'Import started.');
    }

    /** @return array{0:string,1:string,2:string} contents, format, label */
    private function read(Request $request, SafeHttp $http): array
    {
        $request->validate([
            'file' => ['required_without:feed_url', 'nullable', 'file', 'max:20480', 'extensions:csv,json,txt'],
            'feed_url' => ['required_without:file', 'nullable', 'url:https', 'max:2000'],
        ]);

        if ($file = $request->file('file')) {
            $format = strtolower($file->getClientOriginalExtension()) === 'json' ? 'json' : 'csv';

            return [(string) file_get_contents($file->getRealPath()), $format, $file->getClientOriginalName()];
        }

        try {
            $contents = $http->get($request->input('feed_url'), self::MAX_FEED_BYTES, 30);
        } catch (\Throwable $e) {
            throw ValidationException::withMessages(['feed_url' => 'Could not fetch the feed: '.$e->getMessage()]);
        }
        $format = str_starts_with(ltrim($contents), '{') || str_starts_with(ltrim($contents), '[') ? 'json' : 'csv';

        return [$contents, $format, (string) parse_url($request->input('feed_url'), PHP_URL_HOST)];
    }

    private function present(ImportRun $r): array
    {
        return [
            'id' => $r->id, 'label' => $r->label, 'source' => $r->source, 'status' => $r->status, 'total' => $r->total,
            'created' => $r->created_count, 'updated' => $r->updated_count, 'skipped' => $r->skipped_count, 'failed' => $r->failed_count,
            'user' => $r->user?->name, 'created_at' => $r->created_at?->toIso8601String(), 'finished_at' => $r->finished_at?->toIso8601String(),
        ];
    }
}
