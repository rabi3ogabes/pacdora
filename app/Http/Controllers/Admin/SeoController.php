<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\RunSeoAudit;
use App\Models\Category;
use App\Models\Mockup;
use App\Models\Page;
use App\Models\SeoAudit;
use App\Models\SeoPageReport;
use App\Services\Seo\IssueCatalog;
use App\Services\Seo\SiteAuditor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class SeoController extends Controller
{
    public function index()
    {
        $audit = SeoAudit::latestCompleted();
        $current = SeoAudit::latest('id')->first();

        return Inertia::render('Seo/Index', [
            'audit' => $audit ? $this->presentAudit($audit) : null,
            'running' => $current?->isRunning() ? $this->progress($current) : null,
            'failed' => $current?->status === 'failed' ? $current->error : null,
            'history' => SeoAudit::where('status', 'completed')->latest('id')->limit(12)->get(['id', 'score', 'finished_at', 'critical_count'])
                ->reverse()->values()->map(fn ($a) => ['score' => $a->score, 'critical' => $a->critical_count, 'date' => $a->finished_at?->toDateString()]),
            'worst' => $audit ? $audit->reports()->orderBy('score')->orderByDesc('critical_count')->limit(8)->get()->map(fn ($r) => $this->presentRow($r)) : [],
        ]);
    }

    public function run(Request $request)
    {
        $current = SeoAudit::latest('id')->first();
        // A stale "running" row (crashed worker) must not block new audits forever.
        if ($current?->isRunning() && $current->updated_at->gt(now()->subMinutes(10))) {
            return back()->with('error', 'An audit is already running.');
        }
        SeoAudit::whereIn('status', ['pending', 'running'])->update(['status' => 'failed', 'error' => 'Interrupted.']);

        $audit = SeoAudit::create(['user_id' => $request->user()->id, 'status' => 'pending']);
        RunSeoAudit::dispatchAfterResponse($audit);

        return back()->with('success', 'Audit started. This page updates as it runs.');
    }

    public function status()
    {
        $current = SeoAudit::latest('id')->first();

        return response()->json($current ? $this->progress($current) : ['status' => 'none']);
    }

    public function pages(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::in(['home', 'listing', 'category', 'mockup', 'page', 'tag'])],
            'severity' => ['nullable', Rule::in(['critical', 'warning', 'notice', 'clean'])],
            'issue' => ['nullable', Rule::in(array_keys(IssueCatalog::ISSUES))],
        ]);
        $audit = SeoAudit::latestCompleted();

        $reports = $audit
            ? $audit->reports()
                ->when($filters['search'] ?? null, fn ($q, $s) => $q->where(fn ($w) => $w->where('path', 'like', "%{$s}%")->orWhere('title', 'like', "%{$s}%")))
                ->when($filters['type'] ?? null, fn ($q, $t) => $q->where('page_type', $t))
                ->when($filters['issue'] ?? null, fn ($q, $code) => $q->where('issues', 'like', '%"code":"'.$code.'"%'))
                ->when($filters['severity'] ?? null, fn ($q, $s) => match ($s) {
                    'clean' => $q->where('critical_count', 0)->where('warning_count', 0)->where('notice_count', 0),
                    default => $q->where($s.'_count', '>', 0),
                })
                ->orderBy('score')->orderByDesc('critical_count')->orderBy('path')
                ->paginate(30)->withQueryString()->through(fn ($r) => $this->presentRow($r))
            : null;

        return Inertia::render('Seo/Pages', [
            'audit' => $audit ? $this->presentAudit($audit) : null,
            'reports' => $reports,
            'filters' => (object) array_filter($filters, fn ($v) => $v !== null && $v !== ''),
        ]);
    }

    public function images(Request $request)
    {
        $audit = SeoAudit::latestCompleted();
        $reports = $audit
            ? $audit->reports()->where('issues', 'like', '%"group":"images"%')->orderBy('score')->paginate(20)->through(fn (SeoPageReport $r) => [
                ...$this->presentRow($r),
                'images' => collect($r->images)->filter(fn ($i) => ! empty($i['flags']))->values()->take(12),
                'image_issues' => collect($r->issues)->where('group', 'images')->pluck('title')->values(),
            ])
            : null;

        return Inertia::render('Seo/Images', [
            'audit' => $audit ? $this->presentAudit($audit) : null,
            'reports' => $reports,
        ]);
    }

    public function show(SeoPageReport $report)
    {
        return Inertia::render('Seo/Report', [
            'report' => [
                ...$this->presentRow($report),
                'status_code' => $report->status_code,
                'metrics' => $report->metrics ?? [],
                'issues' => $report->issues ?? [],
                'images' => $report->images ?? [],
                'checked_at' => $report->updated_at?->toIso8601String(),
                'is_latest' => $report->seo_audit_id === SeoAudit::latestCompleted()?->id,
            ],
        ]);
    }

    public function recheck(SeoPageReport $report, SiteAuditor $auditor)
    {
        $fresh = $auditor->recheck($report);
        if (! $fresh->exists) {
            return redirect()->route('admin.seo.pages')->with('success', 'That page is no longer public, so it was removed from the report.');
        }

        return redirect()->route('admin.seo.show', $fresh)->with('success', "Re-checked. Score is now {$fresh->score}/100.");
    }

    private function presentAudit(SeoAudit $a): array
    {
        return [
            'id' => $a->id, 'score' => $a->score, 'pages' => $a->pages_total, 'critical' => $a->critical_count, 'warning' => $a->warning_count,
            'notice' => $a->notice_count, 'finished_at' => $a->finished_at?->toIso8601String(),
            'duration' => $a->started_at && $a->finished_at ? (int) $a->started_at->diffInSeconds($a->finished_at) : null,
            'issues' => $a->summary['issues'] ?? [], 'types' => $a->summary['types'] ?? [], 'images' => $a->summary['images'] ?? ['total' => 0, 'flagged' => 0],
            'clean_pages' => $a->reports()->where('critical_count', 0)->where('warning_count', 0)->count(),
        ];
    }

    private function presentRow(SeoPageReport $r): array
    {
        return [
            'id' => $r->id, 'path' => $r->path, 'type' => $r->page_type, 'score' => $r->score, 'title' => $r->title, 'word_count' => $r->word_count,
            'critical' => $r->critical_count, 'warning' => $r->warning_count, 'notice' => $r->notice_count,
            'edit_url' => match ($r->subject_type) {
                (new Mockup)->getMorphClass() => route('admin.mockups.edit', $r->subject_id, false),
                (new Category)->getMorphClass() => route('admin.categories.edit', $r->subject_id, false),
                (new Page)->getMorphClass() => route('admin.pages.edit', $r->subject_id, false),
                default => null,
            },
        ];
    }

    private function progress(SeoAudit $a): array
    {
        return ['id' => $a->id, 'status' => $a->status, 'done' => $a->pages_done, 'total' => $a->pages_total];
    }
}
