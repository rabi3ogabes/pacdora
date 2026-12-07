export interface SharedProps {
    auth: { user: { id: number; name: string; email: string; role: 'admin' | 'editor' } | null };
    app: { name: string; url: string; ai_driver: string | null; seo_score: number | null };
    flash: { success?: string | null; error?: string | null; payload?: unknown };
    errors: Record<string, string>;
    [key: string]: unknown;
}

export interface Paginated<T> {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: { url: string | null; label: string; active: boolean }[];
}

export interface Option {
    id: number;
    label: string;
}

export type Severity = 'critical' | 'warning' | 'notice';

export interface SeoIssue {
    code: string;
    severity: Severity;
    group: string;
    title: string;
    detail?: string;
    fix: string;
    items?: string[];
}

export interface IssueSummary {
    code: string;
    severity: Severity;
    group: string;
    title: string;
    fix: string;
    pages: number;
}

export interface AuditSummary {
    id: number;
    score: number;
    pages: number;
    critical: number;
    warning: number;
    notice: number;
    finished_at: string | null;
    duration: number | null;
    issues: IssueSummary[];
    types: Record<string, { pages: number; score: number }>;
    images: { total: number; flagged: number };
    clean_pages: number;
}

export interface ReportRow {
    id: number;
    path: string;
    type: string;
    score: number;
    title: string | null;
    word_count: number;
    critical: number;
    warning: number;
    notice: number;
    edit_url: string | null;
}

export interface ContentDraft {
    summary: string;
    content: string;
    seo_title: string;
    seo_description: string;
    focus_keyword: string;
    image_alt: string;
    tags: string[];
    driver: string;
}
