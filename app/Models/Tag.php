<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    protected $fillable = ['name', 'slug'];

    public function mockups(): BelongsToMany
    {
        return $this->belongsToMany(Mockup::class);
    }

    public function publicPath(): string
    {
        return '/tags/'.$this->slug;
    }
}
