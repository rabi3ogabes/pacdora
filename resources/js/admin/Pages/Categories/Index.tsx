import { Link, router } from '@inertiajs/react';
import { ArrowDown, ArrowUp, Check, ExternalLink, FolderTree, Minus, Plus } from 'lucide-react';
import Layout from '@/components/Layout';
import { Badge, Card, EmptyState, LinkButton, PageHeader } from '@/components/ui';
import { cn, formatNumber } from '@/lib/utils';

interface Node {
    id: number; name: string; slug: string; is_published: boolean; mockups_count: number; public_url: string;
    has_content: boolean; has_seo: boolean; children: Node[];
}

function Flag({ ok, label }: { ok: boolean; label: string }) {
    return (
        <span className={cn('inline-flex items-center gap-1 text-xs', ok ? 'text-emerald-700' : 'text-ink-3')} title={ok ? `${label}: done` : `${label}: missing`}>
            {ok ? <Check className="size-3.5" /> : <Minus className="size-3.5" />} {label}
        </span>
    );
}

function Row({ node, siblings, index, depth }: { node: Node; siblings: Node[]; index: number; depth: number }) {
    const move = (delta: number) => {
        const ids = siblings.map((s) => s.id);
        const [id] = ids.splice(index, 1);
        ids.splice(index + delta, 0, id);
        router.post('/admin/categories/reorder', { ids }, { preserveScroll: true });
    };
    const arrow = 'grid size-7 place-items-center rounded-md text-ink-3 hover:bg-paper-2 hover:text-ink disabled:opacity-30 disabled:hover:bg-transparent';

    return (
        <>
            <li className="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-line px-5 py-3 first:border-t-0" style={{ paddingLeft: 20 + depth * 28 }}>
                <div className="flex shrink-0 gap-0.5">
                    <button type="button" className={arrow} disabled={index === 0} onClick={() => move(-1)} aria-label={`Move ${node.name} up`}><ArrowUp className="size-4" /></button>
                    <button type="button" className={arrow} disabled={index === siblings.length - 1} onClick={() => move(1)} aria-label={`Move ${node.name} down`}><ArrowDown className="size-4" /></button>
                </div>
                <div className="min-w-0 flex-1">
                    <Link href={`/admin/categories/${node.id}/edit`} className={cn('font-medium hover:text-gold', depth === 0 && 'text-[15px]')}>{node.name}</Link>
                    <div className="truncate text-xs text-ink-3">/mockups/{node.slug}</div>
                </div>
                <div className="flex items-center gap-4">
                    <Flag ok={node.has_content} label="Content" />
                    <Flag ok={node.has_seo} label="SEO" />
                    <span className="w-24 text-right text-sm tabular-nums text-ink-2">{formatNumber(node.mockups_count)} mockups</span>
                    {node.is_published ? <Badge tone="green">Live</Badge> : <Badge>Hidden</Badge>}
                    <Link href={`/admin/categories/create?parent=${node.id}`} className={arrow} aria-label={`Add sub-category to ${node.name}`} title="Add sub-category"><Plus className="size-4" /></Link>
                    <a href={node.public_url} target="_blank" rel="noreferrer" className={arrow} aria-label={`View ${node.name} on the site`}><ExternalLink className="size-4" /></a>
                </div>
            </li>
            {node.children.map((child, i) => <Row key={child.id} node={child} siblings={node.children} index={i} depth={depth + 1} />)}
        </>
    );
}

export default function Index({ tree, total }: { tree: Node[]; total: number }) {
    return (
        <Layout title="Categories">
            <PageHeader title="Categories" description={`${formatNumber(total)} categories. The order here is the order used in the site navigation.`}
                actions={<LinkButton href="/admin/categories/create" variant="primary"><Plus className="size-4" /> New category</LinkButton>} />
            {tree.length === 0 ? (
                <Card><EmptyState icon={<FolderTree className="size-6" />} title="No categories yet" text="Create your first category to organise the library."
                    action={<LinkButton href="/admin/categories/create" variant="primary">New category</LinkButton>} /></Card>
            ) : (
                <Card padded={false}><ul>{tree.map((node, i) => <Row key={node.id} node={node} siblings={tree} index={i} depth={0} />)}</ul></Card>
            )}
        </Layout>
    );
}
