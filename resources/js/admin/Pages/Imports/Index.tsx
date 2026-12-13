import { Link, router } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Download, FileUp, Link2, ShieldCheck, UploadCloud } from 'lucide-react';
import { useRef, useState } from 'react';
import Layout from '@/components/Layout';
import { Button, Card, EmptyState, Field, Input, PageHeader, Pagination, Select, StatusBadge, Table, Td, Th, Toggle } from '@/components/ui';
import { api, ApiError, cn, formatNumber, timeAgo } from '@/lib/utils';
import type { Paginated } from '@/types';

export interface Run {
    id: number; label: string; source: string; status: string; total: number; created: number; updated: number; skipped: number; failed: number;
    user: string | null; created_at: string | null; finished_at: string | null;
}
interface Preview {
    total: number; valid: number; error_count: number; errors: { row: number; message: string }[]; categories: string[];
    existing: number; with_images: number; sample: Record<string, unknown>[];
}

export default function Index({ runs, fields }: { runs: Paginated<Run>; fields: string[] }) {
    const [mode, setMode] = useState<'file' | 'feed'>('file');
    const [file, setFile] = useState<File | null>(null);
    const [feedUrl, setFeedUrl] = useState('');
    const [preview, setPreview] = useState<Preview | null>(null);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [checking, setChecking] = useState(false);
    const [starting, setStarting] = useState(false);
    const [dragging, setDragging] = useState(false);
    const [options, setOptions] = useState({ update_existing: true, download_images: true, default_status: 'draft', rights_confirmed: false });
    const input = useRef<HTMLInputElement>(null);

    const source = () => (mode === 'file' ? { file } : { feed_url: feedUrl.trim() });
    const ready = mode === 'file' ? !!file : /^https:\/\/.+/i.test(feedUrl.trim());
    const reset = () => { setPreview(null); setErrors({}); };

    const check = async () => {
        setChecking(true);
        reset();
        try {
            const body = new FormData();
            if (mode === 'file' && file) body.append('file', file);
            else body.append('feed_url', feedUrl.trim());
            const response = await api<{ preview: Preview }>('/admin/imports/preview', body);
            setPreview(response.preview);
        } catch (e) {
            if (e instanceof ApiError && e.errors) setErrors(Object.fromEntries(Object.entries(e.errors).map(([k, v]) => [k, v[0]])));
            else setErrors({ file: e instanceof Error ? e.message : 'The file could not be checked.' });
        } finally {
            setChecking(false);
        }
    };

    const start = () => {
        setStarting(true);
        router.post('/admin/imports', { ...source(), ...options }, {
            forceFormData: true,
            onError: (e) => setErrors(e as Record<string, string>),
            onFinish: () => setStarting(false),
        });
    };

    const tab = (value: 'file' | 'feed', label: string, Icon: typeof FileUp) => (
        <button type="button" role="tab" aria-selected={mode === value} onClick={() => { setMode(value); reset(); }}
            className={cn('flex items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-medium', mode === value ? 'bg-white text-ink shadow-sm' : 'text-ink-3 hover:text-ink')}>
            <Icon className="size-4" /> {label}
        </button>
    );

    return (
        <Layout title="Import">
            <PageHeader title="Import mockups" description="Bring your catalogue in from a CSV or JSON file, or from a feed URL you control. Rows are matched on external_ref, so re-running an import updates instead of duplicating." />

            <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
                <div className="space-y-6">
                    <Card title="1. Choose a source">
                        <div role="tablist" className="mb-5 inline-flex gap-1 rounded-xl bg-paper-2 p-1">
                            {tab('file', 'Upload a file', FileUp)}
                            {tab('feed', 'Feed URL', Link2)}
                        </div>
                        {mode === 'file' ? (
                            <div>
                                <button type="button" onClick={() => input.current?.click()}
                                    onDragOver={(e) => { e.preventDefault(); setDragging(true); }} onDragLeave={() => setDragging(false)}
                                    onDrop={(e) => { e.preventDefault(); setDragging(false); const f = e.dataTransfer.files[0]; if (f) { setFile(f); reset(); } }}
                                    className={cn('flex w-full flex-col items-center gap-2 rounded-xl border-2 border-dashed px-6 py-10 text-center transition', dragging ? 'border-gold bg-gold-soft/40' : 'border-line hover:border-ink-3')}>
                                    <UploadCloud className="size-7 text-ink-3" />
                                    <span className="text-sm font-medium">{file ? file.name : 'Drop a CSV or JSON file, or click to browse'}</span>
                                    <span className="text-xs text-ink-3">{file ? `${(file.size / 1024).toFixed(0)} KB — click to choose a different file` : 'Up to 20 MB'}</span>
                                </button>
                                <input ref={input} type="file" accept=".csv,.json,.txt,text/csv,application/json" className="sr-only" onChange={(e) => { setFile(e.target.files?.[0] ?? null); reset(); }} />
                                {errors.file && <p role="alert" className="mt-2 text-[13px] text-red-700">{errors.file}</p>}
                            </div>
                        ) : (
                            <Field label="Feed URL" error={errors.feed_url} hint="An https:// address that returns CSV or JSON in the template format. Private and internal addresses are blocked.">
                                {(id) => <Input id={id} type="url" inputMode="url" value={feedUrl} onChange={(e) => { setFeedUrl(e.target.value); reset(); }} placeholder="https://assets.your-studio.com/mockups.json" />}
                            </Field>
                        )}
                        <div className="mt-5 flex items-center gap-3">
                            <Button variant="secondary" onClick={check} disabled={!ready} loading={checking}>Check file</Button>
                            <span className="text-xs text-ink-3">Nothing is written until you start the import.</span>
                        </div>
                    </Card>

                    {preview && (
                        <Card title="2. Review">
                            <dl className="grid grid-cols-2 gap-4 sm:grid-cols-4">
                                {[['Rows', preview.total], ['Valid', preview.valid], ['Already in library', preview.existing], ['With images', preview.with_images]].map(([label, value]) => (
                                    <div key={label} className="rounded-xl bg-paper px-4 py-3">
                                        <dt className="text-xs text-ink-3">{label}</dt><dd className="mt-0.5 text-xl font-semibold tabular-nums">{formatNumber(value as number)}</dd>
                                    </div>
                                ))}
                            </dl>
                            {preview.error_count > 0 ? (
                                <div className="mt-5 rounded-xl border border-amber-200 bg-amber-50 p-4">
                                    <p className="flex items-center gap-2 text-sm font-medium text-amber-900"><AlertTriangle className="size-4" /> {formatNumber(preview.error_count)} rows will be skipped</p>
                                    <ul className="mt-2 max-h-44 space-y-1 overflow-auto text-[13px] text-amber-900">
                                        {preview.errors.map((error, i) => <li key={i}><span className="tabular-nums">Row {error.row}:</span> {error.message}</li>)}
                                    </ul>
                                </div>
                            ) : (
                                <p className="mt-5 flex items-center gap-2 text-sm text-emerald-800"><CheckCircle2 className="size-4" /> Every row passed validation.</p>
                            )}
                            {preview.categories.length > 0 && (
                                <div className="mt-5">
                                    <p className="mb-2 text-[13px] font-medium">Categories in this file <span className="font-normal text-ink-3">— missing ones are created automatically</span></p>
                                    <div className="flex flex-wrap gap-1.5">{preview.categories.map((c) => <span key={c} className="rounded-md bg-paper-2 px-2 py-1 text-xs text-ink-2">{c}</span>)}</div>
                                </div>
                            )}
                            {preview.sample.length > 0 && (
                                <div className="mt-5 overflow-x-auto rounded-xl border border-line">
                                    <table className="w-full text-left text-[13px]">
                                        <thead className="bg-paper text-xs text-ink-3"><tr><th className="px-3 py-2 font-medium">Ref</th><th className="px-3 py-2 font-medium">Title</th><th className="px-3 py-2 font-medium">Category</th><th className="px-3 py-2 font-medium">Image</th></tr></thead>
                                        <tbody>
                                            {preview.sample.map((row, i) => (
                                                <tr key={i} className="border-t border-line">
                                                    <td className="px-3 py-2 text-ink-3">{String(row.external_ref ?? '—')}</td>
                                                    <td className="px-3 py-2">{String(row.title ?? '—')}</td>
                                                    <td className="px-3 py-2 text-ink-2">{String(row.category ?? '—')}</td>
                                                    <td className="max-w-56 truncate px-3 py-2 text-ink-3">{String(row.image_url ?? '—')}</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </Card>
                    )}

                    {preview && preview.valid > 0 && (
                        <Card title="3. Import">
                            <div className="space-y-4">
                                <Toggle checked={options.update_existing} onChange={(v) => setOptions({ ...options, update_existing: v })} label="Update existing mockups" description="Rows whose external_ref is already in the library overwrite that mockup. Off: they are skipped." />
                                <Toggle checked={options.download_images} onChange={(v) => setOptions({ ...options, download_images: v })} label="Download and optimise images" description="Images are fetched, converted to WebP and stored on this site." />
                                <Field label="Status for new mockups" hint="Used when a row has no status of its own.">
                                    {(id) => (
                                        <Select id={id} value={options.default_status} onChange={(e) => setOptions({ ...options, default_status: e.target.value })} className="max-w-xs">
                                            <option value="draft">Draft — review before publishing</option>
                                            <option value="review">In review</option>
                                            <option value="published">Published</option>
                                        </Select>
                                    )}
                                </Field>
                                <label className="flex cursor-pointer items-start gap-3 rounded-xl border border-line bg-paper p-4">
                                    <input type="checkbox" checked={options.rights_confirmed} onChange={(e) => setOptions({ ...options, rights_confirmed: e.target.checked })} className="mt-0.5 size-4 accent-[#16150f]" />
                                    <span className="text-sm"><span className="flex items-center gap-1.5 font-medium"><ShieldCheck className="size-4 text-forest" /> I own these assets or hold a licence to publish them</span>
                                        <span className="mt-0.5 block text-[13px] text-ink-3">Your confirmation is recorded with the import.</span></span>
                                </label>
                                {errors.rights_confirmed && <p role="alert" className="text-[13px] text-red-700">{errors.rights_confirmed}</p>}
                                <Button onClick={start} disabled={!options.rights_confirmed} loading={starting}>Import {formatNumber(preview.valid)} mockups</Button>
                            </div>
                        </Card>
                    )}

                    <Card title="History" padded={false}>
                        {runs.data.length === 0 ? <EmptyState title="No imports yet" text="Your import history appears here." /> : (
                            <>
                                <Table head={<tr><Th>Source</Th><Th>Status</Th><Th className="text-right">Created</Th><Th className="text-right">Updated</Th><Th className="text-right">Failed</Th><Th>When</Th></tr>}>
                                    {runs.data.map((run) => (
                                        <tr key={run.id} className="border-t border-line hover:bg-paper/60">
                                            <Td><Link href={`/admin/imports/${run.id}`} className="font-medium hover:text-gold">{run.label || `Import #${run.id}`}</Link><div className="text-xs uppercase tracking-wide text-ink-3">{run.source}</div></Td>
                                            <Td><StatusBadge status={run.status} /></Td>
                                            <Td className="text-right tabular-nums">{formatNumber(run.created)}</Td>
                                            <Td className="text-right tabular-nums">{formatNumber(run.updated)}</Td>
                                            <Td className={cn('text-right tabular-nums', run.failed > 0 && 'font-medium text-red-700')}>{formatNumber(run.failed)}</Td>
                                            <Td className="text-ink-3">{run.created_at ? timeAgo(run.created_at) : '—'}{run.user && <div className="text-xs">{run.user}</div>}</Td>
                                        </tr>
                                    ))}
                                </Table>
                                <div className="border-t border-line px-5 py-3"><Pagination page={runs} /></div>
                            </>
                        )}
                    </Card>
                </div>

                <aside className="space-y-6">
                    <Card title="File format">
                        <p className="text-sm text-ink-2">One row per mockup. Only <code className="rounded bg-paper-2 px-1 py-0.5 text-[12px]">title</code> is required.</p>
                        <div className="mt-3 flex flex-wrap gap-1.5">{fields.map((f) => <code key={f} className="rounded-md bg-paper-2 px-2 py-1 text-[12px] text-ink-2">{f}</code>)}</div>
                        <ul className="mt-4 space-y-1.5 text-[13px] text-ink-3">
                            <li>Nest categories with <code className="text-ink-2">Parent &gt; Child</code>.</li>
                            <li>Separate tags, formats and gallery URLs with <code className="text-ink-2">|</code>.</li>
                            <li>Image URLs must be public https:// addresses.</li>
                        </ul>
                        <div className="mt-5 flex gap-2">
                            <a href="/admin/imports/template/csv" className="inline-flex h-9 items-center gap-1.5 rounded-lg border border-line bg-white px-3 text-[13px] font-medium hover:border-ink-3"><Download className="size-3.5" /> CSV template</a>
                            <a href="/admin/imports/template/json" className="inline-flex h-9 items-center gap-1.5 rounded-lg border border-line bg-white px-3 text-[13px] font-medium hover:border-ink-3"><Download className="size-3.5" /> JSON template</a>
                        </div>
                    </Card>
                    <Card title="What can be imported">
                        <p className="text-sm text-ink-2">Import work you created, commissioned or licensed for redistribution. Copying another marketplace's catalogue is not supported: it infringes their copyright and terms, and duplicate content is filtered out of search results.</p>
                    </Card>
                </aside>
            </div>
        </Layout>
    );
}
