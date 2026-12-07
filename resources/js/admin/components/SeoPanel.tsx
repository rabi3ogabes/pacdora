import { CheckCircle2, CircleAlert, CircleDashed } from 'lucide-react';
import { useMemo } from 'react';
import { cn, wordCount } from '@/lib/utils';
import { Counter, Field, Input, ScoreRing, Textarea, Toggle } from './ui';

export interface SeoValues {
    seo_title: string;
    seo_description: string;
    focus_keyword: string;
    noindex: boolean;
}

interface Props {
    values: SeoValues;
    onChange: (patch: Partial<SeoValues>) => void;
    errors: Record<string, string | undefined>;
    /** Live context used for the on-page checks and the search preview. */
    context: { heading: string; body: string; url: string; fallbackTitle: string; fallbackDescription: string; minWords: number; hasImage?: boolean; imageAlt?: string };
}

const normalise = (text: string) => ` ${text.toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim()} `;

function hasKeyword(haystack: string, keyword: string): boolean {
    const words = normalise(keyword).trim().split(' ').filter(Boolean);
    const hay = normalise(haystack);
    return words.length > 0 && words.every((word) => {
        const stem = word.length > 3 ? word.replace(/s$/, '') : word;
        return new RegExp(` ${stem}(s|es)? `).test(hay);
    });
}

/** Live on-page SEO checklist — the same rules the site audit applies after publishing. */
export default function SeoPanel({ values, onChange, errors, context }: Props) {
    const title = values.seo_title || context.fallbackTitle;
    const description = values.seo_description || context.fallbackDescription;
    const keyword = values.focus_keyword.trim();
    const words = wordCount(context.body.replace(/[#*_>\-\[\]()]/g, ' '));

    const checks = useMemo(() => {
        const list: { ok: boolean | null; text: string }[] = [
            { ok: title.length >= 30 && title.length <= 60, text: `SEO title is ${title.length} characters (aim for 30–60)` },
            { ok: description.length >= 70 && description.length <= 160, text: `Meta description is ${description.length} characters (aim for 120–160)` },
            { ok: words >= context.minWords, text: `Content has ${words} words (aim for ${context.minWords}+)` },
            { ok: keyword ? true : null, text: keyword ? 'Focus keyword is set' : 'Set a focus keyword to unlock targeting checks' },
        ];
        if (keyword) {
            list.push(
                { ok: hasKeyword(title, keyword), text: 'Focus keyword appears in the SEO title' },
                { ok: hasKeyword(context.heading, keyword), text: 'Focus keyword appears in the page heading' },
                { ok: hasKeyword(description, keyword), text: 'Focus keyword appears in the meta description' },
                { ok: hasKeyword(context.body.split(/\s+/).slice(0, 160).join(' '), keyword), text: 'Focus keyword appears early in the content' },
            );
        }
        if (context.hasImage !== undefined) {
            list.push({ ok: context.hasImage, text: context.hasImage ? 'Cover image is set' : 'Add a cover image' });
            list.push({ ok: !!context.imageAlt && context.imageAlt.length >= 5, text: 'Cover image has descriptive alt text' });
        }
        list.push({ ok: /\]\(\//.test(context.body), text: 'Content links to another page on the site' });
        return list;
    }, [title, description, words, keyword, context]);

    const scored = checks.filter((c) => c.ok !== null);
    const score = Math.round((scored.filter((c) => c.ok).length / Math.max(1, scored.length)) * 100);

    return (
        <div className="space-y-5">
            <div className="flex items-center gap-4 rounded-xl bg-paper p-4">
                <ScoreRing score={score} size={52} label="On-page SEO score" />
                <div>
                    <p className="text-sm font-medium">On-page SEO</p>
                    <p className="text-[13px] text-ink-3">{scored.filter((c) => c.ok).length} of {scored.length} checks passed — updates as you type.</p>
                </div>
            </div>

            <div className="rounded-xl border border-line p-4" aria-label="Search result preview">
                <p className="mb-2 text-[11px] font-medium uppercase tracking-wider text-ink-3">Search preview</p>
                <p className="truncate text-xs text-ink-3">{context.url}</p>
                <p className="mt-0.5 line-clamp-1 text-[17px] leading-snug text-[#1a0dab]">{title.slice(0, 62) || 'Page title'}{title.length > 62 && '…'}</p>
                <p className="mt-1 line-clamp-2 text-[13px] leading-snug text-ink-2">{description.slice(0, 158) || 'The meta description appears here.'}{description.length > 158 && '…'}</p>
            </div>

            <Field label="Focus keyword" hint="The one search phrase this page should rank for." error={errors.focus_keyword}>
                {(id) => <Input id={id} value={values.focus_keyword} onChange={(e) => onChange({ focus_keyword: e.target.value })} placeholder="e.g. kraft mailer box mockup" maxLength={120} />}
            </Field>
            <Field label="SEO title" error={errors.seo_title} counter={<Counter value={values.seo_title} min={30} max={60} />} hint={!values.seo_title ? 'Empty: the page title + site name is used.' : undefined}>
                {(id) => <Input id={id} value={values.seo_title} onChange={(e) => onChange({ seo_title: e.target.value })} maxLength={120} />}
            </Field>
            <Field label="Meta description" error={errors.seo_description} counter={<Counter value={values.seo_description} min={120} max={160} />} hint={!values.seo_description ? 'Empty: the summary is used.' : undefined}>
                {(id) => <Textarea id={id} rows={3} value={values.seo_description} onChange={(e) => onChange({ seo_description: e.target.value })} maxLength={320} />}
            </Field>

            <ul className="space-y-2">
                {checks.map((check) => (
                    <li key={check.text} className="flex items-start gap-2 text-[13px]">
                        {check.ok === null ? <CircleDashed className="mt-0.5 size-4 shrink-0 text-ink-3" /> : check.ok ? <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-emerald-600" /> : <CircleAlert className="mt-0.5 size-4 shrink-0 text-amber-600" />}
                        <span className={cn(check.ok ? 'text-ink-2' : 'text-ink')}>{check.text}</span>
                    </li>
                ))}
            </ul>

            <div className="border-t border-line pt-4">
                <Toggle checked={values.noindex} onChange={(noindex) => onChange({ noindex })} label="Hide from search engines" description="Adds noindex and removes the page from the sitemap." />
            </div>
        </div>
    );
}
