<?php

namespace App\Services\Content;

use Illuminate\Support\Str;

/**
 * Deterministic, offline writer. It produces a clean, structured first draft from the record's own
 * data so the catalogue never ships empty pages; editors (or the AI driver) refine from there.
 */
class TemplateWriter implements ContentWriter
{
    public function name(): string
    {
        return 'template';
    }

    public function write(array $brief): array
    {
        return $brief['type'] === 'category' ? $this->category($brief) : $this->mockup($brief);
    }

    private function mockup(array $b): array
    {
        $name = trim($b['name']);
        $lower = Str::lower($name);
        $keyword = Str::contains($lower, 'mockup') ? $lower : $lower.' mockup';
        $category = $b['category'] ?? null;
        $leaf = $category ? Str::lower(Str::afterLast($category, '› ')) : 'packaging';
        $pick = fn (array $options, string $salt = '') => $options[crc32($name.$salt) % count($options)];
        $specs = collect($b['specs'] ?? [])->map(fn ($v, $k) => "- **{$k}:** {$v}")->implode("\n");
        $links = collect($b['related'] ?? [])->take(3);
        $linkLine = $links->isNotEmpty()
            ? 'Exploring options? Compare it with '.$links->map(fn ($l) => "[{$l['title']}]({$l['url']})")->join(', ', ' and ').'.'
            : '';

        $opening = $pick([
            "This {$keyword} gives you a clean, realistic stage for presenting your artwork before anything goes to print.",
            "Use this {$keyword} to show clients and stakeholders exactly how a design will sit on the finished pack.",
            "A studio-style {$keyword} built for presenting packaging concepts with confidence.",
        ]);

        $content = trim(<<<MD
        {$opening} It is part of our {$leaf} collection and suits brand presentations, online store imagery and internal design reviews alike.

        ## What this mockup is best for

        - Presenting a packaging concept to a client before sampling
        - Producing product imagery for a store listing or launch page
        - Checking how logo scale, colour and copy read on the real format
        - Comparing design directions side by side under the same lighting

        ## How to get a realistic result

        Start from print-ready artwork rather than a screenshot, and keep important elements away from folds, seams and edges. Match the finish of your design to the material you plan to produce: a matte stock softens contrast, while gloss lifts saturated colour. Keep the scene simple so the packaging stays the subject.

        ## Design tips for {$leaf}

        Give the front panel a single clear focal point, then let secondary information wrap onto the sides. Check legibility at thumbnail size, because that is how most shoppers will first see it. If your range has variants, keep the layout fixed and change only colour or flavour cues so the family reads as one.

        {$this->specBlock($specs)}

        {$linkLine}

        ## FAQ

        ### What do I need to use this {$leaf} mockup?

        Your finished artwork for the pack. Place it on the mockup, adjust the position and export the image for your presentation or listing.

        ### Can I use the result in client presentations?

        Yes. The mockup is designed for pitches, portfolio pieces and marketing imagery. Check the licence shown on this page for the exact terms.

        ### How do I make the mockup look convincing?

        Use high-resolution artwork, respect the panel boundaries of the format and keep the background understated so the product leads.
        MD);

        return [
            'summary' => Str::limit("{$opening} Ideal for brand presentations, store imagery and design reviews.", 300, ''),
            'content' => preg_replace("/\n{3,}/", "\n\n", $content),
            'seo_title' => $this->fitTitle(Str::title($keyword), [' – Realistic Packaging Preview', ' for Brand Presentations', ' – Free Preview']),
            'seo_description' => $this->fit("Present your design on a realistic {$keyword}. Ideal for client pitches, store imagery and packaging reviews — add your artwork and export in minutes.", 155),
            'focus_keyword' => $keyword,
            'image_alt' => Str::limit(Str::ucfirst($keyword).' shown in a clean studio setting', 110, ''),
            'tags' => collect([$leaf, 'packaging mockup', 'branding', ...array_slice(explode(' ', $lower), 0, 3)])
                ->map(fn ($t) => trim($t))->filter(fn ($t) => strlen($t) > 2)->unique()->take(6)->values()->all(),
        ];
    }

    private function category(array $b): array
    {
        $name = trim($b['name']);
        $lower = Str::lower($name);
        $keyword = Str::singular($lower).' mockups';
        $children = collect($b['children'] ?? []);
        $childLine = $children->isNotEmpty()
            ? 'The collection is organised into '.$children->map(fn ($c) => "[{$c['title']}]({$c['url']})")->join(', ', ' and ').', so you can jump straight to the format you are designing for.'
            : '';
        $links = collect($b['related'] ?? [])->take(3);
        $linkLine = $links->isNotEmpty() ? 'Popular picks include '.$links->map(fn ($l) => "[{$l['title']}]({$l['url']})")->join(', ', ' and ').'.' : '';

        $content = trim(<<<MD
        Browse our {$keyword} to preview your artwork on the format before it is produced. Each mockup is lit and composed like a studio shot, so the result is ready for presentations, store listings and launch materials.

        {$childLine}

        ## Choosing the right {$lower} mockup

        Begin with the physical format you intend to produce, then pick the angle that shows your most important panel. Front-on views suit store thumbnails; three-quarter views show depth and side panels; grouped scenes work well for ranges and variants.

        ## Preparing your artwork

        Work from print-ready files and keep key elements clear of folds, seams and closures. Check that small type survives at thumbnail size, and match the finish in your design to the material you plan to use so the preview stays honest.

        {$linkLine}

        ## FAQ

        ### What are {$keyword} used for?

        They let designers and brands show how packaging will look in real life — for client approval, marketing imagery and design reviews — without waiting for a physical sample.

        ### How do I pick between similar mockups?

        Match the proportions of your actual pack first, then choose the camera angle that best shows the panel carrying your key message.

        ### Can I use these mockups for a whole product range?

        Yes. Use the same mockup for every variant so the range looks consistent, and change only the artwork.
        MD);

        return [
            'summary' => Str::limit("Realistic {$keyword} for presenting packaging concepts, store imagery and brand launches.", 300, ''),
            'content' => preg_replace("/\n{3,}/", "\n\n", $content),
            'seo_title' => $this->fitTitle(Str::title($keyword), [' – Realistic Packaging Templates', ' for Packaging Design', '']),
            'seo_description' => $this->fit("Explore realistic {$keyword}. Preview your artwork on the real format for client pitches, store listings and launch imagery.", 155),
            'focus_keyword' => $keyword,
            'image_alt' => Str::limit("Collection of {$keyword}", 110, ''),
            'tags' => [],
        ];
    }

    private function specBlock(string $specs): string
    {
        return $specs === '' ? '' : "## Specifications\n\n{$specs}";
    }

    private function fitTitle(string $base, array $suffixes): string
    {
        foreach ($suffixes as $suffix) {
            if (mb_strlen($base.$suffix) <= 60 && mb_strlen($base.$suffix) >= 30) {
                return $base.$suffix;
            }
        }

        return Str::limit($base, 60, '');
    }

    private function fit(string $text, int $max): string
    {
        return mb_strlen($text) <= $max ? $text : rtrim(Str::limit($text, $max - 1, ''), ' ,—-').'.';
    }
}
