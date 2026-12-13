<?php

namespace App\Support;

use Illuminate\Support\Str;

/** Everything the public layout needs to print a page's <head>: meta tags, canonical, social cards and JSON-LD. */
class SeoMeta
{
    public array $breadcrumbs = [];

    public array $schema = [];

    public ?string $prev = null;

    public ?string $next = null;

    public function __construct(
        public string $title,
        public string $description,
        public string $canonical,
        public string $robots = 'index, follow, max-image-preview:large',
        public ?string $image = null,
        public string $type = 'website',
    ) {
        if (! Settings::get('indexing_enabled')) {
            $this->robots = 'noindex, nofollow';
        }
    }

    public static function make(string $title, ?string $description, string $path, ?string $robots = null, ?string $image = null, string $type = 'website'): self
    {
        return new self(
            title: $title,
            description: Str::limit(trim((string) ($description ?: Settings::get('default_meta_description'))), 300, ''),
            canonical: url($path),
            robots: $robots ?: 'index, follow, max-image-preview:large',
            image: $image,
            type: $type,
        );
    }

    /** @param array<int, array{0:string,1:?string}> $trail name + path pairs, home is added automatically */
    public function breadcrumbs(array $trail): self
    {
        $this->breadcrumbs = array_merge([['Home', '/']], $trail);
        $this->schema[] = [
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($this->breadcrumbs)->values()->map(fn ($crumb, $i) => array_filter([
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $crumb[0],
                'item' => $crumb[1] ? url($crumb[1]) : null,
            ]))->all(),
        ];

        return $this;
    }

    public function schema(?array $node): self
    {
        if ($node) {
            $this->schema[] = $node;
        }

        return $this;
    }

    public function paginate($paginator): self
    {
        if ($paginator->currentPage() > 1) {
            $this->canonical = $paginator->url($paginator->currentPage());
            $this->title = Str::limit($this->title, 52, '').' – Page '.$paginator->currentPage();
            $this->prev = $paginator->previousPageUrl();
        }
        $this->next = $paginator->hasMorePages() ? $paginator->nextPageUrl() : null;

        return $this;
    }

    public function jsonLd(): string
    {
        $site = url('/');
        $name = Settings::get('site_name');
        $graph = array_merge([
            array_filter([
                '@type' => 'Organization',
                '@id' => $site.'#organization',
                'name' => Settings::get('organization_name') ?: $name,
                'url' => $site,
                'email' => Settings::get('contact_email'),
            ]),
            [
                '@type' => 'WebSite',
                '@id' => $site.'#website',
                'url' => $site,
                'name' => $name,
                'publisher' => ['@id' => $site.'#organization'],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => ['@type' => 'EntryPoint', 'urlTemplate' => url('/search').'?q={search_term_string}'],
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ], $this->schema);

        // JSON_HEX_* keeps user-entered text from ever closing the <script> element.
        return json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }
}
