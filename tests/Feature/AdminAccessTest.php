<?php

namespace Tests\Feature;

use App\Models\Mockup;
use App\Models\Redirect;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        foreach (['/admin', '/admin/mockups', '/admin/seo', '/admin/settings', '/admin/imports'] as $path) {
            $this->get($path)->assertRedirect('/admin/login');
        }
        $this->post('/admin/mockups', ['title' => 'x'])->assertRedirect('/admin/login');
    }

    public function test_login_requires_valid_credentials_and_an_active_account(): void
    {
        $user = $this->user();
        $inactive = $this->user('editor', false);

        $this->post('/admin/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/admin/login', ['email' => $inactive->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/admin/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
    }

    public function test_every_admin_screen_loads(): void
    {
        $this->mockup(['category_id' => $this->category()->id]);
        $this->actingAs($this->user());

        foreach (['/admin', '/admin/mockups', '/admin/mockups/create', '/admin/categories', '/admin/categories/create', '/admin/pages', '/admin/pages/create',
            '/admin/imports', '/admin/seo', '/admin/seo/pages', '/admin/seo/images', '/admin/redirects', '/admin/settings', '/admin/users'] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_editors_cannot_reach_settings_or_users(): void
    {
        $this->actingAs($this->user('editor'));

        $this->get('/admin/mockups')->assertOk();
        $this->get('/admin/settings')->assertForbidden();
        $this->get('/admin/users')->assertForbidden();
        $this->post('/admin/users', ['name' => 'X', 'email' => 'x@example.com', 'role' => 'admin', 'password' => 'long-enough-pass'])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = User::create(['name' => 'Eve', 'email' => 'eve@example.com', 'password' => 'secret-secret', 'role' => 'admin']);

        $this->assertNotSame('admin', $user->fresh()->role);
    }

    public function test_the_last_active_admin_cannot_be_demoted(): void
    {
        $admin = $this->user();
        $this->actingAs($admin)->put("/admin/users/{$admin->id}", ['name' => $admin->name, 'email' => $admin->email, 'role' => 'editor', 'is_active' => true]);

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_mockup_can_be_created_and_validated(): void
    {
        $this->actingAs($this->user('editor'));

        $this->post('/admin/mockups', ['title' => ''])->assertSessionHasErrors('title');
        $this->post('/admin/mockups', ['title' => 'Tin Can Mockup', 'status' => 'published', 'tags' => ['Tin', 'food'], 'specs' => [['label' => 'Finish', 'value' => 'Gloss']]])
            ->assertRedirect();

        $mockup = Mockup::where('title', 'Tin Can Mockup')->firstOrFail();
        $this->assertSame('tin-can-mockup', $mockup->slug);
        $this->assertNotNull($mockup->published_at);
        $this->assertEqualsCanonicalizing(['tin', 'food'], $mockup->tags->pluck('name')->map(fn ($n) => strtolower($n))->all());
        $this->get($mockup->publicPath())->assertOk();
    }

    public function test_redirects_must_stay_on_this_site(): void
    {
        $this->actingAs($this->user());

        $this->post('/admin/redirects', ['from_path' => '/old', 'to_path' => 'https://evil.example', 'status_code' => 301])->assertSessionHasErrors('to_path');
        $this->post('/admin/redirects', ['from_path' => '/old', 'to_path' => '//evil.example', 'status_code' => 301])->assertSessionHasErrors('to_path');
        $this->post('/admin/redirects', ['from_path' => '/admin/login', 'to_path' => '/mockups', 'status_code' => 301])->assertSessionHasErrors('from_path');
        $this->post('/admin/redirects', ['from_path' => '/old', 'to_path' => '/mockups', 'status_code' => 301])->assertSessionHasNoErrors();

        $this->assertSame(1, Redirect::count());
        $this->get('/old')->assertStatus(301)->assertRedirect('/mockups');
    }

    public function test_content_assistant_returns_a_draft_without_saving(): void
    {
        config(['content.driver' => 'template']);
        $mockup = $this->mockup(['summary' => null, 'content' => null]);

        $draft = $this->actingAs($this->user('editor'))->postJson('/admin/content/mockup', ['id' => $mockup->id, 'title' => $mockup->title])
            ->assertOk()->json('draft');

        $this->assertNotEmpty($draft['content']);
        $this->assertNotEmpty($draft['seo_title']);
        $this->assertLessThanOrEqual(320, mb_strlen($draft['seo_description']));
        $this->assertNull($mockup->fresh()->content);
    }
}
