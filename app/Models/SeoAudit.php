<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SeoAudit extends Model
{
    protected $fillable = [
        'user_id', 'status', 'pages_total', 'pages_done', 'score', 'critical_count', 'warning_count',
        'notice_count', 'summary', 'error', 'started_at', 'finished_at',
    ];

    protected function casts(): array
    {
        return ['summary' => 'array', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function reports(): HasMany
    {
        return $this->hasMany(SeoPageReport::class);
    }

    public static function latestCompleted(): ?self
    {
        return static::query()->where('status', 'completed')->latest('id')->first();
    }

    public function isRunning(): bool
    {
        return in_array($this->status, ['pending', 'running'], true);
    }
}
