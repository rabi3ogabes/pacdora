<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class SeoPageReport extends Model
{
    protected $fillable = [
        'seo_audit_id', 'path', 'page_type', 'subject_type', 'subject_id', 'status_code', 'score', 'title',
        'meta_description', 'h1', 'word_count', 'critical_count', 'warning_count', 'notice_count', 'metrics',
        'issues', 'images',
    ];

    protected function casts(): array
    {
        return ['metrics' => 'array', 'issues' => 'array', 'images' => 'array'];
    }

    public function audit(): BelongsTo
    {
        return $this->belongsTo(SeoAudit::class, 'seo_audit_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
