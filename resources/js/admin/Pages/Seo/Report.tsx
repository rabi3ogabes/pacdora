import { router } from '@inertiajs/react';
import { CheckCircle2, ExternalLink, Pencil, RefreshCw } from 'lucide-react';
import { useState } from 'react';
import Layout from '@/components/Layout';
import { Badge, Button, Card, LinkButton, PageHeader, ScoreRing, SeverityBadge } from '@/components/ui';
import { cn, formatNumber, timeAgo } from '@/lib/utils';
import type { ReportRow, SeoIssue, Severity } from '@/types';
import { ImageRow, type AuditImage } from './Images';
import { typeLabels } from './Pages';

interface Metrics {
    status?: number; title?: string; title_length?: number; description?: string | null; description_length?: number; h1?: string | null;
    canonical?: string | null; robots?: string | null; noindex?: boolean; word_count?: number; outline?: { level: number; text: string }[];
    schema_types?: string[]; og?: Record<string, string>; image_count?: number; internal_links?: number; content_links?: number;
    response_ms?: number; html_kb?: number; focus_keyword?: string | null;
}
interface Report extends ReportRow { status_code: number; metrics: Metrics; issues: SeoIssue[]; images: AuditImage[]; checked_at: string | null; is_latest: boolean }

const order: Severity[] = ['critical', 'warning', 'notice'];

function Fact({ label, value, tone }: { label: string; value: React.ReactNode; tone?: 'bad' }) {
    return <div className="flex justify-between gap-4 py-2 text-sm"><dt className="shrink-0 text-ink-3">{label}</dt><dd className={cn('min-w-0 break-words text-right', tone === 'bad' && 'text-red-700')}>{value ?? '—'}</dd></div>;
}

export default function Report({ report }: { report: Report }) {
    const [checking, setChecking] = useState(false);
    const m = report.metrics;
    const issues = [...report.issues].sort((a, b) => order.indexOf(a.severity) - order.indexOf(b.severity));
    const recheck = () => {
        setChecking(true);
        router.post(`/admin/seo/reports/${report.id}/recheck`, {}, { onFinish: () => setChecking(false) });
    };

    return (
        <Layout title={`SEO report: ${report.title ?? report.path}`}>
            <PageHeader title={report.title || report.path} back={{ href: '/admin/seo/pages', label: 'Audited pages' }}
                description={<span className="inline-flex flex-wrap items-center gap-2"><Badge>{typeLabels[report.type] ?? report.type}</Badge><span>{report.path}</span>{report.checked_at && <span>· checked {timeAgo(report.checked_at)}</span>}</span>}
                actions={<>
                    <LinkButton href={report.path} external><ExternalLink className="size-4" /> View page</LinkButton>
                    {report.edit_url && <LinkButton href={report.edit_url}><Pencil className="size-4" /> Edit</LinkButton>}
                    {report.is_latest && <Button onClick={recheck} loading={checking}><RefreshCw className="size-4" /> Re-check</Button>}
                </>} />
            {!report.is_latest && <div className="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">This report is from an older audit. Open the page from the latest audit to re-check it.</div>}

            <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
                <div className="space-y-6">
                    <Card title={issues.length ? `${issues.length} ${issues.length === 1 ? 'issue' : 'issues'} to fix` : 'Issues'} padded={false}>
                        {issues.length === 0 ? (
                            <div className="flex items-center gap-2 px-5 py-8 text-sm text-emerald-800"><CheckCircle2 className="size-5" /> This page passed every check.</div>
                        ) : (
                            <ul>
                                {issues.map((issue, i) => (
                                    <li key={`${issue.code}-${i}`} className="border-t border-line px-5 py-4 first:border-t-0">
                                        <div className="flex items-start gap-3">
                                            <SeverityBadge severity={issue.severity} />
                                            <div className="min-w-0 flex-1">
                                                <p className="text-sm font-medium">{issue.title}</p>
                                                {issue.detail && <p className="mt-0.5 text-[13px] text-ink-2">{issue.detail}</p>}
                                                <p className="mt-1.5 text-[13px] text-ink-3"><span className="font-medium text-ink-2">How to fix:</span> {issue.fix}</p>
                                                {issue.items && issue.items.length > 0 && (
                                                    <ul className="mt-2 space-y-1 rounded-lg bg-paper p-3 text-xs text-ink-2">{issue.items.map((item, n) => <li key={n} className="break-all">{item}</li>)}</ul>
                                                )}
                                            </div>
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Card>

                    {report.images.length > 0 && (
                        <Card title={`Images (${report.images.length})`} padded={false}>
                            <ul className="divide-y divide-line px-5">{report.images.map((image, i) => <ImageRow key={i} image={image} />)}</ul>
                        </Card>
                    )}

                    {m.outline && m.outline.length > 0 && (
                        <Card title="Heading outline" description="How search engines read the structure of this page.">
                            <ul className="space-y-1.5">
                                {m.outline.map((h, i) => (
                                    <li key={i} className="flex items-baseline gap-2 text-sm" style={{ paddingLeft: (h.level - 1) * 18 }}>
                                        <span className="w-7 shrink-0 text-[11px] font-semibold uppercase text-ink-3">H{h.level}</span><span className={cn(h.level === 1 && 'font-medium')}>{h.text}</span>
                                    </li>
                                ))}
                            </ul>
                        </Card>
                    )}
                </div>

                <aside className="space-y-6">
                    <Card>
                        <div className="flex items-center gap-5">
                            <ScoreRing score={report.score} size={88} />
                            <div className="space-y-1.5">
                                {order.map((severity) => <div key={severity}><SeverityBadge severity={severity} count={report[severity]} /></div>)}
                            </div>
                        </div>
                    </Card>

                    <Card title="Search result preview">
                        <p className="truncate text-xs text-ink-3">{m.canonical ?? report.path}</p>
                        <p className="mt-1 text-[17px] leading-snug text-[#1a0dab]">{m.title || <span className="italic text-red-700">No title</span>}</p>
                        <p className="mt-1 text-[13px] leading-relaxed text-ink-2">{m.description || <span className="italic text-ink-3">No meta description — search engines will pick their own excerpt.</span>}</p>
                    </Card>

                    <Card title="Facts">
                        <dl className="divide-y divide-line">
                            <Fact label="HTTP status" value={report.status_code} tone={report.status_code !== 200 ? 'bad' : undefined} />
                            <Fact label="Title length" value={m.title_length !== undefined ? `${m.title_length} characters` : null} />
                            <Fact label="Description length" value={m.description_length !== undefined ? `${m.description_length} characters` : null} />
                            <Fact label="H1" value={m.h1} />
                            <Fact label="Focus keyword" value={m.focus_keyword} />
                            <Fact label="Words" value={m.word_count !== undefined ? formatNumber(m.word_count) : null} />
                            <Fact label="Indexable" value={m.noindex ? 'No (noindex)' : 'Yes'} tone={m.noindex ? 'bad' : undefined} />
                            <Fact label="Internal links" value={m.internal_links} />
                            <Fact label="Images" value={m.image_count} />
                            <Fact label="Structured data" value={m.schema_types?.length ? m.schema_types.join(', ') : 'None'} />
                            <Fact label="Social image" value={m.og?.['og:image'] ? 'Set' : 'Missing'} tone={m.og?.['og:image'] ? undefined : 'bad'} />
                            <Fact label="HTML size" value={m.html_kb !== undefined ? `${m.html_kb} KB` : null} />
                            <Fact label="Server render" value={m.response_ms !== undefined ? `${m.response_ms} ms` : null} />
                        </dl>
                    </Card>
                </aside>
            </div>
        </Layout>
    );
}
