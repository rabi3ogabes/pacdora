import { Link } from '@inertiajs/react';
import { Loader2, X } from 'lucide-react';
import {
    useEffect, useId, useRef,
    type ButtonHTMLAttributes, type InputHTMLAttributes, type ReactNode, type Ref, type SelectHTMLAttributes, type TextareaHTMLAttributes,
} from 'react';
import { cn, scoreTone } from '@/lib/utils';
import type { Paginated, Severity } from '@/types';

/* ---------- Buttons ---------- */

type Variant = 'primary' | 'secondary' | 'ghost' | 'danger' | 'gold';
const variants: Record<Variant, string> = {
    primary: 'bg-ink text-paper hover:bg-forest disabled:hover:bg-ink',
    secondary: 'border border-line bg-white text-ink hover:border-ink-3',
    ghost: 'text-ink-2 hover:bg-paper-2 hover:text-ink',
    danger: 'border border-red-200 bg-white text-red-700 hover:bg-red-50',
    gold: 'bg-gold text-white hover:brightness-95',
};
const sizes = { sm: 'h-8 px-3 text-[13px]', md: 'h-10 px-4 text-sm' };
const buttonBase = 'inline-flex shrink-0 items-center justify-center gap-2 rounded-lg font-medium transition disabled:cursor-not-allowed disabled:opacity-50';

interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
    variant?: Variant;
    size?: 'sm' | 'md';
    loading?: boolean;
}

export function Button({ variant = 'primary', size = 'md', loading, className, children, disabled, type = 'button', ...rest }: ButtonProps) {
    return (
        <button type={type} disabled={disabled || loading} className={cn(buttonBase, variants[variant], sizes[size], className)} {...rest}>
            {loading && <Loader2 className="size-4 animate-spin" aria-hidden />}
            {children}
        </button>
    );
}

export function LinkButton({ href, variant = 'secondary', size = 'md', className, children, external }: {
    href: string; variant?: Variant; size?: 'sm' | 'md'; className?: string; children: ReactNode; external?: boolean;
}) {
    const classes = cn(buttonBase, variants[variant], sizes[size], className);
    return external ? (
        <a href={href} target="_blank" rel="noreferrer" className={classes}>{children}</a>
    ) : (
        <Link href={href} className={classes}>{children}</Link>
    );
}

/* ---------- Form controls ---------- */

const control = 'w-full rounded-lg border border-line bg-white px-3 text-sm text-ink placeholder:text-ink-3/70 transition focus:border-ink focus:outline-none focus:ring-2 focus:ring-gold/20 disabled:bg-paper-2';

export function Field({ label, hint, error, counter, children, className }: {
    label: string; hint?: ReactNode; error?: string; counter?: ReactNode; children: (id: string) => ReactNode; className?: string;
}) {
    const id = useId();
    return (
        <div className={className}>
            <div className="mb-1.5 flex items-baseline justify-between gap-3">
                <label htmlFor={id} className="text-[13px] font-medium text-ink">{label}</label>
                {counter}
            </div>
            {children(id)}
            {error ? <p role="alert" className="mt-1.5 text-[13px] text-red-700">{error}</p> : hint ? <p className="mt-1.5 text-[13px] text-ink-3">{hint}</p> : null}
        </div>
    );
}

export const Input = ({ className, ...rest }: InputHTMLAttributes<HTMLInputElement>) => <input className={cn(control, 'h-10', className)} {...rest} />;

export const Textarea = ({ className, ref, ...rest }: TextareaHTMLAttributes<HTMLTextAreaElement> & { ref?: Ref<HTMLTextAreaElement> }) => (
    <textarea ref={ref} className={cn(control, 'py-2.5 leading-relaxed', className)} {...rest} />
);

export const Select = ({ className, children, ...rest }: SelectHTMLAttributes<HTMLSelectElement>) => (
    <select className={cn(control, 'h-10 pr-8', className)} {...rest}>{children}</select>
);

export function Toggle({ checked, onChange, label, description }: { checked: boolean; onChange: (value: boolean) => void; label: string; description?: string }) {
    return (
        <label className="flex cursor-pointer items-start justify-between gap-4 py-1">
            <span>
                <span className="block text-sm font-medium text-ink">{label}</span>
                {description && <span className="mt-0.5 block text-[13px] text-ink-3">{description}</span>}
            </span>
            <button
                type="button" role="switch" aria-checked={checked} aria-label={label} onClick={() => onChange(!checked)}
                className={cn('relative mt-0.5 h-6 w-11 shrink-0 rounded-full transition', checked ? 'bg-forest' : 'bg-line')}
            >
                <span className={cn('absolute left-0.5 top-0.5 size-5 rounded-full bg-white shadow transition', checked && 'translate-x-5')} />
            </button>
        </label>
    );
}

/** Character counter that turns amber/red outside the recommended range. */
export function Counter({ value, min, max }: { value: string; min: number; max: number }) {
    const length = value.length;
    const tone = length === 0 ? 'text-ink-3' : length < min ? 'text-amber-700' : length > max ? 'text-red-700' : 'text-emerald-700';
    return <span className={cn('text-xs tabular-nums', tone)}>{length} / {max}</span>;
}

