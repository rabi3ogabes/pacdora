<?php

namespace Tests\Feature;

use App\Models\SeoAudit;
use App\Services\Seo\IssueCatalog;
use App\Services\Seo\PageAnalyzer;
use App\Services\Seo\SiteAuditor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoAuditTest extends TestCase
{
    use RefreshDatabase;

    private function codes(string $html, array $ctx = []): array
    {
        $result = app(PageAnalyzer::class)->analyze($html, ['status' => 200, 'path' => '/mockup/x', 'type' => 'mockup', 'ms' => 20, ...$ctx]);

        return array_column($result['issues'], 'code');
    }

    public function test_analyzer_flags_missing_essentials(): void
    {
        $codes = $this->codes('<html><head></head><body><p>Short.</p><img src="/a.jpg"></body></html>');

        foreach (['title_missing', 'description_missing', 'h1_missing', 'canonical_missing', 'thin_content'] as $expected) {
            $this->assertContains($expected, $codes);
        }
        $this->assertContains('http_error', $this->codes('', ['status' => 500]));
    }

    public function test_analyzer_passes_a_well_formed_page(): void
    {
        $body = str_repeat('Kraft mailer box mockup copy for designers presenting packaging. ', 60);
        $html = '<html lang="en"><head><title>Kraft Mailer Box Mockup – Front View | Maquette</title>'
            .'<meta name="description" content="'.str_repeat('Present your packaging artwork on a kraft mailer box mockup. ', 2).'Studio lit and ready.">'
            .'<link rel="canonical" href="http://localhost/mockup/x"><meta property="og:title" content="t"><meta property="og:description" content="d"><meta property="og:image" content="http://localhost/i.webp">'
            .'<script type="application/ld+json">{"@context":"https://schema.org","@type":"CreativeWork"}</script></head>'
            .'<body><main><h1>Kraft Mailer Box Mockup</h1><h2>Details</h2><p>'.$body.'<a href="/mockups">a</a> <a href="/mockups/boxes">b</a> <a href="/mockup/y">c</a></p></main></body></html>';

        $codes = $this->codes($html, ['focus_keyword' => 'kraft mailer box mockup']);

        $this->assertSame([], array_values(array_filter($codes, fn ($c) => IssueCatalog::ISSUES[$c][0] === 'critical')));
        $this->assertNotContains('thin_content', $codes);
        $this->assertNotContains('keyword_not_in_title', $codes);
    }

    public function test_score_drops_with_severity(): void
    {
        $this->assertSame(100, IssueCatalog::score([]));
        $this->assertLessThan(IssueCatalog::score([IssueCatalog::make('title_short')]), IssueCatalog::score([IssueCatalog::make('title_missing')]));
    }

    public function test_full_audit_crawls_every_public_page_and_finds_planted_problems(): void
    {
        $category = $this->category();
        $good = $this->mockup(['category_id' => $category->id]);
        $bad = $this->mockup(['title' => 'Tin', 'summary' => null, 'focus_keyword' => null, 'content' => 'See [this](/mockup/does-not-exist).', 'category_id' => $category->id]);
        $this->mockup(['title' => 'Draft Only', 'status' => 'draft', 'published_at' => null]);

        $audit = app(SiteAuditor::class)->run(SeoAudit::create(['status' => 'pending']));

        $this->assertSame('completed', $audit->status);
        $paths = $audit->reports()->pluck('path')->all();
        foreach (['/', '/mockups', $category->publicPath(), $good->publicPath(), $bad->publicPath()] as $path) {
            $this->assertContains($path, $paths);
        }
        $this->assertNotContains('/mockup/draft-only', $paths);

        $report = $audit->reports()->where('path', $bad->publicPath())->firstOrFail();
        $codes = array_column($report->issues, 'code');
        $this->assertContains('broken_links', $codes);
        $this->assertContains('thin_content', $codes);
        $this->assertLessThan(100, $report->score);
        $this->assertGreaterThan(0, $audit->critical_count);

        // The audit must not leak its in-process requests into the caller's session/auth state.
        $this->assertGuest();
    }

    public function test_recheck_reflects_a_fix(): void
    {
        $mockup = $this->mockup(['content' => 'See [this](/mockup/does-not-exist).']);
        $audit = app(SiteAuditor::class)->run(SeoAudit::create(['status' => 'pending']));
        $report = $audit->reports()->where('path', $mockup->publicPath())->firstOrFail();
        $this->assertContains('broken_links', array_column($report->issues, 'code'));

        // Re-checking without a fix must keep reporting the problem.
        $still = app(SiteAuditor::class)->recheck($report);
        $this->assertContains('broken_links', array_column($still->issues, 'code'));

        $mockup->update(['content' => 'Browse [all mockups](/mockups).']);
        $admin = $this->user();
        $this->actingAs($admin)->post("/admin/seo/reports/{$still->id}/recheck")->assertRedirect();

        $fresh = $audit->reports()->where('path', $mockup->publicPath())->firstOrFail();
        $this->assertNotContains('broken_links', array_column($fresh->issues, 'code'));
        $this->assertAuthenticatedAs($admin);
    }
}
