<?php

namespace App\Services\Seo;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Inspects one rendered HTML document and reports on-page SEO problems. */
class PageAnalyzer
{
    public const MIN_WORDS = ['mockup' => 250, 'category' => 200, 'page' => 150, 'home' => 150, 'listing' => 60, 'tag' => 20];

    /**
     * @param  array{path:string,status:int,ms:int,type:string,focus_keyword?:?string,expects_cover?:bool,indexable?:bool}  $ctx
     * @return array{metrics:array,issues:array,images:array,links:array}
     */
    public function analyze(string $html, array $ctx): array
    {
        $issues = [];
        $add = function (string $code, ?string $detail = null, array $items = []) use (&$issues) {
            $issues[] = IssueCatalog::make($code, $detail, $items);
        };

        if ($ctx['status'] >= 400) {
            $add('http_error', "Returned HTTP {$ctx['status']}.");

            return ['metrics' => ['status' => $ctx['status']], 'issues' => $issues, 'images' => [], 'links' => []];
        }

        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $xp = new DOMXPath($dom);
        $text = fn (?\DOMNode $n) => $n ? trim(preg_replace('/\s+/u', ' ', $n->textContent)) : '';
        $meta = function (string $attr, string $name) use ($xp): ?string {
            $node = $xp->query("//meta[@{$attr}='{$name}']/@content")->item(0);

            return $node ? trim($node->nodeValue) : null;
        };

        // ---- Meta -------------------------------------------------------------------------
        $title = $text($xp->query('//head/title')->item(0));
        $description = (string) $meta('name', 'description');
        $titleLen = mb_strlen($title);
        $descLen = mb_strlen($description);

        if ($title === '') {
            $add('title_missing');
        } elseif ($titleLen < 30) {
            $add('title_short', "{$titleLen} characters.");
        } elseif ($titleLen > 60) {
            $add('title_long', "{$titleLen} characters.");
        }

        if ($description === '') {
            $add('description_missing');
        } elseif ($descLen < 70) {
            $add('description_short', "{$descLen} characters.");
        } elseif ($descLen > 165) {
            $add('description_long', "{$descLen} characters.");
        }

        $canonical = $xp->query("//link[@rel='canonical']/@href")->item(0)?->nodeValue;
        if (! $canonical) {
            $add('canonical_missing');
        } elseif (rtrim((string) parse_url($canonical, PHP_URL_PATH), '/') !== rtrim($ctx['path'], '/')) {
            $add('canonical_mismatch', "Canonical: {$canonical}");
        }

        $robots = strtolower((string) $meta('name', 'robots'));
        $noindex = str_contains($robots, 'noindex');
        if ($noindex && ($ctx['indexable'] ?? true)) {
            $add('noindex');
        }

        $og = array_filter(['og:title' => $meta('property', 'og:title'), 'og:description' => $meta('property', 'og:description'), 'og:image' => $meta('property', 'og:image')]);
        if (count($og) < 3) {
            $add('og_missing', 'Missing: '.implode(', ', array_diff(['og:title', 'og:description', 'og:image'], array_keys($og))).'.');
        }

        if (! $xp->query('//html/@lang')->item(0)?->nodeValue) {
            $add('lang_missing');
        }
        if (! $meta('name', 'viewport')) {
            $add('viewport_missing');
        }

        $schemaTypes = [];
        foreach ($xp->query("//script[@type='application/ld+json']") as $script) {
            $data = json_decode($script->textContent, true);
            foreach (isset($data['@graph']) ? $data['@graph'] : [$data] as $node) {
                if (is_array($node) && isset($node['@type'])) {
                    $schemaTypes[] = is_array($node['@type']) ? implode('/', $node['@type']) : $node['@type'];
                }
            }
        }
        if (! $schemaTypes) {
            $add('schema_missing');
        }

        // ---- Content ----------------------------------------------------------------------
        $main = $xp->query('//main')->item(0) ?: $xp->query('//body')->item(0);
        $h1s = [];
        foreach ($xp->query('//h1') as $h) {
            $h1s[] = $text($h);
        }
        if (! $h1s) {
            $add('h1_missing');
        } elseif (count($h1s) > 1) {
            $add('h1_multiple', count($h1s).' H1 headings found.', $h1s);
        }

        $levels = [];
        $outline = [];
        if ($main) {
            foreach ($xp->query('.//h1|.//h2|.//h3|.//h4|.//h5|.//h6', $main) as $h) {
                $levels[] = (int) substr($h->nodeName, 1);
                $outline[] = ['level' => (int) substr($h->nodeName, 1), 'text' => Str::limit($text($h), 90)];
            }
        }
        for ($i = 1; $i < count($levels); $i++) {
            if ($levels[$i] - $levels[$i - 1] > 1) {
                $add('heading_skip', "H{$levels[$i - 1]} is followed by H{$levels[$i]}.");
                break;
            }
        }

        $bodyText = '';
        if ($main) {
            $clone = $main->cloneNode(true);
            foreach (iterator_to_array((new DOMXPath($clone->ownerDocument))->query('.//script|.//style|.//nav|.//noscript|.//*[@data-seo-skip]', $clone)) as $junk) {
                $junk->parentNode?->removeChild($junk);
            }
            $bodyText = $text($clone);
        }
        $wordCount = $bodyText === '' ? 0 : count(preg_split('/\s+/u', $bodyText));
        $minWords = self::MIN_WORDS[$ctx['type']] ?? 150;
        if ($wordCount < $minWords) {
            $add('thin_content', "{$wordCount} words; aim for at least {$minWords}.");
        }

        // ---- Focus keyword ----------------------------------------------------------------
        $keyword = trim((string) ($ctx['focus_keyword'] ?? ''));
        if (in_array($ctx['type'], ['mockup', 'category', 'page'], true)) {
            if ($keyword === '') {
                $add('keyword_missing');
            } else {
                $has = fn (string $haystack) => $this->containsKeyword($haystack, $keyword);
                $has($title) || $add('keyword_not_in_title', "Keyword: “{$keyword}”.");
                $has($h1s[0] ?? '') || $add('keyword_not_in_h1', "Keyword: “{$keyword}”.");
                $has($description) || $add('keyword_not_in_description', "Keyword: “{$keyword}”.");
                $has(Str::words($bodyText, 160, '')) || $add('keyword_not_in_body', "Keyword: “{$keyword}”.");
            }
        }

        // ---- Images -----------------------------------------------------------------------
        $images = [];
        $missingAlt = $weakAlt = $heavy = $legacy = $noDims = [];
        if ($main) {
            foreach ($xp->query('.//img', $main) as $img) {
                /** @var DOMElement $img */
                $src = $img->getAttribute('src');
                if ($src === '' || str_starts_with($src, 'data:')) {
                    continue;
                }
                $alt = $img->hasAttribute('alt') ? trim($img->getAttribute('alt')) : null;
                $decorative = $img->getAttribute('role') === 'presentation' || $img->getAttribute('aria-hidden') === 'true';
                $ext = strtolower(pathinfo((string) parse_url($src, PHP_URL_PATH), PATHINFO_EXTENSION));
                $bytes = $this->localBytes($src);
                $flags = [];

                if (! $decorative) {
                    if ($alt === null || $alt === '') {
                        $flags[] = 'alt_missing';
                        $missingAlt[] = $src;
                    } elseif (mb_strlen($alt) < 5 || mb_strlen($alt) > 125 || preg_match('/\.(jpe?g|png|webp|gif)$/i', $alt)) {
                        $flags[] = 'alt_weak';
                        $weakAlt[] = $src;
                    }
                }
                if ($bytes !== null && $bytes > 300 * 1024) {
                    $flags[] = 'heavy';
                    $heavy[] = $src.' ('.round($bytes / 1024).' KB)';
                }
                if (! in_array($ext, ['webp', 'avif', 'svg'], true)) {
                    $flags[] = 'legacy_format';
                    $legacy[] = $src;
                }
                if (! $img->getAttribute('width') || ! $img->getAttribute('height')) {
                    $flags[] = 'no_dimensions';
                    $noDims[] = $src;
                }

                $images[] = ['src' => $src, 'alt' => $alt, 'bytes' => $bytes, 'format' => $ext ?: null, 'flags' => $flags];
            }
        }
        $missingAlt && $add('image_alt_missing', count($missingAlt).' image(s).', $missingAlt);
        $weakAlt && $add('image_alt_weak', count($weakAlt).' image(s).', $weakAlt);
        $heavy && $add('image_heavy', count($heavy).' image(s).', $heavy);
        $legacy && $add('image_legacy_format', count($legacy).' image(s).', $legacy);
        $noDims && $add('image_no_dimensions', count($noDims).' image(s).', $noDims);

        if (($ctx['expects_cover'] ?? false) && empty($ctx['has_cover'])) {
            $add('image_missing_cover');
        } elseif (($ctx['expects_cover'] ?? false) && ($ctx['cover_width'] ?? 1200) < 1200) {
            $add('image_small_cover', "Cover is {$ctx['cover_width']}px wide.");
        }

        // ---- Links ------------------------------------------------------------------------
        $host = parse_url(url('/'), PHP_URL_HOST);
        $internal = [];
        $contentLinks = 0;
        foreach ($xp->query('//a[@href]') as $a) {
            /** @var DOMElement $a */
            $href = trim($a->getAttribute('href'));
            if ($href === '' || preg_match('/^(#|mailto:|tel:|javascript:)/i', $href)) {
                continue;
            }
            $linkHost = parse_url($href, PHP_URL_HOST);
            if ($linkHost && $linkHost !== $host) {
                continue;
            }
            $path = '/'.trim((string) parse_url($href, PHP_URL_PATH), '/');
            if (str_starts_with($path, '/storage/') || str_starts_with($path, '/build/')) {
                continue;
            }
            $internal[$path] = true;
            if ($main && $this->isInside($a, $main)) {
                $contentLinks++;
            }
        }
        if ($contentLinks < 3 && in_array($ctx['type'], ['mockup', 'category', 'page'], true)) {
            $add('few_internal_links', "{$contentLinks} internal link(s) in the main content.");
        }

        // ---- Technical --------------------------------------------------------------------
        if ($ctx['ms'] > 800) {
            $add('slow_response', "{$ctx['ms']}ms.");
        }
        if (strlen($html) > 250 * 1024) {
            $add('heavy_html', round(strlen($html) / 1024).' KB.');
        }
        if (strlen($ctx['path']) > 75) {
            $add('url_long', strlen($ctx['path']).' characters.');
        }

        return [
            'metrics' => [
                'status' => $ctx['status'],
                'title' => $title,
                'title_length' => $titleLen,
                'description' => $description,
                'description_length' => $descLen,
                'h1' => $h1s[0] ?? null,
                'canonical' => $canonical,
                'robots' => $robots ?: null,
                'noindex' => $noindex,
                'word_count' => $wordCount,
                'outline' => array_slice($outline, 0, 40),
                'schema_types' => array_values(array_unique($schemaTypes)),
                'og' => $og,
                'image_count' => count($images),
                'internal_links' => count($internal),
                'content_links' => $contentLinks,
                'response_ms' => $ctx['ms'],
                'html_kb' => round(strlen($html) / 1024, 1),
                'focus_keyword' => $keyword ?: null,
            ],
            'issues' => $issues,
            'images' => $images,
            'links' => array_keys($internal),
        ];
    }

