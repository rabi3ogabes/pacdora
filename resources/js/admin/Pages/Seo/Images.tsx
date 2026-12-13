import { Link } from '@inertiajs/react';
import { CheckCircle2, ImageIcon, Pencil } from 'lucide-react';
import Layout from '@/components/Layout';
import { Badge, Card, EmptyState, LinkButton, PageHeader, Pagination } from '@/components/ui';
import { formatNumber } from '@/lib/utils';
import type { AuditSummary, Paginated, ReportRow } from '@/types';

export interface AuditImage { src: string; alt: string | null; bytes: number | null; format: string | null; flags: string[] }
type Row = ReportRow & { images: AuditImage[]; image_issues: string[] };

export const flagLabels: Record<string, { label: string; tone: 'red' | 'amber' | 'neutral' }> = {
    alt_missing: { label: 'No alt text', tone: 'red' },
    alt_weak: { label: 'Weak alt text', tone: 'amber' },
    heavy: { label: 'Heavy file', tone: 'amber' },
    legacy_format: { label: 'Not WebP/AVIF', tone: 'neutral' },
    no_dimensions: { label: 'No width/height', tone: 'neutral' },
};

export function ImageRow({ image }: { image: AuditImage }) {
    return (
        <li className="flex items-center gap-3 py-2.5">
            <img src={image.src} alt="" loading="lazy" className="size-14 shrink-0 rounded-lg border border-line bg-paper object-cover" />
            <div className="min-w-0 flex-1">
                <p className="truncate text-[13px]">{image.alt ? <>“{image.alt}”</> : <span className="italic text-ink-3">No alt text</span>}</p>
                <p className="truncate text-xs text-ink-3">{image.src.split('/').pop()}{image.bytes ? ` · ${Math.round(image.bytes / 1024)} KB` : ''}{image.format ? ` · ${image.format.toUpperCase()}` : ''}</p>
            </div>
            <div className="flex shrink-0 flex-wrap justify-end gap-1.5">
                {image.flags.length === 0 ? <Badge tone="green">OK</Badge> : image.flags.map((flag) => <Badge key={flag} tone={flagLabels[flag]?.tone ?? 'neutral'}>{flagLabels[flag]?.label ?? flag}</Badge>)}
            </div>
        </li>
    );
}

export default function Images({ audit, reports }: { audit: AuditSummary | null; reports: Paginated<Row> | null }) {
    return (
        <Layout title="Image report">
            <PageHeader title="Image report" back={{ href: '/admin/seo', label: 'SEO audit' }}
                description={audit ? `${formatNumber(audit.images.flagged)} of ${formatNumber(audit.images.total)} images need work: missing or weak alt text, heavy files, legacy formats or missing dimensions.` : undefined} />
            {!audit || !reports ? (
                <Card><EmptyState icon={<ImageIcon className="size-6" />} title="No audit yet" text="Run an audit to check every image on the site." action={<LinkButton href="/admin/seo" variant="primary">Go to SEO audit</LinkButton>} /></Card>
            ) : reports.data.length === 0 ? (
                <Card><EmptyState icon={<CheckCircle2 className="size-6 text-emerald-700" />} title="Every image passed" text="All images have descriptive alt text, modern formats and sensible file sizes." /></Card>
            ) : (
                <div className="space-y-4">
                    {reports.data.map((row) => (
                        <Card key={row.id} padded={false}>
                            <div className="flex flex-wrap items-center gap-3 border-b border-line px-5 py-3.5">
                                <div className="min-w-0 flex-1">
                                    <Link href={`/admin/seo/reports/${row.id}`} className="font-medium hover:text-gold">{row.title || row.path}</Link>
                                    <p className="truncate text-xs text-ink-3">{row.path} · {row.image_issues.join(' · ')}</p>
                                </div>
                                {row.edit_url && <LinkButton href={row.edit_url} size="sm"><Pencil className="size-3.5" /> Fix in editor</LinkButton>}
                            </div>
                            <ul className="divide-y divide-line px-5">{row.images.map((image, i) => <ImageRow key={i} image={image} />)}</ul>
                        </Card>
                    ))}
                    <Pagination page={reports} />
                </div>
            )}
        </Layout>
    );
}
