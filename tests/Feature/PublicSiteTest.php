<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Redirect;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_pages_render_with_seo_essentials(): void
    {
        $category = $this->category();
        $mockup = $this->mockup(['category_id' => $category->id]);

        foreach (['/', '/mockups', $category->publicPath(), $mockup->publicPath(), '/search?q=kraft'] as $path) {
            $response = $this->get($path)->assertOk();
            $html = $response->getContent();
            $this->assertMatchesRegularExpression('/<title>[^<]{10,}<\/title>/', $html, "title on {$path}");
            $this->assertSame(1, substr_count($html, '<h1'), "exactly one h1 on {$path}");
            $this->assertStringContainsString('rel="canonical"', $html, "canonical on {$path}");
            $this->assertStringContainsString('application/ld+json', $html, "structured data on {$path}");
        }
    }

    public function test_mockup_page_exposes_meta_description_open_graph_and_breadcrumbs(): void
    {
        $mockup = $this->mockup(['category_id' => $this->category()->id, 'seo_description' => 'A unique description for the kraft mailer box mockup page.']);

        $this->get($mockup->publicPath())
            ->assertSee('<meta name="description" content="A unique description for the kraft mailer box mockup page.">', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('BreadcrumbList', false);
    }

    public function test_unpublished_content_is_not_public(): void
    {
        $draft = $this->mockup(['title' => 'Hidden Draft Mockup', 'status' => 'draft', 'published_at' => null]);
        $hidden = $this->category(['name' => 'Hidden', 'is_published' => false]);

        $this->get($draft->publicPath())->assertNotFound();
        $this->get($hidden->publicPath())->assertNotFound();
        $this->get('/sitemap-mockups-1.xml')->assertOk()->assertDontSee($draft->slug);
    }

    public function test_search_results_and_noindex_mockups_are_not_indexable(): void
    {
        $mockup = $this->mockup(['noindex' => true]);

        $this->get('/search?q=box')->assertSee('noindex', false);
        $this->get($mockup->publicPath())->assertSee('noindex', false);
        $this->get('/sitemap-mockups-1.xml')->assertDontSee($mockup->slug);
    }

    public function test_sitemap_and_robots_are_served(): void
    {
        $mockup = $this->mockup();

        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->assertSee('sitemap-mockups-1.xml');
        $this->get('/sitemap-mockups-1.xml')->assertOk()->assertSee($mockup->slug);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:')->assertSee('Disallow: /admin');
    }

    public function test_disabling_indexing_blocks_crawlers_site_wide(): void
    {
        Settings::put(['indexing_enabled' => false]);

        $this->get('/robots.txt')->assertSee('Disallow: /');
        $this->get('/')->assertSee('noindex', false);
    }

    public function test_renaming_a_slug_leaves_a_permanent_redirect(): void
    {
        $mockup = $this->mockup();
        $old = $mockup->publicPath();
        $mockup->update(['slug' => 'renamed-mailer-box']);

        $this->get($old)->assertStatus(301)->assertRedirect('/mockup/renamed-mailer-box');
        $this->assertSame(1, Redirect::where('from_path', $old)->value('hits'));
    }

    public function test_static_pages_render_markdown_without_raw_html(): void
    {
        Page::create(['title' => 'About', 'slug' => 'about', 'content' => "## Who we are\n\nHello <script>alert(1)</script> world.", 'is_published' => true]);

        $this->get('/about')->assertOk()->assertSee('<h2', false)->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options');
    }

    public function test_unknown_urls_return_404(): void
    {
        $this->get('/nothing-here')->assertNotFound();
        $this->get('/mockup/nope')->assertNotFound();
    }
}