    private function containsKeyword(string $haystack, string $keyword): bool
    {
        $norm = fn (string $s) => trim(preg_replace('/[^a-z0-9]+/u', ' ', Str::lower(Str::ascii($s))));
        $haystack = ' '.$norm($haystack).' ';
        if (str_contains($haystack, ' '.$norm($keyword).' ')) {
            return true;
        }
        // Accept the keyword's words in any order, tolerating simple plurals.
        foreach (explode(' ', $norm($keyword)) as $word) {
            $stem = strlen($word) > 3 ? rtrim($word, 's') : $word;
            if (! preg_match('/ '.preg_quote($stem, '/').'(s|es)? /', $haystack)) {
                return false;
            }
        }

        return true;
    }

    private function localBytes(string $src): ?int
    {
        $path = (string) parse_url($src, PHP_URL_PATH);
        if (! str_starts_with($path, '/storage/')) {
            return null;
        }
        $relative = substr($path, strlen('/storage/'));
        $disk = Storage::disk('public');

        return $disk->exists($relative) ? $disk->size($relative) : null;
    }

    private function isInside(\DOMNode $node, \DOMNode $ancestor): bool
    {
        for ($n = $node->parentNode; $n; $n = $n->parentNode) {
            if ($n->isSameNode($ancestor)) {
                return true;
            }
        }

        return false;
    }
}
