<?php

namespace App\Services\Content;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIConnectionException;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Core\Exceptions\AuthenticationException;
use Anthropic\Core\Exceptions\RateLimitException;

class AnthropicWriter implements ContentWriter
{
    private const SCHEMA = [
        'type' => 'object',
        'properties' => [
            'summary' => ['type' => 'string', 'description' => 'One or two sentences (max 300 characters) shown under the page heading.'],
            'content' => ['type' => 'string', 'description' => 'The page body in Markdown.'],
            'seo_title' => ['type' => 'string', 'description' => 'Title tag, 45–60 characters, focus keyword near the start, no site name.'],
            'seo_description' => ['type' => 'string', 'description' => 'Meta description, 130–155 characters, includes the focus keyword.'],
            'focus_keyword' => ['type' => 'string', 'description' => 'The single search phrase this page should rank for, lowercase.'],
            'image_alt' => ['type' => 'string', 'description' => 'Alt text for the main image, 8–110 characters, describing what is visible.'],
            'tags' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => '4–8 short lowercase tags.'],
        ],
        'required' => ['summary', 'content', 'seo_title', 'seo_description', 'focus_keyword', 'image_alt', 'tags'],
        'additionalProperties' => false,
    ];

    public function __construct(private array $config) {}

    public function name(): string
    {
        return 'anthropic';
    }

    public function write(array $brief): array
    {
        $client = new Client(apiKey: $this->config['api_key'], requestOptions: ['timeout' => (float) $this->config['timeout']]);

        try {
            // Server-side fallback: if the primary model declines, the API retries on its default substitute.
            $message = $client->beta->messages->create(
                model: $this->config['model'],
                maxTokens: (int) $this->config['max_tokens'],
                system: $this->systemPrompt($brief),
                messages: [['role' => 'user', 'content' => $this->userPrompt($brief)]],
                outputConfig: [
                    'effort' => $this->config['effort'],
                    'format' => ['type' => 'json_schema', 'schema' => self::SCHEMA],
                ],
                fallbacks: 'default',
                betas: ['server-side-fallback-2026-07-01'],
            );
        } catch (AuthenticationException) {
            throw new ContentGenerationException('The Anthropic API key was rejected. Check ANTHROPIC_API_KEY.');
        } catch (RateLimitException) {
            throw new ContentGenerationException('The AI service is rate limited right now. Try again in a minute.');
        } catch (APIStatusException $e) {
            report($e);
            throw new ContentGenerationException('The AI service returned an error ('.$e->getCode().'). Try again shortly.');
        } catch (APIConnectionException $e) {
            report($e);
            throw new ContentGenerationException('Could not reach the AI service. Check the server network and try again.');
        }

        if ($message->stopReason === 'refusal') {
            throw new ContentGenerationException('The AI service declined to write this content. Adjust the title or details and retry.');
        }
        if ($message->stopReason === 'max_tokens') {
            throw new ContentGenerationException('The generated content was cut off. Try again.');
        }

        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                $data = json_decode($block->text, true);
                if (is_array($data)) {
                    return $data;
                }
            }
        }

        throw new ContentGenerationException('The AI service returned an unreadable response. Try again.');
    }

    private function systemPrompt(array $brief): string
    {
        return <<<PROMPT
        You write page copy for {$brief['site_name']}, a library of packaging and product mockups used by brand designers, packaging engineers and marketing teams to preview artwork on realistic packaging.

        Brand voice: {$brief['voice']}

        What good copy looks like here: it helps a designer decide whether this mockup fits their project and shows them how to get a convincing result. It is specific to the packaging format — materials, print finishes, typical products, panel layout, what to watch for when placing artwork. A reader should learn something about the format, which is also what earns search visibility; copy written to hit a keyword count reads as filler and performs worse.

        Accuracy matters more than volume. You only know what the brief tells you. Do not invent file formats, resolutions, dimensions, prices, licence terms, software compatibility or features that the brief does not state; when a detail is unknown, write around it rather than guessing. Never mention or compare against other mockup websites or brands.

        Format of the body: Markdown, starting at H2 (the page already has an H1). Use the focus keyword naturally in the first paragraph. For a mockup page aim for roughly 350–500 words: an opening paragraph, then sections on what it is best for, how to get a realistic result, and design tips for this format, and finish with a section headed exactly "## FAQ" containing three or four questions as H3 headings with short answers. For a category page aim for roughly 300–450 words: what the format is, how to choose between its variants, and artwork guidance, then the same FAQ section. Where the brief lists related pages, link to two or three of them inline with descriptive anchor text using the exact URLs given.
        PROMPT;
    }

    private function userPrompt(array $brief): string
    {
        $facts = json_encode(collect($brief)->except(['site_name', 'voice'])->filter(fn ($v) => $v !== null && $v !== [] && $v !== '')->all(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return "Write the page copy and SEO fields for this {$brief['type']} page. Everything known about it is in the brief below.\n\n<brief>\n{$facts}\n</brief>";
    }
}
