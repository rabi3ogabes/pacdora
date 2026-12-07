<?php

namespace App\Console\Commands;

use App\Jobs\RunSeoAudit;
use App\Models\SeoAudit;
use Illuminate\Console\Command;

class SeoAuditCommand extends Command
{
    protected $signature = 'seo:audit';

    protected $description = 'Crawl every public page and store an SEO audit report';

    public function handle(): int
    {
        $audit = SeoAudit::create(['status' => 'pending']);
        RunSeoAudit::dispatchSync($audit);
        $audit->refresh();

        if ($audit->status !== 'completed') {
            $this->error('Audit failed: '.$audit->error);

            return self::FAILURE;
        }
        $this->info("Audited {$audit->pages_total} pages. Score {$audit->score}/100 — {$audit->critical_count} critical, {$audit->warning_count} warnings, {$audit->notice_count} notices.");

        return self::SUCCESS;
    }
}
