# Maquette

A packaging-mockup library: a fast, search-optimised public site and a dashboard to manage the catalogue, generate page content and audit the whole site for SEO problems.

- **Public site** — server-rendered Blade: home, category and tag listings, mockup pages, search, static pages, XML sitemaps, robots.txt, canonical URLs, Open Graph and JSON-LD on every page.
- **Dashboard** (`/admin`) — Laravel + Inertia + React/TypeScript.
  - Mockups, a nested category tree, static pages, WebP image pipeline.
  - **Import** from CSV, JSON or an https feed, with a dry-run preview. Rows match on `external_ref`, so re-importing updates rather than duplicates.
  - **Content assistant** — drafts summary, long-form copy with FAQ, SEO title, meta description, focus keyword, alt text and tags for a mockup or category. You review the draft before anything is applied.
  - **SEO Center** — renders every public page and checks titles, descriptions, headings, content depth, focus keyword, images (alt, weight, format, dimensions), internal/broken links, orphan pages, duplicates, canonicals, indexability and structured data. Gives a score per page and for the site, tells you what to fix, and re-checks a page on demand. Runs weekly on the scheduler.
  - Redirect manager (slug changes create 301s automatically), settings, users with admin/editor roles.

## Requirements

PHP 8.3+ with `gd`, `dom`, `curl`, `pdo_sqlite` (or MySQL/PostgreSQL), Composer, Node 20+.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

`migrate --seed` creates the category tree, demo mockups (placeholder artwork generated locally) and the first administrator. The sign-in email is `SEED_ADMIN_EMAIL`; the password is `SEED_ADMIN_PASSWORD`, or a random one printed once in the terminal. Change it under your name in the dashboard header.

For a clean catalogue without demo mockups, delete them from **Mockups** (select all → delete) or adapt `database/seeders/DatabaseSeeder.php`.

## Configuration

| Variable | Purpose |
| --- | --- |
| `APP_URL` | Public URL. Used for canonicals and sitemaps — must be correct in production. |
| `ANTHROPIC_API_KEY` | Enables Claude as the content writer. Without it a built-in template writer is used. |
| `CONTENT_DRIVER` | `auto` (default), `anthropic` or `template`. |
| `SEED_ADMIN_EMAIL` / `SEED_ADMIN_PASSWORD` | First administrator. |

In production also set `APP_ENV=production`, `APP_DEBUG=false`, and add the scheduler to cron so the weekly audit runs:

```bash
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

## Importing a catalogue

Download the CSV or JSON template from **Import**, fill one row per mockup, upload, review the dry run, confirm you hold the rights, and start. Image URLs are fetched over https from public hosts only, re-encoded to WebP and stored locally.

The importer is for artwork you created, commissioned or licensed. It deliberately does not scrape other marketplaces.

## Commands

```bash
php artisan test
php artisan seo:audit
php artisan admin:create you@example.com
npx tsc --noEmit
```
