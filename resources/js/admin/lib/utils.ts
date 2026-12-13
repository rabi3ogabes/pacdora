import { clsx, type ClassValue } from 'clsx';

export const cn = (...inputs: ClassValue[]) => clsx(inputs);

function xsrf(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);
    return match ? decodeURIComponent(match[1]) : '';
}

export class ApiError extends Error {
    constructor(
        message: string,
        public status: number,
        public errors: Record<string, string[]> = {},
    ) {
        super(message);
    }
}

/** JSON/FormData request to an admin endpoint with CSRF protection. */
export async function api<T>(url: string, body?: Record<string, unknown> | FormData, method = 'POST'): Promise<T> {
    const isForm = body instanceof FormData;
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': xsrf(),
            ...(isForm || !body ? {} : { 'Content-Type': 'application/json' }),
        },
        body: body ? (isForm ? body : JSON.stringify(body)) : undefined,
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok) {
        const first = data.errors ? (Object.values(data.errors)[0] as string[])[0] : null;
        throw new ApiError(
            first ?? data.message ?? (response.status === 429 ? 'Too many requests. Wait a moment and retry.' : 'Something went wrong. Please try again.'),
            response.status,
            data.errors ?? {},
        );
    }
    return data as T;
}

export function timeAgo(iso: string | null | undefined): string {
    if (!iso) return '—';
    const seconds = Math.round((Date.now() - new Date(iso).getTime()) / 1000);
    const units: [number, Intl.RelativeTimeFormatUnit][] = [
        [60, 'second'], [60, 'minute'], [24, 'hour'], [30, 'day'], [12, 'month'], [Number.MAX_SAFE_INTEGER, 'year'],
    ];
    const formatter = new Intl.RelativeTimeFormat('en', { numeric: 'auto' });
    let value = seconds;
    for (const [step, unit] of units) {
        if (Math.abs(value) < step) return formatter.format(-Math.round(value), unit);
        value /= step;
    }
    return '—';
}

export const formatDate = (iso: string | null | undefined) =>
    iso ? new Date(iso).toLocaleDateString('en', { year: 'numeric', month: 'short', day: 'numeric' }) : '—';

export const formatNumber = (n: number) => new Intl.NumberFormat('en').format(n);

export const scoreTone = (score: number) => (score >= 90 ? 'good' : score >= 70 ? 'ok' : 'bad');

export const wordCount = (text: string) => (text.trim() ? text.trim().split(/\s+/).length : 0);

export function slugify(text: string): string {
    return text
        .normalize('NFKD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}
