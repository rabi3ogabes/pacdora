import { Link, router } from '@inertiajs/react';
import { ArrowRight, CheckCircle2, FileSearch, ImageIcon, Loader2, Play, Radar } from 'lucide-react';
import { useState } from 'react';
import Layout from '@/components/Layout';
import { Button, Card, EmptyState, LinkButton, PageHeader, ProgressBar, ScorePill, ScoreRing, SeverityBadge, Table, Td, Th } from '@/components/ui';
import { api, cn, formatNumber, scoreTone, timeAgo } from '@/lib/utils';

const health = { good: ['Healthy', 'text-emerald-700'], ok: ['Needs attention', 'text-amber-700'], bad: ['At risk', 'text-red-700'] } as const;
import { usePoll } from '@/lib/usePoll';
import type { AuditSummary, ReportRow } from '@/types';

interface Progress { id: number; status: string; done: number; total: number }
interface Props {
    audit: AuditSummary | null; running: Progress | null; failed: string | null;
    history: { score: number; critical: number; date: string | null }[]; worst: ReportRow[];
}

const typeLabels: Record<string, string> = { home: 'Home', listing: 'Listings', category: 'Categories', mockup: 'Mockups', page: 'Pages', tag: 'Tags' };
const groupLabels: Record<string, string> = { meta: 'Titles & meta', content: 'Content', images: 'Images', links: 'Links', technical: 'Technical', social: 'Social sharing', schema: 'Structured data' };

function Trend({ history }: { history: Props['history'] }) {
    if (history.length < 2) return <p className="text-sm text-ink-3">Run a second audit to see the trend.</p>;
    const w = 320, h = 72, pad = 6;
    const x = (i: number) => pad + (i * (w - pad * 2)) / (history.length - 1);
    const y = (score: number) => pad + ((100 - score) * (h - pad * 2)) / 100;
    const points = history.map((p, i) => `${x(i)},${y(p.score)}`).join(' ');
    const first = history[0].score, last = history[history.length - 1].score;
    return (
        <div>
            <svg viewBox={`0 0 ${w} ${h}`} className="h-[72px] w-full" role="img" aria-label={`Score moved from ${first} to ${last} over the last ${history.length} audits`}>
                <polyline points={points} fill="none" stroke="#a67c37" strokeWidth="2" strokeLinejoin="round" strokeLinecap="round" />
                {history.map((p, i) => <circle key={i} cx={x(i)} cy={y(p.score)} r={i === history.length - 1 ? 3.5 : 2} fill="#a67c37"><title>{`${p.date}: ${p.score}`}</title></circle>)}
            </svg>
            <p className="mt-1 text-xs text-ink-3">{history.length} audits · {last === first ? 'no change' : `${last > first ? '+' : ''}${last - first} points`} since {history[0].date}</p>
        </div>
    );
}

