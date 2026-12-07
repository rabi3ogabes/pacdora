<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('editor')->after('email');
            $table->boolean('is_active')->default(true)->after('role');
            $table->timestamp('last_login_at')->nullable();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->string('tagline', 200)->nullable();
            $table->text('description')->nullable();
            $table->longText('content')->nullable();
            $table->string('cover_path')->nullable();
            $table->string('cover_alt', 200)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->string('seo_title', 120)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->string('focus_keyword', 120)->nullable();
            $table->boolean('noindex')->default(false);
            $table->string('external_ref', 190)->nullable()->unique();
            $table->timestamps();
            $table->index(['parent_id', 'sort_order']);
        });

        Schema::create('import_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 30);
            $table->string('label');
            $table->string('status', 20)->default('pending');
            $table->json('options')->nullable();
            $table->unsignedInteger('total')->default(0);
            $table->unsignedInteger('created_count')->default(0);
            $table->unsignedInteger('updated_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->json('log')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('mockups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('import_run_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title', 160);
            $table->string('slug', 180)->unique();
            $table->string('summary', 400)->nullable();
            $table->longText('content')->nullable();
            $table->json('specs')->nullable();
            $table->json('file_formats')->nullable();
            $table->string('dimensions', 80)->nullable();
            $table->string('license', 80)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_premium')->default(false);
            $table->timestamp('published_at')->nullable()->index();
            $table->string('cover_path')->nullable();
            $table->string('cover_alt', 200)->nullable();
            $table->unsignedInteger('cover_width')->nullable();
            $table->unsignedInteger('cover_height')->nullable();
            $table->unsignedInteger('cover_bytes')->nullable();
            $table->string('seo_title', 120)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->string('focus_keyword', 120)->nullable();
            $table->boolean('noindex')->default(false);
            $table->string('source', 30)->default('manual');
            $table->string('external_ref', 190)->nullable()->unique();
            $table->unsignedBigInteger('views')->default(0);
            $table->timestamp('content_generated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['category_id', 'status']);
        });

        Schema::create('mockup_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mockup_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('alt', 200)->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('bytes')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });

        Schema::create('mockup_tag', function (Blueprint $table) {
            $table->foreignId('mockup_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['mockup_id', 'tag_id']);
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->string('slug', 180)->unique();
            $table->longText('content')->nullable();
            $table->boolean('is_published')->default(true);
            $table->boolean('show_in_footer')->default(true);
            $table->string('seo_title', 120)->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->string('focus_keyword', 120)->nullable();
            $table->boolean('noindex')->default(false);
            $table->timestamps();
        });

        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_path', 400)->unique();
            $table->string('to_path', 400);
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->unsignedBigInteger('hits')->default(0);
            $table->boolean('is_auto')->default(false);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 120)->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });

        Schema::create('seo_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('pages_total')->default(0);
            $table->unsignedInteger('pages_done')->default(0);
            $table->unsignedTinyInteger('score')->nullable();
            $table->unsignedInteger('critical_count')->default(0);
            $table->unsignedInteger('warning_count')->default(0);
            $table->unsignedInteger('notice_count')->default(0);
            $table->json('summary')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('seo_page_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seo_audit_id')->constrained()->cascadeOnDelete();
            $table->string('path', 400);
            $table->string('page_type', 30)->index();
            $table->nullableMorphs('subject');
            $table->unsignedSmallInteger('status_code')->default(200);
            $table->unsignedTinyInteger('score')->default(0);
            $table->string('title', 400)->nullable();
            $table->string('meta_description', 600)->nullable();
            $table->string('h1', 400)->nullable();
            $table->unsignedInteger('word_count')->default(0);
            $table->unsignedInteger('critical_count')->default(0);
            $table->unsignedInteger('warning_count')->default(0);
            $table->unsignedInteger('notice_count')->default(0);
            $table->json('metrics')->nullable();
            $table->json('issues')->nullable();
            $table->json('images')->nullable();
            $table->timestamps();
            $table->index(['seo_audit_id', 'score']);
        });
    }

    public function down(): void
    {
        foreach (['seo_page_reports', 'seo_audits', 'settings', 'redirects', 'pages', 'mockup_tag', 'tags', 'mockup_images', 'mockups', 'import_runs', 'categories'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['role', 'is_active', 'last_login_at']));
    }
};