/* ---------- Surfaces ---------- */

export function Card({ title, description, actions, children, className, padded = true }: {
    title?: ReactNode; description?: ReactNode; actions?: ReactNode; children: ReactNode; className?: string; padded?: boolean;
}) {
    return (
        <section className={cn('rounded-2xl border border-line bg-white shadow-[0_1px_2px_rgb(22_21_15/0.04)]', className)}>
            {(title || actions) && (
                <header className="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
                    <div>
                        <h2 className="text-[15px] font-semibold text-ink">{title}</h2>
                        {description && <p className="mt-0.5 text-[13px] text-ink-3">{description}</p>}
                    </div>
                    {actions}
                </header>
            )}
            <div className={cn(padded && 'p-5')}>{children}</div>
        </section>
    );
}

export function PageHeader({ title, description, actions, back }: { title: string; description?: ReactNode; actions?: ReactNode; back?: { href: string; label: string } }) {
    return (
        <div className="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div className="min-w-0">
                {back && <Link href={back.href} className="mb-2 inline-block text-[13px] text-ink-3 hover:text-ink">← {back.label}</Link>}
                <h1 className="truncate font-display text-[28px] font-medium leading-tight tracking-tight text-ink">{title}</h1>
                {description && <p className="mt-1.5 max-w-2xl text-sm text-ink-3">{description}</p>}
            </div>
            {actions && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
        </div>
    );
}

export function EmptyState({ icon, title, text, action }: { icon?: ReactNode; title: string; text?: string; action?: ReactNode }) {
    return (
        <div className="flex flex-col items-center px-6 py-16 text-center">
            {icon && <div className="mb-4 grid size-12 place-items-center rounded-full bg-paper-2 text-ink-3">{icon}</div>}
            <p className="font-display text-xl text-ink">{title}</p>
            {text && <p className="mt-1.5 max-w-sm text-sm text-ink-3">{text}</p>}
            {action && <div className="mt-5">{action}</div>}
        </div>
    );
}

/* ---------- Badges & indicators ---------- */

const tones = {
    neutral: 'bg-paper-2 text-ink-2',
    green: 'bg-emerald-50 text-emerald-800',
    amber: 'bg-amber-50 text-amber-800',
    red: 'bg-red-50 text-red-700',
    blue: 'bg-sky-50 text-sky-800',
    gold: 'bg-gold-soft text-[#7a5a22]',
};

export function Badge({ tone = 'neutral', children, className }: { tone?: keyof typeof tones; children: ReactNode; className?: string }) {
    return <span className={cn('inline-flex items-center gap-1 whitespace-nowrap rounded-md px-2 py-0.5 text-xs font-medium', tones[tone], className)}>{children}</span>;
}

export function StatusBadge({ status }: { status: string }) {
    const map: Record<string, [keyof typeof tones, string]> = {
        published: ['green', 'Published'], draft: ['neutral', 'Draft'], review: ['amber', 'In review'],
        completed: ['green', 'Completed'], running: ['blue', 'Running'], pending: ['blue', 'Queued'], failed: ['red', 'Failed'],
    };
    const [tone, label] = map[status] ?? ['neutral', status];
    return <Badge tone={tone}>{label}</Badge>;
}

export function SeverityBadge({ severity, count }: { severity: Severity; count?: number }) {
    const tone = severity === 'critical' ? 'red' : severity === 'warning' ? 'amber' : 'blue';
    return <Badge tone={tone}>{count !== undefined ? `${count} ` : ''}{severity}</Badge>;
}

const ringColor = { good: '#15803d', ok: '#b45309', bad: '#b91c1c' };

export function ScoreRing({ score, size = 56, label }: { score: number | null; size?: number; label?: string }) {
    const stroke = Math.max(4, size / 11);
    const radius = (size - stroke) / 2;
    const circumference = 2 * Math.PI * radius;
    const value = score ?? 0;
    return (
        <div className="relative shrink-0" style={{ width: size, height: size }} role="img" aria-label={`${label ?? 'Score'} ${score ?? 'not available'}${score !== null ? ' out of 100' : ''}`}>
            <svg width={size} height={size} className="-rotate-90">
                <circle cx={size / 2} cy={size / 2} r={radius} fill="none" stroke="#ece7dd" strokeWidth={stroke} />
                {score !== null && (
                    <circle
                        cx={size / 2} cy={size / 2} r={radius} fill="none" stroke={ringColor[scoreTone(value)]} strokeWidth={stroke} strokeLinecap="round"
                        strokeDasharray={circumference} strokeDashoffset={circumference * (1 - value / 100)} className="transition-[stroke-dashoffset] duration-700"
                    />
                )}
            </svg>
            <span className="absolute inset-0 grid place-items-center font-semibold tabular-nums text-ink" style={{ fontSize: size * 0.3 }}>{score ?? '–'}</span>
        </div>
    );
}

export function ScorePill({ score }: { score: number }) {
    const tone = scoreTone(score);
    return <Badge tone={tone === 'good' ? 'green' : tone === 'ok' ? 'amber' : 'red'} className="tabular-nums">{score}</Badge>;
}

export function ProgressBar({ value, className }: { value: number; className?: string }) {
    const tone = value >= 85 ? 'bg-emerald-600' : value >= 55 ? 'bg-amber-500' : 'bg-red-500';
    return (
        <div className={cn('h-1.5 w-full overflow-hidden rounded-full bg-paper-2', className)} role="progressbar" aria-valuenow={value} aria-valuemin={0} aria-valuemax={100}>
            <div className={cn('h-full rounded-full transition-all duration-500', tone)} style={{ width: `${Math.min(100, Math.max(0, value))}%` }} />
        </div>
    );
}

/* ---------- Table & pagination ---------- */

export const Th = ({ children, className }: { children?: ReactNode; className?: string }) => (
    <th scope="col" className={cn('whitespace-nowrap px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-3', className)}>{children}</th>
);
export const Td = ({ children, className }: { children?: ReactNode; className?: string }) => <td className={cn('px-4 py-3 align-middle text-sm', className)}>{children}</td>;

export function Table({ head, children }: { head: ReactNode; children: ReactNode }) {
    return (
        <div className="overflow-x-auto">
            <table className="w-full min-w-[640px] border-collapse">
                <thead className="border-b border-line bg-paper/60"><tr>{head}</tr></thead>
                <tbody className="divide-y divide-line">{children}</tbody>
            </table>
        </div>
    );
}

export function Pagination<T>({ page }: { page: Paginated<T> }) {
    if (page.last_page <= 1) {
        return page.total > 0 ? <p className="border-t border-line px-5 py-3 text-[13px] text-ink-3">{page.total} result{page.total === 1 ? '' : 's'}</p> : null;
    }
    return (
        <nav className="flex flex-wrap items-center justify-between gap-3 border-t border-line px-5 py-3" aria-label="Pagination">
            <p className="text-[13px] text-ink-3">{page.from}–{page.to} of {page.total}</p>
            <div className="flex flex-wrap gap-1">
                {page.links.map((link, i) => {
                    const label = link.label.replace('&laquo;', '‹').replace('&raquo;', '›').replace('Previous', '').replace('Next', '').trim() || '…';
                    const classes = cn('grid h-8 min-w-8 place-items-center rounded-md px-2 text-[13px] tabular-nums', link.active ? 'bg-ink text-paper' : 'text-ink-2 hover:bg-paper-2', !link.url && 'pointer-events-none opacity-40');
                    return link.url ? (
                        <Link key={i} href={link.url} preserveScroll className={classes} aria-current={link.active ? 'page' : undefined}>{label}</Link>
                    ) : (
                        <span key={i} className={classes}>{label}</span>
                    );
                })}
            </div>
        </nav>
    );
}

/* ---------- Dialog ---------- */

export function Modal({ open, onClose, title, children, footer, wide }: { open: boolean; onClose: () => void; title: string; children: ReactNode; footer?: ReactNode; wide?: boolean }) {
    const ref = useRef<HTMLDialogElement>(null);
    useEffect(() => {
        const dialog = ref.current;
        if (!dialog) return;
        if (open && !dialog.open) dialog.showModal();
        if (!open && dialog.open) dialog.close();
    }, [open]);

    return (
        <dialog
            ref={ref} onClose={onClose} onClick={(e) => e.target === ref.current && onClose()}
            className={cn('m-auto w-[calc(100%-2rem)] rounded-2xl border border-line bg-white p-0 text-ink shadow-2xl backdrop:bg-ink/40 backdrop:backdrop-blur-[2px]', wide ? 'max-w-3xl' : 'max-w-md')}
        >
            {open && (
                <div className="flex max-h-[85vh] flex-col">
                    <header className="flex items-center justify-between gap-4 border-b border-line px-5 py-4">
                        <h2 className="text-base font-semibold">{title}</h2>
                        <button type="button" onClick={onClose} className="grid size-8 place-items-center rounded-md text-ink-3 hover:bg-paper-2 hover:text-ink" aria-label="Close"><X className="size-4" /></button>
                    </header>
                    <div className="overflow-y-auto p-5">{children}</div>
                    {footer && <footer className="flex justify-end gap-2 border-t border-line bg-paper/50 px-5 py-3.5">{footer}</footer>}
                </div>
            )}
        </dialog>
    );
}

export function ConfirmDialog({ open, onClose, onConfirm, title, text, confirmLabel = 'Delete', loading }: {
    open: boolean; onClose: () => void; onConfirm: () => void; title: string; text: string; confirmLabel?: string; loading?: boolean;
}) {
    return (
        <Modal
            open={open} onClose={onClose} title={title}
            footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button variant="danger" onClick={onConfirm} loading={loading}>{confirmLabel}</Button></>}
        >
            <p className="text-sm leading-relaxed text-ink-2">{text}</p>
        </Modal>
    );
}
