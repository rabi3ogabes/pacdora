import { router, useForm, usePage } from '@inertiajs/react';
import { ExternalLink, Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { AiAssist, ImageDrop, MarkdownEditor } from '@/components/fields';
import Layout from '@/components/Layout';
import SeoPanel from '@/components/SeoPanel';
import { Button, Card, ConfirmDialog, Counter, Field, Input, LinkButton, PageHeader, Select, Textarea, Toggle } from '@/components/ui';
import { slugify } from '@/lib/utils';
import { useUnsavedWarning } from '@/lib/useUnsavedWarning';
import type { Option, SharedProps } from '@/types';

interface Category {
    id: number; parent_id: number | null; name: string; slug: string; tagline: string | null; description: string | null; content: string | null;
    cover_alt: string | null; is_published: boolean; seo_title: string | null; seo_description: string | null; focus_keyword: string | null;
    noindex: boolean; cover_url: string | null; public_url: string; mockups_count: number;
}
interface Props { category: Category | null; parents: Option[]; defaults: { parent_id: number | null } | null }

export default function Form({ category, parents, defaults }: Props) {
    const { app } = usePage<SharedProps>().props;
    const form = useForm({
        name: category?.name ?? '',
        slug: category?.slug ?? '',
        parent_id: (category?.parent_id ?? defaults?.parent_id ?? '') as number | '',
        tagline: category?.tagline ?? '',
        description: category?.description ?? '',
        content: category?.content ?? '',
        cover_alt: category?.cover_alt ?? '',
        is_published: category?.is_published ?? true,
        seo_title: category?.seo_title ?? '',
        seo_description: category?.seo_description ?? '',
        focus_keyword: category?.focus_keyword ?? '',
        noindex: category?.noindex ?? false,
        cover: null as File | null,
        remove_cover: false,
    });
    const { data, setData, errors } = form;
    const [confirmDelete, setConfirmDelete] = useState(false);
    useUnsavedWarning(form.isDirty && !form.processing);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((values) => ({ ...values, ...(category ? { _method: 'put' } : {}) }));
        form.post(category ? `/admin/categories/${category.id}` : '/admin/categories', {
            forceFormData: true, preserveScroll: true,
            onSuccess: (page) => {
                const fresh = (page.props as unknown as Props).category;
                const next = { ...data, slug: fresh?.slug ?? data.slug, cover: null, remove_cover: false };
                form.setDefaults(next);
                form.setData(next);
            },
        });
    };
    const coverShown = data.cover ? true : !!category?.cover_url && !data.remove_cover;
    const coverError = (errors as Record<string, string | undefined>).cover;

    return (
        <Layout title={category ? category.name : 'New category'}>
            <form onSubmit={submit} noValidate>
                <PageHeader title={category ? 'Edit category' : 'New category'} back={{ href: '/admin/categories', label: 'Categories' }}
                    actions={<>
                        {category && <LinkButton href={category.public_url} external><ExternalLink className="size-4" /> View</LinkButton>}
                        <Button type="submit" loading={form.processing}>{category ? 'Save changes' : 'Create category'}</Button>
                    </>} />
                {form.hasErrors && <div role="alert" className="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">Some fields need attention before this can be saved.</div>}

                <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
                    <div className="space-y-6">
                        <Card title="Details">
                            <div className="space-y-5">
                                <Field label="Name" error={errors.name}>
                                    {(id) => <Input id={id} value={data.name} required maxLength={120} onChange={(e) => setData('name', e.target.value)} placeholder="e.g. Mailer Boxes" />}
                                </Field>
                                <Field label="URL slug" error={errors.slug} hint={<>{app.url}/mockups/<strong>{data.slug || slugify(data.name) || '…'}</strong>{category && data.slug !== category.slug && ' — the old URL will redirect here automatically.'}</>}>
                                    {(id) => <Input id={id} value={data.slug} maxLength={140} onChange={(e) => setData('slug', slugify(e.target.value.replace(/\s/g, '-')) + (e.target.value.endsWith('-') ? '-' : ''))} placeholder="Generated from the name" />}
                                </Field>
                                <Field label="Tagline" error={errors.tagline} hint="A short line shown under the category heading.">
                                    {(id) => <Input id={id} value={data.tagline} maxLength={200} onChange={(e) => setData('tagline', e.target.value)} />}
                                </Field>
                                <Field label="Short description" error={errors.description} hint="Shown on category cards and used as the fallback meta description." counter={<Counter value={data.description} min={80} max={300} />}>
                                    {(id) => <Textarea id={id} rows={3} maxLength={600} value={data.description} onChange={(e) => setData('description', e.target.value)} />}
                                </Field>
                            </div>
                        </Card>

                        <Card title="Page content" description="Shown beneath the mockup grid. Explain what the category covers and answer common questions.">
                            <div className="space-y-4">
                                <AiAssist
                                    endpoint="/admin/content/category" fields={['summary', 'content', 'seo_title', 'seo_description', 'focus_keyword']}
                                    disabledReason={data.name.trim().length < 2 ? 'Add a name first' : null}
                                    payload={() => ({ id: category?.id ?? null, name: data.name, tagline: data.tagline || null, description: data.description || null })}
                                    filled={{ summary: !!data.description, content: !!data.content, seo_title: !!data.seo_title, seo_description: !!data.seo_description, focus_keyword: !!data.focus_keyword }}
                                    onApply={(draft) => setData((current) => ({
                                        ...current,
                                        ...(draft.summary !== undefined && { description: draft.summary }),
                                        ...(draft.content !== undefined && { content: draft.content }),
                                        ...(draft.seo_title !== undefined && { seo_title: draft.seo_title }),
                                        ...(draft.seo_description !== undefined && { seo_description: draft.seo_description }),
                                        ...(draft.focus_keyword !== undefined && { focus_keyword: draft.focus_keyword }),
                                    }))}
                                />
                                <Field label="Content" error={errors.content}>
                                    {(id) => <MarkdownEditor id={id} value={data.content} onChange={(value) => setData('content', value)} />}
                                </Field>
                            </div>
                        </Card>
                    </div>

                    <aside className="space-y-6">
                        <Card title="Visibility">
                            <div className="space-y-5">
                                <Toggle checked={data.is_published} onChange={(v) => setData('is_published', v)} label="Published" description="Hidden categories return 404 and leave the navigation." />
                                <Field label="Parent category" error={errors.parent_id}>
                                    {(id) => (
                                        <Select id={id} value={data.parent_id} onChange={(e) => setData('parent_id', e.target.value ? Number(e.target.value) : '')}>
                                            <option value="">None — top level</option>
                                            {parents.map((p) => <option key={p.id} value={p.id}>{p.label}</option>)}
                                        </Select>
                                    )}
                                </Field>
                            </div>
                        </Card>

                        <Card title="Cover image">
                            <div className="space-y-4">
                                <ImageDrop currentUrl={data.remove_cover ? null : category?.cover_url ?? null} file={data.cover}
                                    onFile={(file) => setData((c) => ({ ...c, cover: file, remove_cover: file ? false : c.remove_cover }))}
                                    onRemove={() => setData((c) => ({ ...c, cover: null, remove_cover: true }))} />
                                {coverError && <p role="alert" className="text-[13px] text-red-700">{coverError}</p>}
                                <Field label="Alt text" error={errors.cover_alt} counter={<Counter value={data.cover_alt} min={8} max={125} />}>
                                    {(id) => <Input id={id} value={data.cover_alt} maxLength={200} onChange={(e) => setData('cover_alt', e.target.value)} />}
                                </Field>
                            </div>
                        </Card>

                        <Card title="Search engine optimisation">
                            <SeoPanel
                                values={{ seo_title: data.seo_title, seo_description: data.seo_description, focus_keyword: data.focus_keyword, noindex: data.noindex }}
                                onChange={(patch) => setData((c) => ({ ...c, ...patch }))}
                                errors={errors}
                                context={{
                                    heading: data.name, body: data.content, url: `${app.url}/mockups/${data.slug || slugify(data.name)}`,
                                    fallbackTitle: data.name ? `${data.name} Mockups | ${app.name}` : '', fallbackDescription: data.description, minWords: 150,
                                    hasImage: coverShown, imageAlt: data.cover_alt,
                                }}
                            />
                        </Card>

                        {category && (
                            <Card title="Danger zone">
                                <p className="mb-3 text-sm text-ink-3">{category.mockups_count > 0 ? `${category.mockups_count} mockups in this category will become uncategorised.` : 'This category has no mockups.'}</p>
                                <Button variant="danger" onClick={() => setConfirmDelete(true)}><Trash2 className="size-4" /> Delete category</Button>
                            </Card>
                        )}
                    </aside>
                </div>
            </form>
            {category && (
                <ConfirmDialog open={confirmDelete} onClose={() => setConfirmDelete(false)} title="Delete this category?"
                    text="Its page is removed from the site. Mockups are kept and become uncategorised."
                    onConfirm={() => router.delete(`/admin/categories/${category.id}`, { onFinish: () => setConfirmDelete(false) })} />
            )}
        </Layout>
    );
}
