import { Link, router } from '@inertiajs/react';
import { FileSearch, Pencil, Search, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import Layout from '@/components/Layout';
import { Badge, Card, EmptyState, Input, LinkButton, PageHeader, Pagination, ScorePill, Select, SeverityBadge, Table, Td, Th } from '@/components/ui';
import { formatNumber, timeAgo } from '@/lib/utils';
import type { AuditSummary, Paginated, ReportRow } from '@/types';

interface Filters { search?: string; type?: string; severity?: string; issue?: string }
interface Props { audit: AuditSummary | null; reports: Paginated<ReportRow> | null; filters: Filters }

export const typeLabels: Record<string, string> = { home: 'Home', listing: 'Listing', category: 'Category', mockup: 'Mockup', page: 'Page', tag: 'Tag' };

export default function Pages({ audit, reports, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const first = useRef(true);
    const apply = (patch: Filters) => {
        const next = Object.fromEntries(Object.entries({ ...filters, ...patch }).filter(([, v]) => v)) as Record<string, string>;
        router.get('/admin/seo/pages', next, { preserveState: true, preserveScroll: true, replace: true });
    };
    useEffect(() => {
        if (first.current) { first.current = false; return; }
        const timer = window.setTimeout(() => apply({ search }), 300);
        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const issue = audit?.issues.find((i) => i.code === filters.issue);
    const filtered = Object.keys(filters).length > 0;

    return (
        <Layout title="Audited pages">
            <PageHeader title="Audited pages" back={{ href: '/admin/seo', label: 'SEO audit' }}
                description={audit ? `${formatNumber(audit.pages)} pages checked ${audit.finished_at ? timeAgo(audit.finished_at) : ''}. Worst scores first.` : undefined} />

            {!audit || !reports ? (
                <Card><EmptyState icon={<FileSearch className="size-6" />} title="No audit yet" text="Run an audit to see a report for every page." action={<LinkButton href="/admin/seo" variant="primary">Go to SEO audit</LinkButton>} /></Card>
            ) : (
                <>
                    {issue && (
                        <div className="mb-4 flex items-start gap-3 rounded-xl border border-line bg-white p-4">
                            <SeverityBadge severity={issue.severity} />
                            <div className="min-w-0 flex-1"><p className="text-sm font-medium">{issue.title}</p><p className="mt-0.5 text-[13px] text-ink-3">{issue.fix}</p></div>
                            <button type="button" onClick={() => apply({ issue: undefined })} className="grid size-7 place-items-center rounded-md text-ink-3 hover:bg-paper-2" aria-label="Clear issue filter"><X className="size-4" /></button>
                        </div>
                    )}
                    <Card padded={false}>
                        <div className="flex flex-wrap items-center gap-3 border-b border-line p-4">
                            <div className="relative min-w-56 flex-1">
                                <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-3" />
                                <Input type="search" aria-label="Search pages" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Search by URL or title" className="pl-9" />
                            </div>
                            <Select aria-label="Page type" value={filters.type ?? ''} onChange={(e) => apply({ type: e.target.value })} className="w-40">
                                <option value="">All types</option>
                                {Object.entries(typeLabels).map(([value, label]) => <option key={value} value={value}>{label}</option>)}
                            </Select>
                            <Select aria-label="Severity" value={filters.severity ?? ''} onChange={(e) => apply({ severity: e.target.value })} className="w-44">
                                <option value="">Any status</option>
                                <option value="critical">Has critical issues</option>
                                <option value="warning">Has warnings</option>
                                <option value="notice">Has notices</option>
                                <option value="clean">No issues</option>
                            </Select>
                            <Select aria-label="Issue" value={filters.issue ?? ''} onChange={(e) => apply({ issue: e.target.value })} className="w-56">
                                <option value="">Any issue</option>
                                {audit.issues.map((i) => <option key={i.code} value={i.code}>{i.title} ({i.pages})</option>)}
                            </Select>
                            {filtered && <button type="button" onClick={() => { setSearch(''); router.get('/admin/seo/pages'); }} className="text-[13px] text-ink-3 underline-offset-2 hover:text-ink hover:underline">Clear</button>}
                        </div>
                        {reports.data.length === 0 ? <EmptyState title="No pages match" text="Try a different filter." /> : (
                            <>
                                <Table head={<tr><Th>Page</Th><Th>Type</Th><Th>Issues</Th><Th className="text-right">Words</Th><Th className="text-right">Score</Th><Th /></tr>}>
                                    {reports.data.map((row) => (
                                        <tr key={row.id} className="border-t border-line hover:bg-paper/60">
                                            <Td><Link href={`/admin/seo/reports/${row.id}`} className="font-medium hover:text-gold">{row.title || row.path}</Link><div className="max-w-md truncate text-xs text-ink-3">{row.path}</div></Td>
                                            <Td><Badge>{typeLabels[row.type] ?? row.type}</Badge></Td>
                                            <Td>
                                                {row.critical + row.warning + row.notice === 0 ? <span className="text-[13px] text-emerald-700">None</span> : (
                                                    <div className="flex gap-1.5">{row.critical > 0 && <SeverityBadge severity="critical" count={row.critical} />}{row.warning > 0 && <SeverityBadge severity="warning" count={row.warning} />}{row.notice > 0 && <SeverityBadge severity="notice" count={row.notice} />}</div>
                                                )}
                                            </Td>
                                            <Td className="text-right tabular-nums text-ink-2">{formatNumber(row.word_count)}</Td>
                                            <Td className="text-right"><ScorePill score={row.score} /></Td>
                                            <Td className="text-right">{row.edit_url && <Link href={row.edit_url} className="inline-grid size-8 place-items-center rounded-lg text-ink-3 hover:bg-paper-2 hover:text-ink" aria-label={`Edit ${row.title ?? row.path}`} title="Edit"><Pencil className="size-4" /></Link>}</Td>
                                        </tr>
                                    ))}
                                </Table>
                                <div className="border-t border-line px-5 py-3"><Pagination page={reports} /></div>
                            </>
                        )}
                    </Card>
                </>
            )}
        </Layout>
    );
}
