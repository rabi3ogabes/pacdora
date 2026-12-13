import { router, useForm, usePage } from '@inertiajs/react';
import { ExternalLink, Plus, Trash2, X } from 'lucide-react';
import { useRef, useState, type FormEvent } from 'react';
import { AiAssist, ImageDrop, MarkdownEditor, TagInput } from '@/components/fields';
import Layout from '@/components/Layout';
import SeoPanel from '@/components/SeoPanel';
import { Button, Card, ConfirmDialog, Counter, Field, Input, LinkButton, PageHeader, ProgressBar, Select, Textarea, Toggle } from '@/components/ui';
import { slugify } from '@/lib/utils';
import { useUnsavedWarning } from '@/lib/useUnsavedWarning';
import type { Option, SharedProps } from '@/types';

interface GalleryImage { id: number; url: string; thumb: string; alt: string | null }
interface Mockup {
    id: number; category_id: number | null; title: string; slug: string; summary: string | null; content: string | null; dimensions: string | null;
    license: string | null; status: string; is_featured: boolean; is_premium: boolean; cover_alt: string | null; cover_width: number | null; cover_bytes: number | null;
    seo_title: string | null; seo_description: string | null; focus_keyword: string | null; noindex: boolean; file_formats: string[];
    specs: { label: string; value: string }[]; tags: string[]; cover_url: string | null; images: GalleryImage[]; public_url: string; completeness: number;
}
interface Props { mockup: Mockup | null; categories: Option[] }

