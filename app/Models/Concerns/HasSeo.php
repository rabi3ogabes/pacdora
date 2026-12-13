<?php

namespace App\Models\Concerns;

use App\Support\Settings;
use Illuminate\Support\Str;

trait HasSeo
{
    abstract protected function seoFallbackTitle(): string;

    abstract protected function seoFallbackDescription(): ?string;

    public function metaTitle(): string
    {
        if (filled($this->seo_title)) {
            return $this->seo_title;
        }

        return Str::limit($this->seoFallbackTitle().' | '.Settings::get('site_name'), 70, '');
    }

    public function metaDescription(): string
    {
        $text = $this->seo_description ?: $this->seoFallbackDescription() ?: Settings::get('default_meta_description');

        return Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) $text))), 160, '…');
    }

    public function robots(): string
    {
        return $this->noindex ? 'noindex, follow' : 'index, follow, max-image-preview:large';
    }
}
