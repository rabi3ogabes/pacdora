<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ImportRun;
use App\Models\Mockup;
use App\Models\SeoAudit;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $audit = SeoAudit::latestCompleted();
        $row = fn (Mockup $m) => [
            'id' => $m->id, 'title' => $m->title, 'status' => $m->status, 'thumb' => $m->coverThumbUrl(),
            'views' => $m->views, 'completeness' => $m->completeness(), 'updated_at' => $m->updated_at?->toIso8601String(),
        ];

        return Inertia::render('Dashboard', [
            'stats' => [
                'mockups' => Mockup::count(),
                'published' => Mockup::where('status', 'published')->count(),
                'drafts' => Mockup::where('status', 'draft')->count(),
                'review' => Mockup::where('status', 'review')->count(),
                'categories' => Category::count(),
                'views' => (int) Mockup::sum('views'),
                'missing_cover' => Mockup::whereNull('cover_path')->count(),
                'missing_content' => Mockup::where(fn ($q) => $q->whereNull('content')->orWhere('content', ''))->count(),
                'missing_seo' => Mockup::where(fn ($q) => $q->whereNull('seo_description')->orWhereNull('seo_title'))->count(),
            ],
            'audit' => $audit ? [
                'id' => $audit->id, 'score' => $audit->score, 'critical' => $audit->critical_count, 'warning' => $audit->warning_count,
                'notice' => $audit->notice_count, 'pages' => $audit->pages_total, 'finished_at' => $audit->finished_at?->toIso8601String(),
                'top_issues' => array_slice($audit->summary['issues'] ?? [], 0, 5),
            ] : null,
            'history' => SeoAudit::where('status', 'completed')->latest('id')->limit(12)->get(['id', 'score', 'finished_at'])
                ->reverse()->values()->map(fn ($a) => ['score' => $a->score, 'date' => $a->finished_at?->toDateString()]),
            'recent' => Mockup::latest('updated_at')->limit(6)->get()->map($row),
            'attention' => Mockup::where(fn ($q) => $q->whereNull('cover_path')->orWhereNull('content')->orWhere('content', '')->orWhereNull('seo_description'))
                ->orderByRaw("status = 'published' desc")->latest('updated_at')->limit(6)->get()->map($row),
            'top' => Mockup::where('views', '>', 0)->orderByDesc('views')->limit(5)->get()->map($row),
            'imports' => ImportRun::latest('id')->limit(3)->get()->map(fn (ImportRun $r) => [
                'id' => $r->id, 'label' => $r->label, 'status' => $r->status, 'created' => $r->created_count, 'failed' => $r->failed_count,
                'created_at' => $r->created_at?->toIso8601String(),
            ]),
        ]);
    }
}
