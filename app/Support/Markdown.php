<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class Markdown
{
    /** Renders editor content. Raw HTML is stripped and unsafe links are dropped, so stored content cannot inject script. */
    public static function render(?string $markdown): HtmlString
    {
        $html = Str::markdown((string) $markdown, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 12,
        ]);

        // Editorial content sits under the page H1, so demote any H1 the author wrote.
        $html = preg_replace(['/<h1(\s|>)/i', '/<\/h1>/i'], ['<h2$1', '</h2>'], $html);

        return new HtmlString($html);
    }

    public static function plain(?string $markdown): string
    {
        return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string) self::render($markdown)))));
    }

    /**
     * Pulls "### Question" + answer pairs out of a "## FAQ"-style section for FAQPage structured data.
     *
     * @return array<int, array{q:string,a:string}>
     */
    public static function faqs(?string $markdown): array
    {
        if (! preg_match('/^##\s+(?:FAQ|Frequently asked questions)[^\n]*\n(.*?)(?=^##\s|\z)/ims', (string) $markdown, $m)) {
            return [];
        }
        preg_match_all('/^###\s+(.+?)\n(.*?)(?=^###\s|\z)/ms', $m[1], $pairs, PREG_SET_ORDER);

        return collect($pairs)
            ->map(fn ($p) => ['q' => trim($p[1]), 'a' => self::plain($p[2])])
            ->filter(fn ($p) => $p['q'] !== '' && $p['a'] !== '')
            ->values()->all();
    }
}
