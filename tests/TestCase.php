<?php

namespace Tests;

use App\Models\Category;
use App\Models\Mockup;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    protected function user(string $role = 'admin', bool $active = true): User
    {
        $user = User::factory()->make();
        $user->role = $role;
        $user->is_active = $active;
        $user->save();

        return $user;
    }

    protected function category(array $attributes = []): Category
    {
        return Category::create(['name' => 'Mailer Boxes', 'description' => 'Corrugated mailer box mockups for e-commerce brands.', 'is_published' => true, ...$attributes]);
    }

    protected function mockup(array $attributes = []): Mockup
    {
        return Mockup::create([
            'title' => 'Kraft Mailer Box Mockup', 'summary' => 'A kraft mailer box photographed front on.', 'status' => 'published',
            'published_at' => now(), 'focus_keyword' => 'kraft mailer box mockup', ...$attributes,
        ]);
    }
}
