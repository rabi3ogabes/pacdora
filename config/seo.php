<?php

return [
    // Upper bound of mockup pages crawled in one audit run.
    'audit_max_pages' => (int) env('SEO_AUDIT_MAX_PAGES', 5000),

    // How many completed audits to keep for the trend chart.
    'audit_history' => (int) env('SEO_AUDIT_HISTORY', 12),

    // URLs per sitemap file.
    'sitemap_chunk' => 5000,
];
