<?php

namespace App\Services\Seo;

/** Every check the auditor can raise: severity, plain-language title and how to fix it. */
class IssueCatalog
{
    public const WEIGHTS = ['critical' => 20, 'warning' => 7, 'notice' => 2];

    public const ISSUES = [
        'http_error' => ['critical', 'Page does not load', 'The page returned an error status. Fix the page or remove links pointing to it.', 'technical'],
        'title_missing' => ['critical', 'Missing title tag', 'Add an SEO title of 30–60 characters that leads with the main keyword.', 'meta'],
        'h1_missing' => ['critical', 'Missing H1 heading', 'Every page needs exactly one H1 describing its topic.', 'content'],
        'canonical_missing' => ['critical', 'Missing canonical URL', 'Add a canonical link so search engines know the preferred URL.', 'technical'],
        'canonical_mismatch' => ['warning', 'Canonical points elsewhere', 'The canonical URL differs from this page URL. Confirm this is intentional, otherwise the page will not be indexed.', 'technical'],
        'noindex' => ['warning', 'Page is set to noindex', 'This published page is hidden from search engines. Turn off "noindex" if it should rank.', 'technical'],
        'title_duplicate' => ['critical', 'Duplicate title', 'Another page uses the same title. Write a unique title for each page.', 'meta'],
        'broken_links' => ['critical', 'Broken internal links', 'This page links to internal URLs that do not load. Update or remove the links.', 'links'],
        'title_short' => ['warning', 'Title too short', 'Expand the title to 30–60 characters and include the main keyword.', 'meta'],
        'title_long' => ['warning', 'Title too long', 'Shorten the title to 60 characters or fewer so it is not truncated in results.', 'meta'],
        'description_missing' => ['warning', 'Missing meta description', 'Write a 120–160 character description that sells the click.', 'meta'],
        'description_short' => ['warning', 'Meta description too short', 'Expand the description to 120–160 characters.', 'meta'],
        'description_long' => ['notice', 'Meta description too long', 'Trim the description to 160 characters or fewer.', 'meta'],
        'description_duplicate' => ['warning', 'Duplicate meta description', 'Another page uses the same description. Write a unique one.', 'meta'],
        'h1_multiple' => ['warning', 'Multiple H1 headings', 'Keep a single H1 and demote the others to H2.', 'content'],
        'heading_skip' => ['notice', 'Heading levels are skipped', 'Do not jump from H2 to H4. Keep the outline sequential.', 'content'],
        'thin_content' => ['warning', 'Thin content', 'Add helpful, original copy. Generate a draft with the content assistant, then edit it.', 'content'],
        'keyword_missing' => ['notice', 'No focus keyword set', 'Set a focus keyword so the audit can check on-page targeting.', 'content'],
        'keyword_not_in_title' => ['warning', 'Focus keyword missing from title', 'Include the focus keyword in the SEO title, ideally near the start.', 'content'],
        'keyword_not_in_h1' => ['notice', 'Focus keyword missing from H1', 'Work the focus keyword into the main heading naturally.', 'content'],
        'keyword_not_in_description' => ['notice', 'Focus keyword missing from description', 'Mention the focus keyword in the meta description.', 'content'],
        'keyword_not_in_body' => ['warning', 'Focus keyword missing from content', 'Use the focus keyword in the opening paragraph of the page copy.', 'content'],
        'image_alt_missing' => ['warning', 'Images without alt text', 'Describe each image in a short alt attribute for accessibility and image search.', 'images'],
        'image_alt_weak' => ['notice', 'Weak image alt text', 'Alt text should be 5–125 characters and describe the image, not repeat the file name.', 'images'],
        'image_heavy' => ['warning', 'Oversized image files', 'Compress or resize images above 300 KB. Re-upload to convert them to WebP automatically.', 'images'],
        'image_legacy_format' => ['notice', 'Images not in a modern format', 'Serve WebP or AVIF. Re-upload the image to convert it automatically.', 'images'],
        'image_no_dimensions' => ['notice', 'Images without width/height', 'Set width and height attributes to prevent layout shift.', 'images'],
        'image_missing_cover' => ['warning', 'No cover image', 'Upload a cover image. Pages with strong visuals earn more clicks and shares.', 'images'],
        'image_small_cover' => ['notice', 'Cover image is small', 'Upload a cover at least 1200px wide for sharp social previews.', 'images'],
        'og_missing' => ['warning', 'Missing Open Graph tags', 'Add og:title, og:description and og:image for rich social previews.', 'meta'],
        'schema_missing' => ['warning', 'No structured data', 'Add JSON-LD structured data so the page is eligible for rich results.', 'technical'],
        'few_internal_links' => ['notice', 'Few internal links', 'Link to related mockups and categories from the content.', 'links'],
        'orphan_page' => ['warning', 'Orphan page', 'No other page links here. Add it to a category or link to it from related content.', 'links'],
        'redirect_links' => ['notice', 'Links pointing to redirects', 'Update these links to the final URL to save a redirect hop.', 'links'],
        'slow_response' => ['warning', 'Slow server response', 'The page took over 800ms to render. Check queries and enable caching.', 'technical'],
        'heavy_html' => ['notice', 'Large HTML document', 'The HTML is over 250 KB. Reduce inline markup or paginate.', 'technical'],
        'lang_missing' => ['notice', 'Missing lang attribute', 'Set the lang attribute on the <html> element.', 'technical'],
        'viewport_missing' => ['warning', 'Missing viewport meta tag', 'Add a responsive viewport meta tag for mobile-first indexing.', 'technical'],
        'url_long' => ['notice', 'URL is long', 'Keep slugs short and descriptive (under 75 characters).', 'technical'],
    ];

    public static function make(string $code, ?string $detail = null, array $items = []): array
    {
        [$severity, $title, $fix, $group] = self::ISSUES[$code];

        return array_filter([
            'code' => $code,
            'severity' => $severity,
            'group' => $group,
            'title' => $title,
            'detail' => $detail,
            'fix' => $fix,
            'items' => array_slice(array_values($items), 0, 12),
        ], fn ($v) => $v !== null && $v !== []);
    }

    public static function score(array $issues): int
    {
        $penalty = 0;
        foreach ($issues as $issue) {
            $penalty += self::WEIGHTS[$issue['severity']] ?? 0;
        }

        return max(0, 100 - $penalty);
    }

    public static function counts(array $issues): array
    {
        $counts = ['critical' => 0, 'warning' => 0, 'notice' => 0];
        foreach ($issues as $issue) {
            $counts[$issue['severity']]++;
        }

        return $counts;
    }
}
