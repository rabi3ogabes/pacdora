<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportRun extends Model
{
    protected $fillable = [
        'user_id', 'source', 'label', 'status', 'options', 'total', 'created_count', 'updated_count',
        'skipped_count', 'failed_count', 'log', 'started_at', 'finished_at',
    ];

    protected function casts(): array
    {
        return ['options' => 'array', 'log' => 'array', 'started_at' => 'datetime', 'finished_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
