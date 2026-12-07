<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Site;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Page;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(HandleInertiaRequests::class)->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [Admin\AuthController::class, 'create'])->name('login');
        Route::post('login', [Admin\AuthController::class, 'store'])->middleware('throttle:10,1');
    });

    Route::middleware('auth')->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'destroy'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::put('account', [Admin\AuthController::class, 'updateAccount'])->name('account.update');

        Route::post('categories/reorder', [Admin\CategoryController::class, 'reorder'])->name('categories.reorder');
        Route::resource('categories', Admin\CategoryController::class)->except('show');

        Route::post('mockups/bulk', [Admin\MockupController::class, 'bulk'])->name('mockups.bulk');
        Route::post('mockups/{mockup}/images', [Admin\MockupController::class, 'storeImages'])->name('mockups.images.store');
        Route::put('mockups/{mockup}/images/{image}', [Admin\MockupController::class, 'updateImage'])->name('mockups.images.update');
        Route::delete('mockups/{mockup}/images/{image}', [Admin\MockupController::class, 'destroyImage'])->name('mockups.images.destroy');
        Route::resource('mockups', Admin\MockupController::class)->except('show');

        Route::resource('pages', Admin\PageController::class)->except('show');

        Route::middleware('throttle:30,1')->group(function () {
            Route::post('content/mockup', [Admin\ContentController::class, 'mockup'])->name('content.mockup');
            Route::post('content/category', [Admin\ContentController::class, 'category'])->name('content.category');
        });

        Route::get('imports', [Admin\ImportController::class, 'index'])->name('imports.index');
        Route::get('imports/template/{format}', [Admin\ImportController::class, 'template'])->whereIn('format', ['csv', 'json'])->name('imports.template');
        Route::post('imports/preview', [Admin\ImportController::class, 'preview'])->name('imports.preview');
        Route::post('imports', [Admin\ImportController::class, 'store'])->name('imports.store');
        Route::get('imports/{import}', [Admin\ImportController::class, 'show'])->name('imports.show');

        Route::get('seo', [Admin\SeoController::class, 'index'])->name('seo.index');
        Route::post('seo/audits', [Admin\SeoController::class, 'run'])->middleware('throttle:6,1')->name('seo.run');
        Route::get('seo/status', [Admin\SeoController::class, 'status'])->name('seo.status');
        Route::get('seo/pages', [Admin\SeoController::class, 'pages'])->name('seo.pages');
        Route::get('seo/images', [Admin\SeoController::class, 'images'])->name('seo.images');
        Route::get('seo/reports/{report}', [Admin\SeoController::class, 'show'])->name('seo.show');
        Route::post('seo/reports/{report}/recheck', [Admin\SeoController::class, 'recheck'])->middleware('throttle:30,1')->name('seo.recheck');

        Route::get('redirects', [Admin\RedirectController::class, 'index'])->name('redirects.index');
        Route::post('redirects', [Admin\RedirectController::class, 'store'])->name('redirects.store');
        Route::delete('redirects/{redirect}', [Admin\RedirectController::class, 'destroy'])->name('redirects.destroy');

        Route::middleware('admin')->group(function () {
            Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
            Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
            Route::resource('users', Admin\UserController::class)->only(['index', 'store', 'update', 'destroy']);
        });
    });
});

/*
|--------------------------------------------------------------------------
| Public site
|--------------------------------------------------------------------------
*/
Route::get('robots.txt', [Site\SitemapController::class, 'robots']);
Route::get('sitemap.xml', [Site\SitemapController::class, 'index']);
Route::get('sitemap-pages.xml', [Site\SitemapController::class, 'pages']);
Route::get('sitemap-mockups-{page}.xml', [Site\SitemapController::class, 'mockups'])->whereNumber('page');

Route::get('/', Site\HomeController::class)->name('home');
Route::get('mockups', [Site\CatalogController::class, 'index'])->name('mockups.index');
Route::get('mockups/{slug}', [Site\CatalogController::class, 'category'])->name('categories.show');
Route::get('mockup/{slug}', Site\MockupController::class)->name('mockups.show');
Route::get('tags/{slug}', [Site\CatalogController::class, 'tag'])->name('tags.show');
Route::get('search', [Site\CatalogController::class, 'search'])->middleware('throttle:60,1')->name('search');

// CMS pages live at the root; keep this last so it never shadows a real route.
Route::get('{slug}', Site\PageController::class)->where('slug', '(?!(?:'.implode('|', Page::RESERVED).')$)[a-z0-9]+(?:-[a-z0-9]+)*')->name('pages.show');
