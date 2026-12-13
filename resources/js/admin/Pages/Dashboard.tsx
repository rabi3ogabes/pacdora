import { Link } from '@inertiajs/react';
import { ArrowRight, Boxes, Eye, FileWarning, FolderTree, ImageOff, Plus, SearchX } from 'lucide-react';
import type { ReactNode } from 'react';
import Layout from '@/components/Layout';
import { Badge, Card, EmptyState, LinkButton, PageHeader, ProgressBar, ScoreRing, SeverityBadge, StatusBadge } from '@/components/ui';
import { formatNumber, timeAgo } from '@/lib/utils';
import type { IssueSummary } from '@/types';

interface Row { id: number; title: string; status: string; thumb: string | null; views: number; completeness: number; updated_at: string }
interface Props {
    stats: Record<'mockups' | 'published' | 'drafts' | 'review' | 'categories' | 'views' | 'missing_cover' | 'missing_content' | 'missing_seo', number>;
    audit: { id: number; score: number; critical: number; warning: number; notice: number; pages: number; finished_at: string; top_issues: IssueSummary[] } | null;
    history: { score: number; date: string }[];
    recent: Row[];
    attention: Row[];
    top: Row[];
    imports: { id: number; label: string; status: string; created: number; failed: number; created_at: string }[];
}

function Stat({ icon, label, value, sub }: { icon: ReactNode; label: string; value: string; sub?: string }) {
    return (
        <div className="rounded-2xl border border-line bg-white p-5">
            <div className="flex items-center gap-2 text-[13px] text-ink-3">{icon}{label}</div>
            <p className="mt-3 font-display text-3xl font-medium tabular-nums tracking-tight">{value}</p>
            {sub && <p className="mt-1 text-[13px] text-ink-3">{sub}</p>}
        </div>
    );
}

function Sparkline({ points }: { points: number[] }) {
    if (points.length < 2) return null;
    const w = 220, h = 44;
    const coords = points.map((p, i) => `${(i / (points.length - 1)) * w},${h - 4 - (p / 100) * (h - 8)}`).join(' ');
    return (
        <svg viewBox={`0 0 ${w} ${h}`} className="h-11 w-full" role="img" aria-label={`SEO score trend: ${points.join(', ')}`} preserveAspectRatio="none">
            <polyline points={coords} fill="none" stroke="#a67c37" strokeWidth="2" strokeLinejoin="round" strokeLinecap="round" vectorEffect="non-scaling-stroke" />
        </svg>
    );
}

function MockupRow({ row }: { row: Row }) {
    return (
        <li>
            <Link href={`/admin/mockups/${row.id}/edit`} className="flex items-center gap-3 px-5 py-3 transition hover:bg-paper/70">
                <span className="size-11 shrink-0 overflow-hidden rounded-lg bg-paper-2">{row.thumb && <img src={row.thumb} alt="" className="size-full object-cover" loading="lazy" />}</span>
                <span className="min-w-0 flex-1">
                    <span className="block truncate text-sm font-medium">{row.title}</span>
                    <span className="mt-1 flex items-center gap-2"><ProgressBar value={row.completeness} className="max-w-24" /><span className="text-xs tabular-nums text-ink-3">{row.completeness}% complete</span></span>
                </span>
                <StatusBadge status={row.status} />
            </Link>
        </li>
    );
}

