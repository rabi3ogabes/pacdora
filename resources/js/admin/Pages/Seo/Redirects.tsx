import { router, useForm } from '@inertiajs/react';
import { ArrowRight, CornerDownRight, Search, Trash2 } from 'lucide-react';
import { useEffect, useRef, useState, type FormEvent } from 'react';
import Layout from '@/components/Layout';
import { Badge, Button, Card, ConfirmDialog, EmptyState, Field, Input, PageHeader, Pagination, Select, Table, Td, Th } from '@/components/ui';
import { formatNumber, timeAgo } from '@/lib/utils';
import type { Paginated } from '@/types';

interface Row { id: number; from_path: string; to_path: string; status_code: number; hits: number; is_auto: boolean; created_at: string | null }

export default function Redirects({ redirects, filters }: { redirects: Paginated<Row>; filters: { search: string } }) {
    const form = useForm({ from_path: '', to_path: '', status_code: 301 });
    const [search, setSearch] = useState(filters.search);
    const [removing, setRemoving] = useState<Row | null>(null);
    const first = useRef(true);
    useEffect(() => {
        if (first.current) { first.current = false; return; }
        const timer = window.setTimeout(() => router.get('/admin/redirects', search ? { search } : {}, { preserveState: true, replace: true }), 300);
        return () => window.clearTimeout(timer);
    }, [search]);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/admin/redirects', { preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <Layout title="Redirects">
            <PageHeader title="Redirects" description="Keep rankings and visitors when a URL changes. Renaming a slug creates its redirect automatically." />
            <Card title="Add a redirect" className="mb-6">
                <form onSubmit={submit} className="grid items-start gap-4 lg:grid-cols-[1fr_auto_1fr_150px_auto]" noValidate>
                    <Field label="From (old path)" error={form.errors.from_path}>{(id) => <Input id={id} value={form.data.from_path} onChange={(e) => form.setData('from_path', e.target.value)} placeholder="/old-page" />}</Field>
                    <ArrowRight className="mt-9 hidden size-4 text-ink-3 lg:block" />
                    <Field label="To (new path)" error={form.errors.to_path}>{(id) => <Input id={id} value={form.data.to_path} onChange={(e) => form.setData('to_path', e.target.value)} placeholder="/mockups/mailer-boxes" />}</Field>
                    <Field label="Type" error={form.errors.status_code}>
                        {(id) => <Select id={id} value={form.data.status_code} onChange={(e) => form.setData('status_code', Number(e.target.value))}><option value={301}>301 Permanent</option><option value={302}>302 Temporary</option></Select>}
                    </Field>
                    <Button type="submit" loading={form.processing} className="lg:mt-[26px]">Add</Button>
                </form>
            </Card>

            <Card padded={false}>
                <div className="border-b border-line p-4">
                    <div className="relative max-w-sm">
                        <Search className="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-ink-3" />
                        <Input type="search" aria-label="Search redirects" value={search} onChange={(e) => setSearch(e.target.value)} placeholder="Search paths" className="pl-9" />
                    </div>
                </div>
                {redirects.data.length === 0 ? (
                    <EmptyState icon={<CornerDownRight className="size-6" />} title={filters.search ? 'No redirects match' : 'No redirects yet'} text={filters.search ? 'Try a different search.' : 'Redirects appear here when you add one or rename a URL.'} />
                ) : (
                    <>
                        <Table head={<tr><Th>From</Th><Th>To</Th><Th>Type</Th><Th className="text-right">Hits</Th><Th>Added</Th><Th /></tr>}>
                            {redirects.data.map((row) => (
                                <tr key={row.id} className="border-t border-line hover:bg-paper/60">
                                    <Td className="max-w-xs break-all font-medium">{row.from_path}</Td>
                                    <Td className="max-w-xs break-all text-ink-2">{row.to_path}</Td>
                                    <Td><span className="inline-flex gap-1.5"><Badge>{row.status_code}</Badge>{row.is_auto && <Badge tone="gold">Auto</Badge>}</span></Td>
                                    <Td className="text-right tabular-nums">{formatNumber(row.hits)}</Td>
                                    <Td className="text-ink-3">{row.created_at ? timeAgo(row.created_at) : '—'}</Td>
                                    <Td className="text-right"><button type="button" onClick={() => setRemoving(row)} className="inline-grid size-8 place-items-center rounded-lg text-ink-3 hover:bg-red-50 hover:text-red-700" aria-label={`Remove redirect from ${row.from_path}`}><Trash2 className="size-4" /></button></Td>
                                </tr>
                            ))}
                        </Table>
                        <div className="border-t border-line px-5 py-3"><Pagination page={redirects} /></div>
                    </>
                )}
            </Card>
            <ConfirmDialog open={!!removing} onClose={() => setRemoving(null)} title="Remove this redirect?" confirmLabel="Remove"
                text={removing ? `${removing.from_path} will return 404 again.` : ''}
                onConfirm={() => removing && router.delete(`/admin/redirects/${removing.id}`, { preserveScroll: true, onFinish: () => setRemoving(null) })} />
        </Layout>
    );
}
