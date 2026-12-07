<?php

namespace App\Jobs;

use App\Models\SeoAudit;
use App\Services\Seo\SiteAuditor;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunSeoAudit implements ShouldQueue
{
    use Queueable;

    public int $timeout = 3600;

    public int $tries = 1;

    public function __construct(public SeoAudit $audit) {}

    public function handle(SiteAuditor $auditor): void
    {
        $auditor->run($this->audit);

        // Keep a rolling history for the trend chart.
        $keep = SeoAudit::where('status', 'completed')->latest('id')->limit(config('seo.audit_history'))->pluck('id');
        SeoAudit::where('status', '!=', 'running')->whereNotIn('id', $keep)->where('id', '!=', $this->audit->id)->delete();
    }

    public function failed(\Throwable $e): void
    {
        $this->audit->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500), 'finished_at' => now()]);
    }
}