export default function Index({ audit, running, failed, history, worst }: Props) {
    const [progress, setProgress] = useState<Progress | null>(running);
    const [starting, setStarting] = useState(false);
    const active = !!progress && (progress.status === 'pending' || progress.status === 'running');

    usePoll(active, 1500, async () => {
        try {
            const next = await api<Progress>('/admin/seo/status', undefined, 'GET');
            if (next.status === 'pending' || next.status === 'running') setProgress(next);
            else { setProgress(null); router.reload(); }
        } catch { /* transient; the next tick retries */ }
    });

    const run = () => {
        setStarting(true);
        router.post('/admin/seo/audits', {}, {
            preserveScroll: true,
            onSuccess: (page) => setProgress((page.props as unknown as Props).running ?? { id: 0, status: 'pending', done: 0, total: 0 }),
            onFinish: () => setStarting(false),
        });
    };

    const runButton = <Button onClick={run} loading={starting || active} disabled={active}><Play className="size-4" /> {audit ? 'Run new audit' : 'Run first audit'}</Button>;
    const groups = audit ? Object.entries(audit.issues.reduce<Record<string, typeof audit.issues>>((acc, issue) => { (acc[issue.group] ??= []).push(issue); return acc; }, {})) : [];

    return (
        <Layout title="SEO audit">
            <PageHeader title="SEO audit" description="Every public page is rendered and checked the way a search engine sees it: meta, content, images, links, structured data and indexability."
                actions={<>{audit && <LinkButton href="/admin/seo/pages"><FileSearch className="size-4" /> All pages</LinkButton>}{runButton}</>} />

            {active && (
                <Card className="mb-6">
                    <div className="flex items-center gap-3" aria-live="polite">
                        <Loader2 className="size-5 animate-spin text-gold" />
                        <p className="font-medium">{progress!.total ? `Auditing… ${formatNumber(progress!.done)} of ${formatNumber(progress!.total)} pages` : 'Starting audit…'}</p>
                    </div>
                    <ProgressBar value={progress!.total ? (progress!.done / progress!.total) * 100 : 4} className="mt-4" />
                </Card>
            )}
            {failed && !active && <div role="alert" className="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">The last audit did not finish: {failed} Run it again.</div>}

            {!audit ? (
                !active && <Card><EmptyState icon={<Radar className="size-6" />} title="No audit yet" text="Run an audit to see which pages need fixing and where content or images should be improved." action={runButton} /></Card>
            ) : (
                <div className="space-y-6">
                    <div className="grid gap-6 lg:grid-cols-[320px_minmax(0,1fr)]">
                        <Card>
                            <div className="flex items-center gap-5">
                                <ScoreRing score={audit.score} size={104} />
                                <div>
                                    <p className="text-sm text-ink-3">Site health</p>
                                    <p className={cn('text-lg font-semibold', health[scoreTone(audit.score)][1])}>{health[scoreTone(audit.score)][0]}</p>
                                    <p className="mt-1 text-xs text-ink-3">{formatNumber(audit.pages)} pages · {audit.finished_at ? timeAgo(audit.finished_at) : ''}</p>
                                </div>
                            </div>
                            <div className="mt-6 border-t border-line pt-5"><Trend history={history} /></div>
                        </Card>

                        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                            {([['critical', 'Critical', 'Blocks ranking or indexing', audit.critical], ['warning', 'Warnings', 'Hurts visibility', audit.warning], ['notice', 'Notices', 'Polish', audit.notice]] as const).map(([key, label, hint, count]) => (
                                <Link key={key} href={`/admin/seo/pages?severity=${key}`} className="group rounded-2xl border border-line bg-white p-5 transition hover:border-ink-3">
                                    <SeverityBadge severity={key} />
                                    <p className="mt-3 text-3xl font-semibold tabular-nums">{formatNumber(count)}</p>
                                    <p className="mt-1 text-[13px] text-ink-3">{hint}</p>
                                    <span className="mt-3 inline-flex items-center gap-1 text-xs font-medium text-ink-2 group-hover:text-gold">{label} <ArrowRight className="size-3" /></span>
                                </Link>
                            ))}
                            <Link href="/admin/seo/images" className="group rounded-2xl border border-line bg-white p-5 transition hover:border-ink-3">
                                <span className="inline-flex items-center gap-1.5 rounded-md bg-paper-2 px-2 py-0.5 text-xs font-medium text-ink-2"><ImageIcon className="size-3.5" /> Images</span>
                                <p className="mt-3 text-3xl font-semibold tabular-nums">{formatNumber(audit.images.flagged)}</p>
                                <p className="mt-1 text-[13px] text-ink-3">of {formatNumber(audit.images.total)} need work</p>
                                <span className="mt-3 inline-flex items-center gap-1 text-xs font-medium text-ink-2 group-hover:text-gold">Image report <ArrowRight className="size-3" /></span>
                            </Link>
                            <div className="rounded-2xl border border-line bg-white p-5 sm:col-span-2 xl:col-span-4">
                                <p className="mb-3 text-[13px] font-medium">Score by page type</p>
                                <div className="grid gap-x-8 gap-y-3 sm:grid-cols-2 xl:grid-cols-3">
                                    {Object.entries(audit.types).map(([type, info]) => (
                                        <Link key={type} href={`/admin/seo/pages?type=${type}`} className="flex items-center gap-3 text-sm hover:text-gold">
                                            <span className="w-24 shrink-0">{typeLabels[type] ?? type}</span>
                                            <ProgressBar value={info.score} className="flex-1" />
                                            <span className="w-16 shrink-0 text-right text-xs tabular-nums text-ink-3">{info.score} · {formatNumber(info.pages)}</span>
                                        </Link>
                                    ))}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)]">
                        <Card title="What to fix" description="Ordered by impact. Open an issue to see every affected page." padded={false}>
                            {audit.issues.length === 0 ? (
                                <div className="flex items-center gap-2 px-5 py-8 text-sm text-emerald-800"><CheckCircle2 className="size-5" /> No issues found. Every audited page passed every check.</div>
                            ) : groups.map(([group, issues]) => (
                                <div key={group} className="border-t border-line first:border-t-0">
                                    <p className="bg-paper px-5 py-2 text-xs font-medium uppercase tracking-wide text-ink-3">{groupLabels[group] ?? group}</p>
                                    <ul>
                                        {issues.map((issue) => (
                                            <li key={issue.code} className="border-t border-line">
                                                <Link href={`/admin/seo/pages?issue=${issue.code}`} className="flex items-start gap-3 px-5 py-3.5 hover:bg-paper/60">
                                                    <SeverityBadge severity={issue.severity} />
                                                    <span className="min-w-0 flex-1">
                                                        <span className="block text-sm font-medium">{issue.title}</span>
                                                        <span className="mt-0.5 block text-[13px] text-ink-3">{issue.fix}</span>
                                                    </span>
                                                    <span className="shrink-0 text-sm tabular-nums text-ink-2">{formatNumber(issue.pages)} {issue.pages === 1 ? 'page' : 'pages'}</span>
                                                </Link>
                                            </li>
                                        ))}
                                    </ul>
                                </div>
                            ))}
                        </Card>

                        <Card title="Pages to fix first" description="Lowest scores in the latest audit." padded={false}
                            actions={<LinkButton href="/admin/seo/pages" size="sm">View all</LinkButton>}>
                            <Table head={<tr><Th>Page</Th><Th>Issues</Th><Th className="text-right">Score</Th></tr>}>
                                {worst.map((row) => (
                                    <tr key={row.id} className="border-t border-line hover:bg-paper/60">
                                        <Td className="w-full max-w-0"><Link href={`/admin/seo/reports/${row.id}`} className="block truncate font-medium hover:text-gold">{row.title || row.path}</Link><div className="truncate text-xs text-ink-3">{row.path}</div></Td>
                                        <Td><div className="flex gap-1.5 whitespace-nowrap">{row.critical > 0 && <SeverityBadge severity="critical" count={row.critical} />}{row.warning > 0 && <SeverityBadge severity="warning" count={row.warning} />}{row.notice > 0 && <SeverityBadge severity="notice" count={row.notice} />}</div></Td>
                                        <Td className="text-right"><ScorePill score={row.score} /></Td>
                                    </tr>
                                ))}
                            </Table>
                        </Card>
                    </div>
                </div>
            )}
        </Layout>
    );
}