export default function Form({ mockup, categories }: Props) {
    const { app } = usePage<SharedProps>().props;
    const form = useForm({
        title: mockup?.title ?? '',
        slug: mockup?.slug ?? '',
        category_id: (mockup?.category_id ?? '') as number | '',
        summary: mockup?.summary ?? '',
        content: mockup?.content ?? '',
        dimensions: mockup?.dimensions ?? '',
        license: mockup?.license ?? '',
        status: mockup?.status ?? 'draft',
        is_featured: mockup?.is_featured ?? false,
        is_premium: mockup?.is_premium ?? false,
        cover_alt: mockup?.cover_alt ?? '',
        seo_title: mockup?.seo_title ?? '',
        seo_description: mockup?.seo_description ?? '',
        focus_keyword: mockup?.focus_keyword ?? '',
        noindex: mockup?.noindex ?? false,
        file_formats: mockup?.file_formats ?? [],
        tags: mockup?.tags ?? [],
        specs: mockup?.specs ?? [],
        cover: null as File | null,
        remove_cover: false,
    });
    const [confirmDelete, setConfirmDelete] = useState(false);
    const [uploading, setUploading] = useState(false);
    const gallery = useRef<HTMLInputElement>(null);
    const { data, setData, errors } = form;
    useUnsavedWarning(form.isDirty && !form.processing);

    const save = (status?: string) => {
        form.transform((values) => ({ ...values, status: status ?? values.status, ...(mockup ? { _method: 'put' } : {}) }));
        form.post(mockup ? `/admin/mockups/${mockup.id}` : '/admin/mockups', {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: (page) => {
                const fresh = (page.props as unknown as Props).mockup;
                const next = { ...data, status: status ?? data.status, slug: fresh?.slug ?? data.slug, cover: null, remove_cover: false };
                form.setDefaults(next);
                form.setData(next);
            },
        });
    };
    const submit = (e: FormEvent) => { e.preventDefault(); save(); };

    const coverShown = data.cover ? true : !!mockup?.cover_url && !data.remove_cover;
    const error = (key: string) => (errors as Record<string, string | undefined>)[key];
    const specError = Object.entries(errors).find(([key]) => key.startsWith('specs'))?.[1];

    const uploadGallery = (files: FileList | null) => {
        if (!files?.length || !mockup) return;
        setUploading(true);
        router.post(`/admin/mockups/${mockup.id}/images`, { images: Array.from(files) }, { forceFormData: true, preserveScroll: true, onFinish: () => setUploading(false) });
    };

    return (
        <Layout title={mockup ? mockup.title : 'New mockup'}>
            <form onSubmit={submit} noValidate>
                <PageHeader
                    title={mockup ? 'Edit mockup' : 'New mockup'} back={{ href: '/admin/mockups', label: 'Mockups' }}
                    actions={<>
                        {mockup && <LinkButton href={mockup.public_url} external><ExternalLink className="size-4" /> {mockup.status === 'published' ? 'View' : 'Preview'}</LinkButton>}
                        {data.status !== 'published' && <Button variant="secondary" onClick={() => save()} loading={form.processing}>Save draft</Button>}
                        <Button onClick={() => save('published')} loading={form.processing}>{mockup?.status === 'published' ? 'Save changes' : 'Publish'}</Button>
                    </>}
                />
                {form.hasErrors && <div role="alert" className="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">Some fields need attention before this can be saved.</div>}

                <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
                    <div className="space-y-6">
                        <Card title="Details">
                            <div className="space-y-5">
                                <Field label="Title" error={errors.title} counter={<Counter value={data.title} min={20} max={70} />}>
                                    {(id) => <Input id={id} value={data.title} required maxLength={160} onChange={(e) => setData('title', e.target.value)} placeholder="e.g. Kraft Mailer Box Mockup – Front View" />}
                                </Field>
                                <Field label="URL slug" error={errors.slug} hint={<>{app.url}/mockup/<strong>{data.slug || slugify(data.title) || '…'}</strong>{mockup && data.slug !== mockup.slug && ' — the old URL will redirect here automatically.'}</>}>
                                    {(id) => <Input id={id} value={data.slug} maxLength={180} onChange={(e) => setData('slug', slugify(e.target.value.replace(/\s/g, '-')) + (e.target.value.endsWith('-') ? '-' : ''))} placeholder="Generated from the title" />}
                                </Field>
                                <Field label="Summary" error={errors.summary} hint="One or two sentences shown under the heading and used as the fallback meta description." counter={<Counter value={data.summary} min={80} max={300} />}>
                                    {(id) => <Textarea id={id} rows={3} maxLength={400} value={data.summary} onChange={(e) => setData('summary', e.target.value)} />}
                                </Field>
                            </div>
                        </Card>

                        <Card title="Page content" description="Long-form copy improves rankings. End with a “## FAQ” section to earn FAQ rich results.">
                            <div className="space-y-4">
                                <AiAssist
                                    endpoint="/admin/content/mockup" fields={['summary', 'content', 'seo_title', 'seo_description', 'focus_keyword', 'image_alt', 'tags']}
                                    disabledReason={data.title.trim().length < 3 ? 'Add a title first' : null}
                                    payload={() => ({ id: mockup?.id ?? null, title: data.title, category_id: data.category_id || null, summary: data.summary || null, dimensions: data.dimensions || null, license: data.license || null, file_formats: data.file_formats, tags: data.tags, specs: data.specs.filter((s) => s.label) })}
                                    filled={{ summary: !!data.summary, content: !!data.content, seo_title: !!data.seo_title, seo_description: !!data.seo_description, focus_keyword: !!data.focus_keyword, image_alt: !!data.cover_alt, tags: data.tags.length > 0 }}
                                    onApply={(draft) => setData((current) => ({
                                        ...current,
                                        ...(draft.summary !== undefined && { summary: draft.summary }),
                                        ...(draft.content !== undefined && { content: draft.content }),
                                        ...(draft.seo_title !== undefined && { seo_title: draft.seo_title }),
                                        ...(draft.seo_description !== undefined && { seo_description: draft.seo_description }),
                                        ...(draft.focus_keyword !== undefined && { focus_keyword: draft.focus_keyword }),
                                        ...(draft.image_alt !== undefined && { cover_alt: draft.image_alt }),
                                        ...(draft.tags !== undefined && { tags: draft.tags }),
                                    }))}
                                />
                                <Field label="Content" error={errors.content}>
                                    {(id) => <MarkdownEditor id={id} value={data.content} onChange={(value) => setData('content', value)} />}
                                </Field>
                            </div>
                        </Card>

                        <Card title="Specifications" description="Shown as a facts table on the page."
                            actions={<Button size="sm" variant="secondary" onClick={() => setData('specs', [...data.specs, { label: '', value: '' }])} disabled={data.specs.length >= 20}><Plus className="size-3.5" /> Add row</Button>}>
                            <div className="grid gap-5 sm:grid-cols-3">
                                <Field label="Dimensions" error={errors.dimensions}>{(id) => <Input id={id} value={data.dimensions} maxLength={80} onChange={(e) => setData('dimensions', e.target.value)} placeholder="4000 × 3000 px" />}</Field>
                                <Field label="Licence" error={errors.license}>{(id) => <Input id={id} value={data.license} maxLength={80} onChange={(e) => setData('license', e.target.value)} placeholder="Commercial use" />}</Field>
                                <Field label="File formats" error={error('file_formats')}>{(id) => <TagInput id={id} value={data.file_formats} onChange={(v) => setData('file_formats', v)} max={12} placeholder="PSD, PNG…" />}</Field>
                            </div>
                            {data.specs.length > 0 && (
                                <ul className="mt-5 space-y-2">
                                    {data.specs.map((spec, i) => (
                                        <li key={i} className="flex gap-2">
                                            <Input aria-label={`Specification ${i + 1} label`} value={spec.label} maxLength={60} placeholder="Label, e.g. Finish" onChange={(e) => setData('specs', data.specs.map((s, n) => (n === i ? { ...s, label: e.target.value } : s)))} className="max-w-48" />
                                            <Input aria-label={`Specification ${i + 1} value`} value={spec.value} maxLength={160} placeholder="Value, e.g. Matte" onChange={(e) => setData('specs', data.specs.map((s, n) => (n === i ? { ...s, value: e.target.value } : s)))} />
                                            <Button variant="ghost" aria-label="Remove row" onClick={() => setData('specs', data.specs.filter((_, n) => n !== i))}><X className="size-4" /></Button>
                                        </li>
                                    ))}
                                </ul>
                            )}
                            {specError && <p role="alert" className="mt-2 text-[13px] text-red-700">Each row needs both a label and a value.</p>}
                        </Card>

                        <Card title="Gallery" description="Extra angles and details. Images are converted to WebP automatically."
                            actions={mockup && <Button size="sm" variant="secondary" loading={uploading} onClick={() => gallery.current?.click()}><Plus className="size-3.5" /> Add images</Button>}>
                            <input ref={gallery} type="file" multiple accept="image/jpeg,image/png,image/webp" className="sr-only" onChange={(e) => { uploadGallery(e.target.files); e.target.value = ''; }} />
                            {!mockup ? <p className="text-sm text-ink-3">Save the mockup first, then add gallery images.</p>
                                : mockup.images.length === 0 ? <p className="text-sm text-ink-3">No gallery images yet.</p>
                                : (
                                    <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                        {mockup.images.map((image) => (
                                            <li key={image.id} className="overflow-hidden rounded-xl border border-line">
                                                <div className="relative">
                                                    <img src={image.thumb} alt="" loading="lazy" className="aspect-[4/3] w-full object-cover" />
                                                    <button type="button" aria-label="Delete image" onClick={() => router.delete(`/admin/mockups/${mockup.id}/images/${image.id}`, { preserveScroll: true })}
                                                        className="absolute right-2 top-2 grid size-8 place-items-center rounded-lg bg-white/90 text-red-700 shadow hover:bg-white"><Trash2 className="size-4" /></button>
                                                </div>
                                                <Input aria-label="Alt text" defaultValue={image.alt ?? ''} maxLength={200} placeholder="Describe this image (alt text)"
                                                    onBlur={(e) => e.target.value !== (image.alt ?? '') && router.put(`/admin/mockups/${mockup.id}/images/${image.id}`, { alt: e.target.value }, { preserveScroll: true, preserveState: true })}
                                                    className="rounded-none border-0 border-t border-line" />
                                            </li>
                                        ))}
                                    </ul>
                                )}
                            {error('images') && <p role="alert" className="mt-2 text-[13px] text-red-700">{error('images')}</p>}
                        </Card>
                    </div>

                    <aside className="space-y-6">
                        <Card title="Publishing">
                            <div className="space-y-4">
                                {mockup && (
                                    <div>
                                        <div className="mb-1.5 flex justify-between text-[13px]"><span className="text-ink-3">Completeness</span><span className="font-medium tabular-nums">{mockup.completeness}%</span></div>
                                        <ProgressBar value={mockup.completeness} />
                                    </div>
                                )}
                                <Field label="Status" error={errors.status}>
                                    {(id) => (
                                        <Select id={id} value={data.status} onChange={(e) => setData('status', e.target.value)}>
                                            <option value="draft">Draft — hidden from the site</option>
                                            <option value="review">In review — hidden from the site</option>
                                            <option value="published">Published — live</option>
                                        </Select>
                                    )}
                                </Field>
                                <Toggle checked={data.is_featured} onChange={(v) => setData('is_featured', v)} label="Featured" description="Highlighted on the home page." />
                                <Toggle checked={data.is_premium} onChange={(v) => setData('is_premium', v)} label="Premium" description="Shows a Premium badge." />
                            </div>
                        </Card>

                        <Card title="Cover image">
                            <div className="space-y-4">
                                <ImageDrop currentUrl={data.remove_cover ? null : mockup?.cover_url ?? null} file={data.cover} onFile={(file) => setData((c) => ({ ...c, cover: file, remove_cover: file ? false : c.remove_cover }))} onRemove={() => setData((c) => ({ ...c, cover: null, remove_cover: true }))} />
                                {error('cover') && <p role="alert" className="text-[13px] text-red-700">{error('cover')}</p>}
                                {mockup?.cover_width && !data.cover && !data.remove_cover && (
                                    <p className="text-xs text-ink-3">{mockup.cover_width}px wide · {Math.round((mockup.cover_bytes ?? 0) / 1024)} KB · WebP{mockup.cover_width < 1200 && <span className="text-amber-700"> — under 1200px, upload a larger image for sharp social previews</span>}</p>
                                )}
                                <Field label="Alt text" error={errors.cover_alt} hint="Describe what is visible, for accessibility and image search." counter={<Counter value={data.cover_alt} min={8} max={125} />}>
                                    {(id) => <Input id={id} value={data.cover_alt} maxLength={200} onChange={(e) => setData('cover_alt', e.target.value)} />}
                                </Field>
                            </div>
                        </Card>

                        <Card title="Organisation">
                            <div className="space-y-5">
                                <Field label="Category" error={errors.category_id}>
                                    {(id) => (
                                        <Select id={id} value={data.category_id} onChange={(e) => setData('category_id', e.target.value ? Number(e.target.value) : '')}>
                                            <option value="">Uncategorised</option>
                                            {categories.map((c) => <option key={c.id} value={c.id}>{c.label}</option>)}
                                        </Select>
                                    )}
                                </Field>
                                <Field label="Tags" error={error('tags')} hint="Up to 15. Each tag gets its own listing page.">
                                    {(id) => <TagInput id={id} value={data.tags} onChange={(v) => setData('tags', v)} />}
                                </Field>
                            </div>
                        </Card>

                        <Card title="Search engine optimisation">
                            <SeoPanel
                                values={{ seo_title: data.seo_title, seo_description: data.seo_description, focus_keyword: data.focus_keyword, noindex: data.noindex }}
                                onChange={(patch) => setData((c) => ({ ...c, ...patch }))}
                                errors={errors}
                                context={{
                                    heading: data.title, body: data.content, url: `${app.url}/mockup/${data.slug || slugify(data.title)}`,
                                    fallbackTitle: data.title ? `${data.title} | ${app.name}` : '', fallbackDescription: data.summary, minWords: 250,
                                    hasImage: coverShown, imageAlt: data.cover_alt,
                                }}
                            />
                        </Card>

                        {mockup && (
                            <Card title="Danger zone">
                                <Button variant="danger" onClick={() => setConfirmDelete(true)}><Trash2 className="size-4" /> Delete mockup</Button>
                            </Card>
                        )}
                    </aside>
                </div>
            </form>

            {mockup && (
                <ConfirmDialog open={confirmDelete} onClose={() => setConfirmDelete(false)} title="Delete this mockup?"
                    text="It is removed from the site immediately and its URL will return 404 unless you add a redirect."
                    onConfirm={() => router.delete(`/admin/mockups/${mockup.id}`)} />
            )}
        </Layout>
    );
}
