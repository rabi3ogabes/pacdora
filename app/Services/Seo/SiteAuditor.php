<?php

namespace App\Services\Seo;

use App\Models\Category;
use App\Models\Mockup;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\SeoAudit;
use App\Models\SeoPageReport;
use App\Models\Tag;
use Illuminate\Support\Collection;

/** Crawls every public URL the site owns, analyses each page, then runs the cross-page checks. */
class SiteAuditor
{
    public function __construct(private InternalRenderer $renderer, private PageAnalyzer $analyzer) {}

    public function run(SeoAudit $audit): SeoAudit
    {
        @set_time_limit(0);
        $targets = $this->targets();
        $audit->update(['status' => 'running', 'started_at' => now(), 'pages_total' => $targets->count(), 'pages_done' => 0, 'error' => null]);

        try {
            $links = [];
            foreach ($targets as $i => $target) {
                $links[$target['path']] = $this->auditTarget($audit, $target);
                if ($i % 5 === 4) {
                    $audit->update(['pages_done' => $i + 1]);
                }
            }
            $audit->update(['pages_done' => $targets->count()]);
            $this->crossChecks($audit, $links);
            $this->finalize($audit);
        } catch (\Throwable $e) {
            report($e);
            $audit->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500), 'finished_at' => now()]);
        }

        return $audit->fresh();
    }

    /** Re-checks one page inside an existing audit (used after an editor fixes something). */
    public function recheck(SeoPageReport $report): SeoPageReport
    {
        $target = $this->targets()->firstWhere('path', $report->path);
        if (! $target) {
            $report->delete();

            return $report;
        }
        $audit = $report->audit;
        $carry = collect($report->issues)->whereIn('code', ['orphan_page'])->values()->all();
        $report->delete();
        $links = $this->auditTarget($audit, $target, $carry);

        // Link health for this page only: known pages reuse their audited status, anything else is rendered.
        $known = $audit->reports()->pluck('status_code', 'path')->all();
        $redirects = Redirect::map();
        $broken = $redirected = [];
        foreach ($links as $link) {
            $status = isset($redirects[strtolower($link)]) ? 301 : ($known[$link] ??= $this->renderer->render($link)['status']);
            if ($status >= 400) {
                $broken[] = $link;
            } elseif ($status >= 300) {
                $redirected[] = $link;
            }
        }
        if ($broken || $redirected) {
            $this->appendIssues($audit, $target['path'], array_filter([
                $broken ? IssueCatalog::make('broken_links', count($broken).' broken link(s).', $broken) : null,
                $redirected ? IssueCatalog::make('redirect_links', count($redirected).' link(s).', $redirected) : null,
            ]));
        }
        $this->duplicateChecks($audit);
        $this->finalize($audit);

        return $audit->reports()->where('path', $target['path'])->firstOrFail();
    }

    /** @return Collection<int, array> */
    public function targets(): Collection
    {
        $targets = collect([
            ['path' => '/', 'type' => 'home'],
            ['path' => '/mockups', 'type' => 'listing'],
        ]);

        Category::published()->orderBy('id')->get()->each(fn (Category $c) => $targets->push([
            'path' => $c->publicPath(), 'type' => 'category', 'subject' => $c, 'focus_keyword' => $c->focus_keyword, 'indexable' => ! $c->noindex,
        ]));

        Mockup::published()->orderBy('id')->limit((int) config('seo.audit_max_pages', 5000))->get()->each(fn (Mockup $m) => $targets->push([
            'path' => $m->publicPath(), 'type' => 'mockup', 'subject' => $m, 'focus_keyword' => $m->focus_keyword, 'indexable' => ! $m->noindex,
            'expects_cover' => true, 'has_cover' => filled($m->cover_path), 'cover_width' => $m->cover_width ?: 0,
        ]));

        Page::where('is_published', true)->orderBy('id')->get()->each(fn (Page $p) => $targets->push([
            'path' => $p->publicPath(), 'type' => 'page', 'subject' => $p, 'focus_keyword' => $p->focus_keyword, 'indexable' => ! $p->noindex,
        ]));

        // Tags with fewer than three mockups are noindexed by design and stay out of the audit.
        Tag::withCount(['mockups' => fn ($q) => $q->published()])->orderBy('id')->get()->where('mockups_count', '>=', 3)
            ->each(fn (Tag $t) => $targets->push(['path' => $t->publicPath(), 'type' => 'tag']));

        return $targets->values();
    }

    private function auditTarget(SeoAudit $audit, array $target, array $carryIssues = []): array
    {
        $rendered = $this->renderer->render($target['path']);
        $result = $this->analyzer->analyze($rendered['html'], [
            ...collect($target)->except('subject')->all(),
            'status' => $rendered['status'],
            'ms' => $rendered['ms'],
        ]);

        $issues = array_merge($result['issues'], $carryIssues);
        $subject = $target['subject'] ?? null;

        SeoPageReport::create([
            'seo_audit_id' => $audit->id,
            'path' => $target['path'],
            'page_type' => $target['type'],
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'status_code' => $rendered['status'],
            'score' => IssueCatalog::score($issues),
            'title' => mb_substr((string) ($result['metrics']['title'] ?? ''), 0, 400),
            'meta_description' => mb_substr((string) ($result['metrics']['description'] ?? ''), 0, 600),
            'h1' => mb_substr((string) ($result['metrics']['h1'] ?? ''), 0, 400),
            'word_count' => $result['metrics']['word_count'] ?? 0,
            ...$this->countColumns($issues),
            'metrics' => $result['metrics'],
            'issues' => $issues,
            'images' => $result['images'],
        ]);

        return $result['links'];
    }

    /** Checks that need the whole crawl: broken links, redirects, orphans and duplicates. */
    private function crossChecks(SeoAudit $audit, array $linksByPage): void
    {
        $known = array_fill_keys(array_keys($linksByPage), 200);
        $redirects = Redirect::map();
        $inbound = [];
        $statusOf = function (string $path) use (&$known, $redirects): int {
            if (isset($redirects[strtolower($path)])) {
                return 301;
            }

            return $known[$path] ??= $this->renderer->render($path)['status'];
        };

        foreach ($linksByPage as $page => $links) {
            $broken = $redirected = [];
            foreach ($links as $link) {
                if ($link !== $page) {
                    $inbound[$link] = ($inbound[$link] ?? 0) + 1;
                }
                $status = $statusOf($link);
                if ($status >= 400) {
                    $broken[] = $link;
                } elseif ($status >= 300) {
                    $redirected[] = $link;
                }
            }
            if ($broken || $redirected) {
                $this->appendIssues($audit, $page, array_filter([
                    $broken ? IssueCatalog::make('broken_links', count($broken).' broken link(s).', $broken) : null,
                    $redirected ? IssueCatalog::make('redirect_links', count($redirected).' link(s).', $redirected) : null,
                ]));
            }
        }

        foreach (array_keys($linksByPage) as $page) {
            if ($page !== '/' && empty($inbound[$page])) {
                $this->appendIssues($audit, $page, [IssueCatalog::make('orphan_page')]);
            }
        }

        $this->duplicateChecks($audit);
    }

    private function duplicateChecks(SeoAudit $audit): void
    {
        $reports = $audit->reports()->where('status_code', '<', 400)->get(['id', 'path', 'title', 'meta_description', 'issues', 'metrics']);

        foreach (['title' => 'title_duplicate', 'meta_description' => 'description_duplicate'] as $column => $code) {
            $groups = $reports->filter(fn ($r) => filled($r->{$column}) && empty($r->metrics['noindex']))->groupBy(fn ($r) => mb_strtolower($r->{$column}));
            foreach ($reports as $report) {
                $group = $groups->get(mb_strtolower((string) $report->{$column}));
                $others = $group ? $group->where('id', '!=', $report->id)->pluck('path')->all() : [];
                $issues = collect($report->issues)->reject(fn ($i) => $i['code'] === $code)->values()->all();
                if ($others && empty($report->metrics['noindex'])) {
                    $issues[] = IssueCatalog::make($code, 'Shared with '.count($others).' other page(s).', $others);
                }
                if ($issues != $report->issues) {
                    $report->issues = $issues;
                    $report->fill(['score' => IssueCatalog::score($issues), ...$this->countColumns($issues)])->save();
                }
            }
        }
    }

    private function appendIssues(SeoAudit $audit, string $path, array $new): void
    {
        $report = $audit->reports()->where('path', $path)->first();
        if (! $report || ! $new) {
            return;
        }
        $issues = array_merge($report->issues ?? [], array_values($new));
        $report->update(['issues' => $issues, 'score' => IssueCatalog::score($issues), ...$this->countColumns($issues)]);
    }

    private function countColumns(array $issues): array
    {
        $c = IssueCatalog::counts($issues);

        return ['critical_count' => $c['critical'], 'warning_count' => $c['warning'], 'notice_count' => $c['notice']];
    }

    private function finalize(SeoAudit $audit): void
    {
        $byCode = [];
        $byType = [];
        $imageStats = ['total' => 0, 'flagged' => 0];

        $audit->reports()->select(['id', 'page_type', 'score', 'issues', 'images'])->chunkById(200, function ($reports) use (&$byCode, &$byType, &$imageStats) {
            foreach ($reports as $report) {
                $byType[$report->page_type]['pages'] = ($byType[$report->page_type]['pages'] ?? 0) + 1;
                $byType[$report->page_type]['score'] = ($byType[$report->page_type]['score'] ?? 0) + $report->score;
                foreach ($report->issues ?? [] as $issue) {
                    $byCode[$issue['code']] ??= ['code' => $issue['code'], 'severity' => $issue['severity'], 'group' => $issue['group'], 'title' => $issue['title'], 'fix' => $issue['fix'], 'pages' => 0];
                    $byCode[$issue['code']]['pages']++;
                }
                foreach ($report->images ?? [] as $image) {
                    $imageStats['total']++;
                    $imageStats['flagged'] += empty($image['flags']) ? 0 : 1;
                }
            }
        });

        $order = ['critical' => 0, 'warning' => 1, 'notice' => 2];
        usort($byCode, fn ($a, $b) => [$order[$a['severity']], -$a['pages']] <=> [$order[$b['severity']], -$b['pages']]);
        foreach ($byType as $type => $row) {
            $byType[$type]['score'] = (int) round($row['score'] / max(1, $row['pages']));
        }

        $audit->update([
            'status' => 'completed',
            'finished_at' => now(),
            'score' => (int) round((float) $audit->reports()->avg('score')),
            'critical_count' => (int) $audit->reports()->sum('critical_count'),
            'warning_count' => (int) $audit->reports()->sum('warning_count'),
            'notice_count' => (int) $audit->reports()->sum('notice_count'),
            'summary' => ['issues' => $byCode, 'types' => $byType, 'images' => $imageStats],
        ]);
    }
}
