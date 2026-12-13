import { ImagePlus, Sparkles, Trash2, X } from 'lucide-react';
import { useEffect, useRef, useState, type KeyboardEvent } from 'react';
import { api, ApiError, cn, wordCount } from '@/lib/utils';
import type { ContentDraft } from '@/types';
import { Button, Modal, Textarea } from './ui';

/* ---------- Tags ---------- */

export function TagInput({ id, value, onChange, max = 15, placeholder = 'Type and press Enter' }: { id?: string; value: string[]; onChange: (tags: string[]) => void; max?: number; placeholder?: string }) {
    const [draft, setDraft] = useState('');
    const add = (raw: string) => {
        const next = raw.split(',').map((t) => t.trim()).filter(Boolean).filter((t) => !value.some((v) => v.toLowerCase() === t.toLowerCase()));
        if (next.length) onChange([...value, ...next].slice(0, max));
        setDraft('');
    };
    const onKey = (e: KeyboardEvent<HTMLInputElement>) => {
        if (e.key === 'Enter' || e.key === ',') {
            e.preventDefault();
            add(draft);
        } else if (e.key === 'Backspace' && !draft && value.length) {
            onChange(value.slice(0, -1));
        }
    };
    return (
        <div className="flex min-h-10 flex-wrap items-center gap-1.5 rounded-lg border border-line bg-white px-2 py-1.5 focus-within:border-ink focus-within:ring-2 focus-within:ring-gold/20">
            {value.map((tag) => (
                <span key={tag} className="inline-flex items-center gap-1 rounded-md bg-paper-2 py-0.5 pl-2 pr-1 text-[13px]">
                    {tag}
                    <button type="button" onClick={() => onChange(value.filter((t) => t !== tag))} aria-label={`Remove ${tag}`} className="rounded text-ink-3 hover:text-ink"><X className="size-3.5" /></button>
                </span>
            ))}
            <input id={id} value={draft} onChange={(e) => setDraft(e.target.value)} onKeyDown={onKey} onBlur={() => draft && add(draft)} placeholder={value.length ? '' : placeholder} className="min-w-28 flex-1 bg-transparent px-1 py-1 text-sm focus:outline-none" />
        </div>
    );
}

/* ---------- Markdown ---------- */

export function MarkdownEditor({ id, value, onChange, rows = 18 }: { id?: string; value: string; onChange: (value: string) => void; rows?: number }) {
    const ref = useRef<HTMLTextAreaElement>(null);
    const wrap = (before: string, after = '', linePrefix = false) => {
        const el = ref.current;
        if (!el) return;
        const { selectionStart: start, selectionEnd: end } = el;
        const selected = value.slice(start, end) || (linePrefix ? 'Heading' : 'text');
        const insert = linePrefix ? `${start > 0 && value[start - 1] !== '\n' ? '\n\n' : ''}${before}${selected}` : `${before}${selected}${after}`;
        onChange(value.slice(0, start) + insert + value.slice(end));
        requestAnimationFrame(() => el.focus());
    };
    const tools: [string, () => void][] = [
        ['H2', () => wrap('## ', '', true)], ['H3', () => wrap('### ', '', true)], ['Bold', () => wrap('**', '**')],
        ['Italic', () => wrap('_', '_')], ['List', () => wrap('- ', '', true)], ['Link', () => wrap('[', '](/mockups)')],
    ];
    return (
        <div className="overflow-hidden rounded-lg border border-line bg-white focus-within:border-ink focus-within:ring-2 focus-within:ring-gold/20">
            <div className="flex flex-wrap items-center gap-1 border-b border-line bg-paper/60 px-2 py-1.5">
                {tools.map(([label, action]) => (
                    <button key={label} type="button" onClick={action} className="rounded px-2 py-1 text-xs font-medium text-ink-2 hover:bg-white hover:text-ink">{label}</button>
                ))}
                <span className="ml-auto px-2 text-xs tabular-nums text-ink-3">{wordCount(value)} words · Markdown</span>
            </div>
            <Textarea ref={ref} id={id} rows={rows} value={value} onChange={(e) => onChange(e.target.value)} className="rounded-none border-0 font-mono text-[13px] focus:ring-0" spellCheck />
        </div>
    );
}

