import { router, useForm, usePage } from '@inertiajs/react';
import { ExternalLink, Trash2 } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { MarkdownEditor } from '@/components/fields';
import Layout from '@/components/Layout';
import SeoPanel from '@/components/SeoPanel';
import { Button, Card, ConfirmDialog, Field, Input, LinkButton, PageHeader, Toggle } from '@/components/ui';
import { slugify } from '@/lib/utils';
import { useUnsavedWarning } from '@/lib/useUnsavedWarning';
import type { SharedProps } from '@/types';

interface PageModel {
    id: number; title: string; slug: string; content: string | null; is_published: boolean; show_in_footer: boolean;
    seo_title: string | null; seo_description: string | null; focus_keyword: string | null; noindex: boolean; public_url: string;
}
interface Props { page: PageModel | null }

export default function Form({ page }: Props) {
    const { app } = usePage<SharedProps>().props;
    const form = useForm({
        title: page?.title ?? '',
        slug: page?.slug ?? '',
        content: page?.content ?? '',
        is_published: page?.is_published ?? true,
        show_in_footer: page?.show_in_footer ?? true,
        seo_title: page?.seo_title ?? '',
        seo_description: page?.seo_description ?? '',
        focus_keyword: page?.focus_keyword ?? '',
        noindex: page?.noindex ?? false,
    });
    const { data, setData, errors } = form;
    const [confirmDelete, setConfirmDelete] = useState(false);
    useUnsavedWarning(form.isDirty && !form.processing);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: (visit: { props: unknown }) => {
                const fresh = (visit.props as Props).page;
                const next = { ...data, slug: fresh?.slug ?? data.slug };
                form.setDefaults(next);
                form.setData(next);
            },
        };
        if (page) form.put(`/admin/pages/${page.id}`, options);
        else form.post('/admin/pages', options);
    };

    return (
        <Layout title={page ? page.title : 'New page'}>
            <form onSubmit={submit} noValidate>
                <PageHeader title={page ? 'Edit page' : 'New page'} back={{ href: '/admin/pages', label: 'Pages' }}
                    actions={<>
                        {page && <LinkButton href={page.public_url} external><ExternalLink className="size-4" /> View</LinkButton>}
                        <Button type="submit" loading={form.processing}>{page ? 'Save changes' : 'Create page'}</Button>
                    </>} />
                {form.hasErrors && <div role="alert" className="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">Some fields need attention before this can be saved.</div>}

                <div className="grid gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
                    <Card title="Content">
                        <div className="space-y-5">
                            <Field label="Title" error={errors.title}>
                                {(id) => <Input id={id} value={data.title} required maxLength={160} onChange={(e) => setData('title', e.target.value)} />}
                            </Field>
                            <Field label="URL slug" error={errors.slug} hint={<>{app.url}/<strong>{data.slug || slugify(data.title) || '…'}</strong>{page && data.slug !== page.slug && ' — the old URL will redirect here automatically.'}</>}>
                                {(id) => <Input id={id} value={data.slug} maxLength={180} onChange={(e) => setData('slug', slugify(e.target.value.replace(/\s/g, '-')) + (e.target.value.endsWith('-') ? '-' : ''))} placeholder="Generated from the title" />}
                            </Field>
                            <Field label="Body" error={errors.content}>
                                {(id) => <MarkdownEditor id={id} value={data.content} onChange={(value) => setData('content', value)} rows={22} />}
                            </Field>
                        </div>
                    </Card>

                    <aside className="space-y-6">
                        <Card title="Visibility">
                            <div className="space-y-4">
                                <Toggle checked={data.is_published} onChange={(v) => setData('is_published', v)} label="Published" description="Hidden pages return 404." />
                                <Toggle checked={data.show_in_footer} onChange={(v) => setData('show_in_footer', v)} label="Show in footer" description="Adds a link in the site footer." />
                            </div>
                        </Card>
                        <Card title="Search engine optimisation">
                            <SeoPanel
                                values={{ seo_title: data.seo_title, seo_description: data.seo_description, focus_keyword: data.focus_keyword, noindex: data.noindex }}
                                onChange={(patch) => setData((c) => ({ ...c, ...patch }))}
                                errors={errors}
                                context={{ heading: data.title, body: data.content, url: `${app.url}/${data.slug || slugify(data.title)}`, fallbackTitle: data.title ? `${data.title} | ${app.name}` : '', fallbackDescription: '', minWords: 150 }}
                            />
                        </Card>
                        {page && (
                            <Card title="Danger zone">
                                <Button variant="danger" onClick={() => setConfirmDelete(true)}><Trash2 className="size-4" /> Delete page</Button>
                            </Card>
                        )}
                    </aside>
                </div>
            </form>
            {page && (
                <ConfirmDialog open={confirmDelete} onClose={() => setConfirmDelete(false)} title="Delete this page?"
                    text="Its URL will return 404 unless you add a redirect." onConfirm={() => router.delete(`/admin/pages/${page.id}`)} />
            )}
        </Layout>
    );
}
