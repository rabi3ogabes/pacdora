import { Link } from '@inertiajs/react';
import { FileText, Plus } from 'lucide-react';
import Layout from '@/components/Layout';
import { Badge, Card, EmptyState, LinkButton, PageHeader, Table, Td, Th } from '@/components/ui';
import { timeAgo } from '@/lib/utils';

interface Row { id: number; title: string; slug: string; is_published: boolean; has_seo: boolean; updated_at: string | null }

export default function Index({ pages }: { pages: Row[] }) {
    return (
        <Layout title="Pages">
            <PageHeader title="Pages" description="Standalone pages such as About, Licence and Contact."
                actions={<LinkButton href="/admin/pages/create" variant="primary"><Plus className="size-4" /> New page</LinkButton>} />
            {pages.length === 0 ? (
                <Card><EmptyState icon={<FileText className="size-6" />} title="No pages yet" text="Add an About or Licence page to build trust with visitors and search engines."
                    action={<LinkButton href="/admin/pages/create" variant="primary">New page</LinkButton>} /></Card>
            ) : (
                <Card padded={false}>
                    <Table head={<tr><Th>Page</Th><Th>SEO</Th><Th>Status</Th><Th>Updated</Th></tr>}>
                        {pages.map((page) => (
                            <tr key={page.id} className="border-t border-line hover:bg-paper/60">
                                <Td>
                                    <Link href={`/admin/pages/${page.id}/edit`} className="font-medium hover:text-gold">{page.title}</Link>
                                    <div className="text-xs text-ink-3">/{page.slug}</div>
                                </Td>
                                <Td>{page.has_seo ? <Badge tone="green">Complete</Badge> : <Badge tone="amber">Needs meta</Badge>}</Td>
                                <Td>{page.is_published ? <Badge tone="green">Live</Badge> : <Badge>Hidden</Badge>}</Td>
                                <Td className="text-ink-3">{page.updated_at ? timeAgo(page.updated_at) : '—'}</Td>
                            </tr>
                        ))}
                    </Table>
                </Card>
            )}
        </Layout>
    );
}
