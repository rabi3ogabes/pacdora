import { useForm } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Sparkles } from 'lucide-react';
import type { FormEvent } from 'react';
import Layout from '@/components/Layout';
import { Button, Card, Counter, Field, Input, PageHeader, Textarea, Toggle } from '@/components/ui';
import { useUnsavedWarning } from '@/lib/useUnsavedWarning';

interface Props { settings: Record<string, string | boolean | number | null>; ai: { driver: string; model: string; has_key: boolean } }

export default function Index({ settings, ai }: Props) {
    const text = (key: string) => (settings[key] == null ? '' : String(settings[key]));
    const form = useForm({
        site_name: text('site_name'), site_tagline: text('site_tagline'), default_meta_description: text('default_meta_description'),
        home_seo_title: text('home_seo_title'), home_headline: text('home_headline'), home_intro: text('home_intro'),
        organization_name: text('organization_name'), twitter_handle: text('twitter_handle'), contact_email: text('contact_email'),
        robots_extra: text('robots_extra'), head_scripts: text('head_scripts'), google_site_verification: text('google_site_verification'),
        bing_site_verification: text('bing_site_verification'), ai_brand_voice: text('ai_brand_voice'),
        indexing_enabled: !['0', 'false', ''].includes(String(settings.indexing_enabled ?? '1')),
    });
    const { data, setData, errors } = form;
    useUnsavedWarning(form.isDirty && !form.processing);
    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put('/admin/settings', { preserveScroll: true, onSuccess: () => form.setDefaults() });
    };
    type Key = Exclude<keyof typeof data, 'indexing_enabled'>;
    const input = (key: Key, label: string, props: { hint?: string; placeholder?: string; max?: number; type?: string } = {}) => (
        <Field label={label} error={errors[key]} hint={props.hint}>
            {(id) => <Input id={id} type={props.type ?? 'text'} value={data[key]} maxLength={props.max} placeholder={props.placeholder} onChange={(e) => setData(key, e.target.value)} />}
        </Field>
    );

    return (
        <Layout title="Settings">
            <form onSubmit={submit} noValidate>
                <PageHeader title="Settings" description="Site identity, search engine defaults and the content assistant."
                    actions={<Button type="submit" loading={form.processing}>Save settings</Button>} />
                {form.hasErrors && <div role="alert" className="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">Some fields need attention before this can be saved.</div>}

                <div className="grid gap-6 xl:grid-cols-2">
                    <Card title="Site identity">
                        <div className="space-y-5">
                            {input('site_name', 'Site name', { max: 60, hint: 'Appended to every page title.' })}
                            {input('site_tagline', 'Tagline', { max: 160 })}
                            {input('organization_name', 'Organisation name', { max: 120, hint: 'Used in structured data. Defaults to the site name.' })}
                            {input('contact_email', 'Contact email', { type: 'email', max: 190 })}
                            {input('twitter_handle', 'X / Twitter handle', { placeholder: '@yourbrand', max: 40 })}
                        </div>
                    </Card>

                    <Card title="Home page">
                        <div className="space-y-5">
                            {input('home_headline', 'Headline (H1)', { max: 160 })}
                            <Field label="Introduction" error={errors.home_intro}>{(id) => <Textarea id={id} rows={3} maxLength={400} value={data.home_intro} onChange={(e) => setData('home_intro', e.target.value)} />}</Field>
                            <Field label="SEO title" error={errors.home_seo_title} hint="Leave empty to use “Site name — Tagline”." counter={<Counter value={data.home_seo_title} min={30} max={60} />}>
                                {(id) => <Input id={id} value={data.home_seo_title} maxLength={120} onChange={(e) => setData('home_seo_title', e.target.value)} />}
                            </Field>
                            <Field label="Default meta description" error={errors.default_meta_description} hint="Used on the home page and wherever a page has none of its own." counter={<Counter value={data.default_meta_description} min={120} max={160} />}>
                                {(id) => <Textarea id={id} rows={3} maxLength={320} value={data.default_meta_description} onChange={(e) => setData('default_meta_description', e.target.value)} />}
                            </Field>
                        </div>
                    </Card>

                    <Card title="Search engines">
                        <div className="space-y-5">
                            <Toggle checked={data.indexing_enabled} onChange={(v) => setData('indexing_enabled', v)} label="Allow search engines to index this site" description="Turn off while staging. Off adds noindex to every page and blocks crawlers in robots.txt." />
                            {!data.indexing_enabled && <p className="flex items-start gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-[13px] text-amber-900"><AlertTriangle className="mt-0.5 size-4 shrink-0" /> The whole site is hidden from search engines while this is off.</p>}
                            {input('google_site_verification', 'Google Search Console verification', { hint: 'The content value of the google-site-verification meta tag.', max: 120 })}
                            {input('bing_site_verification', 'Bing Webmaster verification', { max: 120 })}
                            <Field label="Extra robots.txt rules" error={errors.robots_extra} hint="Appended to the generated robots.txt.">
                                {(id) => <Textarea id={id} rows={3} maxLength={2000} value={data.robots_extra} onChange={(e) => setData('robots_extra', e.target.value)} className="font-mono text-[13px]" placeholder={'User-agent: ExampleBot\nDisallow: /'} />}
                            </Field>
                        </div>
                    </Card>

                    <div className="space-y-6">
                        <Card title="Content assistant">
                            <div className={`flex items-start gap-3 rounded-xl border p-4 text-sm ${ai.driver === 'anthropic' ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-line bg-paper text-ink-2'}`}>
                                {ai.driver === 'anthropic' ? <CheckCircle2 className="mt-0.5 size-4 shrink-0" /> : <Sparkles className="mt-0.5 size-4 shrink-0 text-gold" />}
                                <p>{ai.driver === 'anthropic'
                                    ? <>Connected to Claude (<code className="text-[12px]">{ai.model}</code>). Drafts are written from each mockup's real details.</>
                                    : <>Using the built-in template writer. For richer, original copy set <code className="rounded bg-white px-1 text-[12px]">ANTHROPIC_API_KEY</code> in the server's <code className="rounded bg-white px-1 text-[12px]">.env</code> file.</>}</p>
                            </div>
                            <Field label="Brand voice" error={errors.ai_brand_voice} hint="Guides the tone of every generated draft." className="mt-5">
                                {(id) => <Textarea id={id} rows={3} maxLength={600} value={data.ai_brand_voice} onChange={(e) => setData('ai_brand_voice', e.target.value)} />}
                            </Field>
                        </Card>
                        <Card title="Analytics & custom code" description="Added inside <head> on every public page, e.g. an analytics snippet. Only administrators can change this.">
                            <Field label="Head code" error={errors.head_scripts}>
                                {(id) => <Textarea id={id} rows={5} maxLength={10000} value={data.head_scripts} onChange={(e) => setData('head_scripts', e.target.value)} className="font-mono text-[13px]" spellCheck={false} />}
                            </Field>
                        </Card>
                    </div>
                </div>
            </form>
        </Layout>
    );
}
