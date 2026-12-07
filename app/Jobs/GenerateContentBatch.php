<?php

namespace App\Jobs;

use App\Models\Mockup;
use App\Services\Content\ContentGenerator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateContentBatch implements ShouldQueue
{
    use Queueable;

    public int $timeout = 3600;

    public int $tries = 1;

    /** @param array<int,int> $mockupIds */
    public function __construct(public array $mockupIds, public bool $overwrite = false) {}

    public function handle(ContentGenerator $generator): void
    {
        @set_time_limit(0);
        foreach (Mockup::whereKey($this->mockupIds)->with(['category', 'tags'])->get() as $mockup) {
            try {
                $generator->apply($mockup, $this->overwrite);
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
