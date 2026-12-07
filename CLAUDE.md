# Maquette — packaging mockup library

Laravel 13 (PHP 8.3) application. Public site is server-rendered Blade for SEO; the admin dashboard at `/admin` is an Inertia + React 19 + TypeScript SPA. Tailwind v4, Vite.

## Commands

- `composer install && npm install && npm run build`
- `php artisan migrate --seed` (creates the taxonomy, demo mockups and the first admin; prints the password once)
- `php artisan test` — feature tests (SQLite in memory)
- `npx tsc --noEmit` — type-check the admin
- `vendor/bin/pint` — PHP code style
- `php artisan seo:audit` — run the SEO audit from the CLI; `php artisan admin:create {email}` — add an admin

## Layout

- `app/Http/Controllers/Site` — public pages, sitemaps, robots.txt. Views in `resources/views/site`.
- `app/Http/Controllers/Admin` — dashboard controllers; each renders a page in `resources/js/admin/Pages`.
- `app/Services/Seo` — `SiteAuditor` renders every public URL in-process (`InternalRenderer`), `PageAnalyzer` inspects the HTML, `IssueCatalog` defines every check.
- `app/Services/Content` — `ContentGenerator` picks `AnthropicWriter` (needs `ANTHROPIC_API_KEY`) or the offline `TemplateWriter`.
- `app/Services/Import` — CSV/JSON/feed importer. `SafeHttp` is the only place remote URLs are fetched (https only, public IPs only).
- `app/Services/Media/MediaStore` — re-encodes every upload to WebP plus a thumbnail.

## Conventions

- Slugs come from `HasUniqueSlug`; changing one records a 301 redirect automatically. Never hand-roll slug logic.
- `role` and `is_active` on `User` are deliberately not mass-assignable.
- Cache plain arrays only, never Eloquent models (the cache does not unserialize objects).
- Long work runs after the response (`dispatchAfterResponse`), so no queue worker is required.
- The importer is for assets the operator owns or licenses. Do not add scrapers for third-party marketplaces.
