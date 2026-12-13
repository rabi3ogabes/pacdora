<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ImportRun;
use App\Models\Mockup;
use App\Services\Import\ImportParser;
use App\Services\Import\MockupImporter;
use App\Services\Import\SafeHttp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use RefreshDatabase;

    private const CSV = "sku,name,category,tags,status\nA-1,Rigid Gift Box Mockup,Boxes > Gift Boxes,gift|rigid,published\nA-2,,Boxes,,draft\nA-3,Spout Pouch Mockup,Pouches,pouch,draft\n";

    public function test_parser_maps_aliases_and_splits_lists(): void
    {
        $rows = app(ImportParser::class)->parse(self::CSV, 'csv');

        $this->assertCount(3, $rows);
        $this->assertSame('A-1', $rows[0]['external_ref']);
        $this->assertSame('Rigid Gift Box Mockup', $rows[0]['title']);
        $this->assertSame(['gift', 'rigid'], $rows[0]['tags']);

        $json = app(ImportParser::class)->parse(json_encode(['mockups' => [['title' => 'Jar Mockup', 'tags' => ['glass']]]]), 'json');
        $this->assertSame('Jar Mockup', $json[0]['title']);
    }

    public function test_import_creates_nested_categories_and_is_idempotent(): void
    {
        $rows = app(ImportParser::class)->parse(self::CSV, 'csv');
        $options = ['update_existing' => true, 'download_images' => false, 'default_status' => 'draft'];

        $run = app(MockupImporter::class)->run(ImportRun::create(['source' => 'csv', 'label' => 't', 'status' => 'pending', 'options' => $options]), $rows);

        $this->assertSame([2, 0, 1], [$run->created_count, $run->updated_count, $run->failed_count]);
        $gift = Category::where('name', 'Gift Boxes')->firstOrFail();
        $this->assertSame('Boxes', $gift->parent->name);
        $this->assertSame($gift->id, Mockup::where('external_ref', 'A-1')->value('category_id'));
        $this->assertSame('published', Mockup::where('external_ref', 'A-1')->value('status'));

        $again = app(MockupImporter::class)->run(ImportRun::create(['source' => 'csv', 'label' => 't', 'status' => 'pending', 'options' => $options]), $rows);

        $this->assertSame([0, 2], [$again->created_count, $again->updated_count]);
        $this->assertSame(2, Mockup::count());
    }

    public function test_import_requires_rights_confirmation(): void
    {
        $this->actingAs($this->user());
        $file = fn () => UploadedFile::fake()->createWithContent('mockups.csv', self::CSV);

        $this->post('/admin/imports', ['file' => $file(), 'default_status' => 'draft'])->assertSessionHasErrors('rights_confirmed');
        $this->assertSame(0, ImportRun::count());

        $this->post('/admin/imports', ['file' => $file(), 'default_status' => 'draft', 'rights_confirmed' => '1', 'update_existing' => '1', 'download_images' => '0'])
            ->assertRedirect();
        $this->assertSame('completed', ImportRun::firstOrFail()->status);
        $this->assertSame(2, Mockup::count());
    }

    public function test_preview_reports_problems_without_writing(): void
    {
        $this->actingAs($this->user('editor'));

        $preview = $this->post('/admin/imports/preview', ['file' => UploadedFile::fake()->createWithContent('mockups.csv', self::CSV)], ['Accept' => 'application/json'])
            ->assertOk()->json('preview');

        $this->assertSame([3, 2, 1], [$preview['total'], $preview['valid'], $preview['error_count']]);
        $this->assertSame(0, Mockup::count());
    }

    public function test_remote_fetches_refuse_private_and_insecure_addresses(): void
    {
        $http = app(SafeHttp::class);

        foreach (['http://example.com/a.csv', 'https://127.0.0.1/a.csv', 'https://localhost/a.csv', 'https://169.254.169.254/latest/meta-data', 'https://10.0.0.5/x', 'file:///etc/passwd'] as $url) {
            try {
                $http->validate($url);
                $this->fail("{$url} should have been rejected");
            } catch (\RuntimeException $e) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
