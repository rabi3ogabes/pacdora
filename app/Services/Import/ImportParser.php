<?php

namespace App\Services\Import;

use RuntimeException;

/** Turns a CSV or JSON document into normalised row arrays keyed by the importer's field names. */
class ImportParser
{
    public const FIELDS = [
        'external_ref', 'title', 'category', 'summary', 'content', 'tags', 'image_url', 'gallery_urls', 'image_alt',
        'dimensions', 'file_formats', 'license', 'is_premium', 'is_featured', 'status', 'seo_title', 'seo_description', 'focus_keyword',
    ];

    public const ALIASES = [
        'id' => 'external_ref', 'sku' => 'external_ref', 'ref' => 'external_ref', 'name' => 'title', 'description' => 'summary',
        'body' => 'content', 'image' => 'image_url', 'cover' => 'image_url', 'cover_url' => 'image_url', 'images' => 'gallery_urls',
        'gallery' => 'gallery_urls', 'alt' => 'image_alt', 'cover_alt' => 'image_alt', 'formats' => 'file_formats', 'premium' => 'is_premium',
        'featured' => 'is_featured', 'keyword' => 'focus_keyword', 'meta_title' => 'seo_title', 'meta_description' => 'seo_description',
        'category_path' => 'category',
    ];

    public const MAX_ROWS = 20000;

    /** @return array<int, array<string, mixed>> */
    public function parse(string $contents, string $format): array
    {
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents);
        $rows = $format === 'json' ? $this->json($contents) : $this->csv($contents);
        if (! $rows) {
            throw new RuntimeException('The file contains no rows.');
        }
        if (count($rows) > self::MAX_ROWS) {
            throw new RuntimeException('The file has more than '.self::MAX_ROWS.' rows. Split it into smaller files.');
        }

        return $rows;
    }

    private function json(string $contents): array
    {
        $data = json_decode($contents, true);
        if (! is_array($data)) {
            throw new RuntimeException('The file is not valid JSON.');
        }
        $items = $data['mockups'] ?? $data['items'] ?? $data['data'] ?? $data;
        if (! is_array($items) || ! array_is_list($items)) {
            throw new RuntimeException('Expected a JSON array of mockups (or an object with a "mockups" array).');
        }

        return array_values(array_filter(array_map(fn ($item) => is_array($item) ? $this->normalise($item) : null, $items)));
    }

    private function csv(string $contents): array
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $contents);
        rewind($stream);

        $firstLine = (string) fgets($stream);
        rewind($stream);
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $header = fgetcsv($stream, null, $delimiter, '"', '');
        if (! $header) {
            throw new RuntimeException('The CSV file has no header row.');
        }
        $header = array_map(fn ($h) => $this->key((string) $h), $header);
        if (! in_array('title', $header, true)) {
            throw new RuntimeException('The CSV needs a "title" column. Download the template for the expected columns.');
        }

        $rows = [];
        while (($line = fgetcsv($stream, null, $delimiter, '"', '')) !== false) {
            if ($line === [null] || count(array_filter($line, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $row = [];
            foreach ($header as $i => $key) {
                if ($key !== null && isset($line[$i])) {
                    $row[$key] = $line[$i];
                }
            }
            $rows[] = $this->normalise($row);
            if (count($rows) > self::MAX_ROWS) {
                break;
            }
        }
        fclose($stream);

        return $rows;
    }

    private function key(string $raw): ?string
    {
        $key = trim(strtolower(preg_replace('/[^a-z0-9]+/i', '_', $raw)), '_');
        $key = self::ALIASES[$key] ?? $key;

        return in_array($key, self::FIELDS, true) ? $key : null;
    }

    private function normalise(array $item): array
    {
        $row = [];
        foreach ($item as $rawKey => $value) {
            $key = $this->key((string) $rawKey);
            if ($key === null) {
                continue;
            }
            $row[$key] = match (true) {
                in_array($key, ['tags', 'gallery_urls', 'file_formats'], true) => $this->list($value),
                in_array($key, ['is_premium', 'is_featured'], true) => filter_var($value, FILTER_VALIDATE_BOOLEAN),
                is_array($value) && $key === 'category' => implode(' > ', array_map('strval', $value)),
                is_scalar($value) => trim((string) $value),
                default => null,
            };
        }

        return $row;
    }

    private function list(mixed $value): array
    {
        $items = is_array($value) ? $value : preg_split('/\s*[|\n]\s*/', (string) $value);

        return array_values(array_filter(array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : '', $items), fn ($v) => $v !== ''));
    }
}