/* ---------- Image upload ---------- */

export function ImageDrop({ currentUrl, file, onFile, onRemove, hint }: { currentUrl: string | null; file: File | null; onFile: (file: File | null) => void; onRemove?: () => void; hint?: string }) {
    const input = useRef<HTMLInputElement>(null);
    const [preview, setPreview] = useState<string | null>(null);
    const [over, setOver] = useState(false);
    const [error, setError] = useState<string | null>(null);

    useEffect(() => {
        if (!file) return setPreview(null);
        const url = URL.createObjectURL(file);
        setPreview(url);
        return () => URL.revokeObjectURL(url);
    }, [file]);

    const accept = (candidate?: File) => {
        if (!candidate) return;
        if (!/^image\/(jpeg|png|webp)$/.test(candidate.type)) return setError('Use a JPG, PNG or WebP image.');
        if (candidate.size > 10 * 1024 * 1024) return setError('The image must be under 10 MB.');
        setError(null);
        onFile(candidate);
    };
    const shown = preview ?? currentUrl;

    return (
        <div>
            <div
                onDragOver={(e) => { e.preventDefault(); setOver(true); }} onDragLeave={() => setOver(false)}
                onDrop={(e) => { e.preventDefault(); setOver(false); accept(e.dataTransfer.files[0]); }}
                className={cn('relative overflow-hidden rounded-xl border-2 border-dashed transition', over ? 'border-gold bg-gold-soft/40' : 'border-line bg-paper/50')}
            >
                {shown ? (
                    <img src={shown} alt="" className="aspect-[4/3] w-full object-cover" />
                ) : (
                    <button type="button" onClick={() => input.current?.click()} className="flex aspect-[4/3] w-full flex-col items-center justify-center gap-2 text-ink-3 hover:text-ink">
                        <ImagePlus className="size-7" />
                        <span className="text-sm font-medium">Drop an image or browse</span>
                        <span className="text-xs">{hint ?? 'JPG, PNG or WebP · up to 10 MB · 1600px+ wide'}</span>
                    </button>
                )}
                <input ref={input} type="file" accept="image/jpeg,image/png,image/webp" className="sr-only" onChange={(e) => { accept(e.target.files?.[0]); e.target.value = ''; }} />
            </div>
            {shown && (
                <div className="mt-2 flex gap-2">
                    <Button size="sm" variant="secondary" onClick={() => input.current?.click()}>Replace</Button>
                    <Button size="sm" variant="ghost" onClick={() => { onFile(null); onRemove?.(); }}><Trash2 className="size-3.5" /> Remove</Button>
                </div>
            )}
            {error && <p role="alert" className="mt-1.5 text-[13px] text-red-700">{error}</p>}
        </div>
    );
}

/* ---------- AI assistant ---------- */

type DraftKey = 'summary' | 'content' | 'seo_title' | 'seo_description' | 'focus_keyword' | 'image_alt' | 'tags';
const draftLabels: Record<DraftKey, string> = {
    summary: 'Summary', content: 'Page content', seo_title: 'SEO title', seo_description: 'Meta description', focus_keyword: 'Focus keyword', image_alt: 'Image alt text', tags: 'Tags',
};

/**
 * Asks the server for a draft, then lets the editor choose which fields to accept.
 * Nothing is written to the record until the form itself is saved.
 */
