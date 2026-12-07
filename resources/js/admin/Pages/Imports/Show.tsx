import { router } from '@inertiajs/react';
import { CheckCircle2, Loader2, XCircle } from 'lucide-react';
import Layout from '@/components/Layout';
import { Card, LinkButton, PageHeader, ProgressBar, Table, Td, Th } from '@/components/ui';
import { formatDate, formatNumber } from '@/lib/utils';
import { usePoll } from '@/lib/usePoll';
import type { Run } from './Index';

interface Props { run: Run & { log: { row: number; title: string; message: string }[]; options: Record<string, unknown> } }

export default function Show({ run }: Props) {
    const active = run.status === 'pending' || run.status === 'running';
    usePoll(active, 2000, () => router.reload({ only: ['run'] }));
    const done = run.created + run.updated + run.skipped + run.failed;

    return (
        <Layout title={`Import #${run.id}`}>
            <PageHeader title={run.label || `Import #${run.id}`} back={{ href: '/admin/imports', label: 'Import' }}
                description={`${run.source.toUpperCase()} import${run.user ? ` by ${run.user}` : ''}${run.created_at ? ` · ${formatDate(run.created_at)}` : ''}`}
                actions={!active && <LinkButton href="/admin/mockups?sort=newest">View mockups</LinkButton>} />

            <Card>
                <div className="flex items-center gap-3" aria-live="polite">
                    {active ? <Loader2 className="size-5 animate-spin text-gold" /> : run.status === 'completed' ? <CheckCircle2 className="size-5 text-emerald-700" /> : <XCircle className="size-5 text-red-700" />}
                    <p className="font-medium">
                        {active ? `Importing… ${formatNumber(done)} of ${formatNumber(run.total)}` : run.status === 'completed' ? 'Import finished' : 'Import failed'}
                    </p>
                </div>
                {active && <ProgressBar value={run.total ? (done / run.total) * 100 : 5} className="mt-4" />}
                {active && <p className="mt-2 text-xs text-ink-3">You can leave this page; the import keeps running.</p>}
                <dl className="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-4">
                    {[['Created', run.created], ['Updated', run.updated], ['Skipped', run.skipped], ['Failed', run.failed]].map(([label, value]) => (
                        <div key={label} className="rounded-xl bg-paper px-4 py-3">
                            <dt className="text-xs text-ink-3">{label}</dt>
                            <dd className={`mt-0.5 text-2xl font-semibold tabular-nums ${label === 'Failed' && (value as number) > 0 ? 'text-red-700' : ''}`}>{formatNumber(value as number)}</dd>
                        </div>
                    ))}
                </dl>
            </Card>

            {run.log.length > 0 && (
                <Card title="Rows that need attention" description="Fix these in your file and import again; rows already imported are matched and updated, not duplicated." className="mt-6" padded={false}>
                    <Table head={<tr><Th>Row</Th><Th>Title</Th><Th>Problem</Th></tr>}>
                        {run.log.map((entry, i) => (
                            <tr key={i} className="border-t border-line">
                                <Td className="tabular-nums text-ink-3">{entry.row || '—'}</Td>
                                <Td>{entry.title || '—'}</Td>
                                <Td className="text-red-800">{entry.message}</Td>
                            </tr>
                        ))}
                    </Table>
                </Card>
            )}
        </Layout>
    );
}
