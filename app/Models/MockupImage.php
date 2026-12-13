<?php

namespace App\Models;

use App\Services\Media\MediaStore;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MockupImage extends Model
{
    protected $fillable = ['mockup_id', 'path', 'alt', 'width', 'height', 'bytes', 'sort_order'];

    protected static function booted(): void
    {
        static::deleted(fn (MockupImage $image) => app(MediaStore::class)->delete($image->path));
    }

    public function mockup(): BelongsTo
    {
        return $this->belongsTo(Mockup::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    public function thumbUrl(): string
    {
        return Storage::disk('public')->url(MediaStore::thumbPath($this->path));
    }
}