export default function Dashboard({ stats, audit, history, recent, attention, top, imports }: Props) {
    const gaps = [
        { count: stats.missing_content, label: 'without page content', href: '/admin/mockups?quality=missing_content', icon: FileWarning },
        { count: stats.missing_seo, label: 'without SEO title or description', href: '/admin/mockups?quality=missing_seo', icon: SearchX },
        { count: stats.missing_cover, label: 'without a cover image', href: '/admin/mockups?quality=missing_cover', icon: ImageOff },
    ].filter((g) => g.count > 0);

    return (
        <Layout title="Dashboard">
            <PageHeader
                title="Dashboard" description="The state of your catalogue and its search health at a glance."
                actions={<><LinkButton href="/admin/imports">Import</LinkButton><LinkButton href="/admin/mockups/create" variant="primary"><Plus className="size-4" /> New mockup</LinkButton></>}
            />

            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <Stat icon={<Boxes className="size-4" />} label="Mockups" value={formatNumber(stats.mockups)} sub={`${formatNumber(stats.published)} published · ${formatNumber(stats.drafts + stats.review)} in progress`} />
                <Stat icon={<FolderTree className="size-4" />} label="Categories" value={formatNumber(stats.categories)} />
                <Stat icon={<Eye className="size-4" />} label="Page views" value={formatNumber(stats.views)} sub="All mockup pages, all time" />
                <Link href="/admin/seo" className="flex items-center gap-4 rounded-2xl border border-line bg-white p-5 transition hover:border-ink-3">
                    <ScoreRing score={audit?.score ?? null} size={68} label="Site SEO score" />
                    <div className="min-w-0 flex-1">
                        <p className="text-[13px] text-ink-3">SEO health</p>
                        {audit ? <Sparkline points={history.map((h) => h.score)} /> : <p className="mt-1 text-sm">Run your first audit</p>}
                        {audit && <p className="text-xs text-ink-3">Audited {timeAgo(audit.finished_at)}</p>}
                    </div>
                </Link>
            </div>

            <div className="mt-6 grid gap-6 xl:grid-cols-3">
                <div className="space-y-6 xl:col-span-2">
                    <Card title="Needs attention" description="Fix these to lift quality and rankings." padded={false}
                        actions={<Link href="/admin/mockups?quality=missing_content" className="inline-flex items-center gap-1 text-[13px] text-ink-2 hover:text-ink">View all <ArrowRight className="size-3.5" /></Link>}>
                        {gaps.length > 0 && (
                            <div className="grid gap-3 border-b border-line p-5 sm:grid-cols-3">
                                {gaps.map((gap) => (
                                    <Link key={gap.label} href={gap.href} className="rounded-xl bg-amber-50/70 p-4 transition hover:bg-amber-50">
                                        <gap.icon className="size-4 text-amber-700" />
                                        <p className="mt-2 text-2xl font-semibold tabular-nums">{formatNumber(gap.count)}</p>
                                        <p className="text-[13px] text-ink-2">mockups {gap.label}</p>
                                    </Link>
                                ))}
                            </div>
                        )}
                        {attention.length ? <ul className="divide-y divide-line">{attention.map((row) => <MockupRow key={row.id} row={row} />)}</ul>
                            : <EmptyState title="Everything is in good shape" text="Every mockup has a cover, content and SEO fields." />}
                    </Card>

                    <Card title="Recently updated" padded={false}>
                        {recent.length ? <ul className="divide-y divide-line">{recent.map((row) => <MockupRow key={row.id} row={row} />)}</ul>
                            : <EmptyState icon={<Boxes className="size-5" />} title="No mockups yet" text="Create your first mockup or import a catalogue file." action={<LinkButton href="/admin/mockups/create" variant="primary">New mockup</LinkButton>} />}
                    </Card>
                </div>

                <div className="space-y-6">
                    <Card title="Top SEO issues" actions={audit && <Link href="/admin/seo/pages" className="text-[13px] text-ink-2 hover:text-ink">Open audit</Link>}>
                        {!audit ? (
                            <div className="text-center">
                                <p className="text-sm text-ink-3">No audit has run yet. The audit crawls every public page and lists exactly what to fix.</p>
                                <LinkButton href="/admin/seo" variant="primary" className="mt-4">Go to SEO Center</LinkButton>
                            </div>
                        ) : audit.top_issues.length === 0 ? (
                            <p className="text-sm text-ink-3">No issues found across {audit.pages} pages.</p>
                        ) : (
                            <ul className="space-y-3">
                                {audit.top_issues.map((issue) => (
                                    <li key={issue.code}>
                                        <Link href={`/admin/seo/pages?issue=${issue.code}`} className="flex items-start justify-between gap-3 text-sm hover:underline">
                                            <span>{issue.title}</span>
                                            <span className="flex shrink-0 items-center gap-2"><span className="tabular-nums text-ink-3">{issue.pages}</span><SeverityBadge severity={issue.severity} /></span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Card>

                    <Card title="Most viewed" padded={false}>
                        {top.length ? (
                            <ul className="divide-y divide-line">
                                {top.map((row, i) => (
                                    <li key={row.id}>
                                        <Link href={`/admin/mockups/${row.id}/edit`} className="flex items-center gap-3 px-5 py-2.5 text-sm hover:bg-paper/70">
                                            <span className="w-4 text-xs tabular-nums text-ink-3">{i + 1}</span>
                                            <span className="min-w-0 flex-1 truncate">{row.title}</span>
                                            <span className="tabular-nums text-ink-3">{formatNumber(row.views)}</span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        ) : <p className="p-5 text-sm text-ink-3">Views appear here once visitors arrive.</p>}
                    </Card>

                    {imports.length > 0 && (
                        <Card title="Recent imports" padded={false}>
                            <ul className="divide-y divide-line">
                                {imports.map((run) => (
                                    <li key={run.id}>
                                        <Link href={`/admin/imports/${run.id}`} className="flex items-center justify-between gap-3 px-5 py-3 text-sm hover:bg-paper/70">
                                            <span className="min-w-0"><span className="block truncate">{run.label}</span><span className="text-xs text-ink-3">{run.created} created · {timeAgo(run.created_at)}</span></span>
                                            {run.failed > 0 ? <Badge tone="amber">{run.failed} failed</Badge> : <StatusBadge status={run.status} />}
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </Card>
                    )}
                </div>
            </div>
        </Layout>
    );
}