export function AiAssist({ endpoint, payload, disabledReason, filled, onApply, fields }: {
    endpoint: string; payload: () => Record<string, unknown>; disabledReason?: string | null;
    filled: Partial<Record<DraftKey, boolean>>; onApply: (draft: Partial<ContentDraft>) => void; fields: DraftKey[];
}) {
    const [loading, setLoading] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [draft, setDraft] = useState<ContentDraft | null>(null);
    const [picked, setPicked] = useState<Record<string, boolean>>({});

    const generate = async () => {
        setLoading(true);
        setError(null);
        try {
            const { draft: result } = await api<{ draft: ContentDraft }>(endpoint, payload());
            setDraft(result);
            // Pre-select only the fields that are still empty so existing copy is never overwritten by accident.
            setPicked(Object.fromEntries(fields.map((f) => [f, !filled[f]])));
        } catch (e) {
            setError(e instanceof ApiError ? e.message : 'Could not reach the server.');
        } finally {
            setLoading(false);
        }
    };

    const apply = () => {
        if (!draft) return;
        onApply(Object.fromEntries(fields.filter((f) => picked[f]).map((f) => [f, draft[f]])) as Partial<ContentDraft>);
        setDraft(null);
    };

    return (
        <>
            <div className="rounded-xl border border-gold/30 bg-gold-soft/40 p-4">
                <div className="flex items-start gap-3">
                    <span className="grid size-9 shrink-0 place-items-center rounded-lg bg-white text-gold"><Sparkles className="size-4" /></span>
                    <div className="min-w-0 flex-1">
                        <p className="text-sm font-medium">Content assistant</p>
                        <p className="mt-0.5 text-[13px] text-ink-2">Drafts the summary, page copy with FAQ, SEO title, description, keyword and alt text. You review before anything is applied.</p>
                        {error && <p role="alert" className="mt-2 text-[13px] text-red-700">{error}</p>}
                        <Button variant="gold" size="sm" className="mt-3" onClick={generate} loading={loading} disabled={!!disabledReason} title={disabledReason ?? undefined}>
                            {loading ? 'Writing…' : 'Generate draft'}
                        </Button>
                        {disabledReason && <span className="ml-3 text-xs text-ink-3">{disabledReason}</span>}
                    </div>
                </div>
            </div>

            <Modal
                open={!!draft} onClose={() => setDraft(null)} wide title="Review the draft"
                footer={<><Button variant="secondary" onClick={() => setDraft(null)}>Discard</Button><Button onClick={apply} disabled={!Object.values(picked).some(Boolean)}>Apply selected</Button></>}
            >
                {draft && (
                    <div className="space-y-3">
                        <p className="text-[13px] text-ink-3">
                            Written by {draft.driver === 'anthropic' ? 'Claude' : 'the built-in template writer'}. Fields that already have content are unticked — tick them to replace.
                        </p>
                        {fields.map((field) => {
                            const value = field === 'tags' ? draft.tags.join(', ') : (draft[field] as string);
                            if (!value) return null;
                            return (
                                <label key={field} className={cn('flex cursor-pointer gap-3 rounded-xl border p-3.5 transition', picked[field] ? 'border-ink bg-paper/60' : 'border-line')}>
                                    <input type="checkbox" checked={!!picked[field]} onChange={(e) => setPicked({ ...picked, [field]: e.target.checked })} className="mt-1 size-4 accent-[#16150f]" />
                                    <span className="min-w-0 flex-1">
                                        <span className="flex items-center gap-2 text-[13px] font-medium">
                                            {draftLabels[field]}
                                            {filled[field] && <span className="rounded bg-amber-50 px-1.5 py-0.5 text-[11px] font-normal text-amber-800">replaces existing</span>}
                                        </span>
                                        <span className={cn('mt-1 block whitespace-pre-wrap text-[13px] leading-relaxed text-ink-2', field === 'content' && 'max-h-56 overflow-y-auto rounded-lg bg-white p-3 font-mono text-xs')}>{value}</span>
                                    </span>
                                </label>
                            );
                        })}
                    </div>
                )}
            </Modal>
        </>
    );
}
