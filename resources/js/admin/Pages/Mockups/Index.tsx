import { Link, router } from '@inertiajs/react';
import { Boxes, ExternalLink, Plus, Search, Sparkles, Star } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import Layout from '@/components/Layout';
import { Badge, Button, Card, ConfirmDialog, EmptyState, Input, LinkButton, PageHeader, Pagination, ProgressBar, Select, StatusBadge, Table, Td, Th } from '@/components/ui';
import { cn, formatNumber, timeAgo } from '@/lib/utils';
import type { Option, Paginated } from '@/types';

interface Row {
    id: number; title: string; status: string; category: string | null; thumb: string | null; is_featured: boolean; is_premium: boolean;
    views: number; completeness: number; public_url: string; updated_at: string;
}
interface Filters { search?: string; status?: string; category?: number; quality?: string; sort?: string }
interface Props { mockups: Paginated<Row>; filters: Filters; categories: Option[]; counts: Record<string, number> }

const tabs = [['', 'All', 'all'], ['published', 'Published', 'published'], ['review', 'In review', 'review'], ['draft', 'Drafts', 'draft']] as const;

export default function Index({ mockups, filters, categories, counts }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [selected, setSelected] = useState<number[]>([]);
    const [confirm, setConfirm] = useState(false);
    const [busy, setBusy] = useState(false);
    const first = useRef(true);

    const visit = (patch: Partial<Filters>) => {
        const next = { ...filters, ...patch };
        const query = Object.fromEntries(Object.entries(next).filter(([, v]) => v !== undefined && v !== '' && v !== null));
        router.get('/admin/mockups', query as never, { preserveState: true, preserveScroll: true, replace: true });
    };

    // Debounced search so typing does not fire a request per keystroke.
    useEffect(() => {
        if (first.current) { first.current = false; return; }
        const timer = setTimeout(() => visit({ search }), 300);
        return () => clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    useEffect(() => setSelected([]), [mockups]);

    const ids = mockups.data.map((m) => m.id);
    const allSelected = ids.length > 0 && ids.every((id) => selected.includes(id));
    const bulk = (action: string) => {
        setBusy(true);
        router.post('/admin/mockups/bulk', { action, ids: selected }, { preserveScroll: true, onFinish: () => { setBusy(false); setConfirm(false); } });
    };
    const hasFilters = Object.keys(filters).length > 0;

    return (
        <Layout title="Mockups">
            <PageHeader title="Mockups" description="Every mockup in your catalogue. Completeness shows how ready each page is for search."
                actions={<><LinkButton href="/admin/imports">Import</LinkButton><LinkButton href="/admin/mockups/create" variant="primary"><Plus className="size-4" /> New mockup</LinkButton></>} />

            <Card padded={false}>
                <div className="flex flex-wrap items-center gap-1 border-b border-line px-3 pt-2">
                    {tabs.map(([value, label, key]) => (
                        <button key={key} onClick={() => visit({ status: value || undefined })}
                            className={cn('-mb-px border-b-2 px-3 py-2.5 text-sm transition', (filters.status ?? '') === value ? 'border-ink font-medium text-ink' : 'border-transparent text-ink-3 hover:text-ink')}>
                            {label} <span className="ml-1 text-xs tabular-nums text-ink-3">{formatNumber(counts[key] ?? 0)}</span>
                        </button>
                    ))}
                </div>

                <div className="flex flex-wrap items-center gap-2 border-b border-line p-3">
                    <label className="relative min-w-52 flex-1">
                        <span className="sr-only">Search mockups</span>
                        <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-3" />
                        <Input value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Search title, summary or tag" className="pl-9" />
                    </label>
                    <Select aria-label="Category" value={filters.category ?? ''} onChange={(e) => visit({ category: e.target.value ? Number(e.target.value) : undefined })} className="w-auto max-w-56">
                        <option value="">All categories</option>
                        {categories.map((c) => <option key={c.id} value={c.id}>{c.label}</option>)}
                    </Select>
                    <Select aria-label="Quality" value={filters.quality ?? ''} onChange={(e) => visit({ quality: e.target.value || undefined })} className="w-auto">
                        <option value="">Any quality</option>
                        <option value="missing_content">Missing content</option>
                        <option value="missing_seo">Missing SEO fields</option>
                        <option value="missing_cover">Missing cover</option>
                        <option value="uncategorised">Uncategorised</option>
                    </Select>
                    <Select aria-label="Sort" value={filters.sort ?? 'updated'} onChange={(e) => visit({ sort: e.target.value === 'updated' ? undefined : e.target.value })} className="w-auto">
                        <option value="updated">Recently updated</option>
                        <option value="title">Title A–Z</option>
                        <option value="views">Most viewed</option>
                    </Select>
                    {hasFilters && <Button variant="ghost" size="sm" onClick={() => { setSearch(''); router.get('/admin/mockups'); }}>Clear</Button>}
                </div>

                {selected.length > 0 && (
                    <div className="flex flex-wrap items-center gap-2 border-b border-line bg-gold-soft/50 px-4 py-2.5">
                        <span className="mr-2 text-sm font-medium">{selected.length} selected</span>
                        <Button size="sm" variant="secondary" disabled={busy} onClick={() => bulk('publish')}>Publish</Button>
                        <Button size="sm" variant="secondary" disabled={busy} onClick={() => bulk('draft')}>Unpublish</Button>
                        <Button size="sm" variant="secondary" disabled={busy} onClick={() => bulk('feature')}>Feature</Button>
                        <Button size="sm" variant="secondary" disabled={busy} onClick={() => bulk('unfeature')}>Unfeature</Button>
                        <Button size="sm" variant="gold" disabled={busy} onClick={() => bulk('generate')}><Sparkles className="size-3.5" /> Generate content</Button>
                        <Button size="sm" variant="danger" disabled={busy} onClick={() => setConfirm(true)} className="ml-auto">Delete</Button>
                    </div>
                )}

                {mockups.data.length === 0 ? (
                    <EmptyState icon={<Boxes className="size-5" />} title={hasFilters ? 'No mockups match these filters' : 'No mockups yet'}
                        text={hasFilters ? 'Try a different search or clear the filters.' : 'Add your first mockup or import a catalogue file.'}
                        action={hasFilters ? undefined : <LinkButton href="/admin/mockups/create" variant="primary">New mockup</LinkButton>} />
                ) : (
                    <Table head={<>
                        <Th className="w-10"><input type="checkbox" aria-label="Select all on this page" checked={allSelected} onChange={() => setSelected(allSelected ? [] : ids)} className="size-4 accent-[#16150f]" /></Th>
                        <Th>Mockup</Th><Th>Status</Th><Th>Completeness</Th><Th className="text-right">Views</Th><Th>Updated</Th><Th />
                    </>}>
                        {mockups.data.map((m) => (
                            <tr key={m.id} className={cn('transition hover:bg-paper/60', selected.includes(m.id) && 'bg-gold-soft/30')}>
                                <Td><input type="checkbox" aria-label={`Select ${m.title}`} checked={selected.includes(m.id)} onChange={() => setSelected(selected.includes(m.id) ? selected.filter((id) => id !== m.id) : [...selected, m.id])} className="size-4 accent-[#16150f]" /></Td>
                                <Td>
                                    <Link href={`/admin/mockups/${m.id}/edit`} className="flex items-center gap-3">
                                        <span className="size-12 shrink-0 overflow-hidden rounded-lg bg-paper-2">{m.thumb && <img src={m.thumb} alt="" loading="lazy" className="size-full object-cover" />}</span>
                                        <span className="min-w-0">
                                            <span className="flex items-center gap-1.5 font-medium">
                                                <span className="max-w-[22rem] truncate">{m.title}</span>
                                                {m.is_featured && <Star className="size-3.5 shrink-0 fill-gold text-gold" aria-label="Featured" />}
                                                {m.is_premium && <Badge tone="gold">Premium</Badge>}
                                            </span>
                                            <span className="text-[13px] text-ink-3">{m.category ?? 'Uncategorised'}</span>
                                        </span>
                                    </Link>
                                </Td>
                                <Td><StatusBadge status={m.status} /></Td>
                                <Td><div className="flex w-32 items-center gap-2"><ProgressBar value={m.completeness} /><span className="w-9 text-xs tabular-nums text-ink-3">{m.completeness}%</span></div></Td>
                                <Td className="text-right tabular-nums text-ink-2">{formatNumber(m.views)}</Td>
                                <Td className="whitespace-nowrap text-ink-3">{timeAgo(m.updated_at)}</Td>
                                <Td>{m.status === 'published' && <a href={m.public_url} target="_blank" rel="noreferrer" aria-label={`View ${m.title} on the site`} className="grid size-8 place-items-center rounded-md text-ink-3 hover:bg-paper-2 hover:text-ink"><ExternalLink className="size-4" /></a>}</Td>
                            </tr>
                        ))}
                    </Table>
                )}
                <Pagination page={mockups} />
            </Card>

            <ConfirmDialog open={confirm} onClose={() => setConfirm(false)} onConfirm={() => bulk('delete')} loading={busy}
                title={`Delete ${selected.length} mockup${selected.length === 1 ? '' : 's'}?`} text="They are removed from the site immediately. Their URLs will return 404 unless you add a redirect." />
        </Layout>
    );
}
