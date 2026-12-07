import { router, useForm, usePage } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';
import Layout from '@/components/Layout';
import { Badge, Button, Card, ConfirmDialog, Field, Input, Modal, PageHeader, Select, Table, Td, Th, Toggle } from '@/components/ui';
import { timeAgo } from '@/lib/utils';
import type { SharedProps } from '@/types';

interface User { id: number; name: string; email: string; role: 'admin' | 'editor'; is_active: boolean; last_login_at: string | null }

function UserModal({ user, open, onClose }: { user: User | null; open: boolean; onClose: () => void }) {
    const form = useForm({ name: '', email: '', role: 'editor' as string, is_active: true, password: '' });
    useEffect(() => {
        if (!open) return;
        form.clearErrors();
        form.setData({ name: user?.name ?? '', email: user?.email ?? '', role: user?.role ?? 'editor', is_active: user?.is_active ?? true, password: '' });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open, user]);
    const submit = (e: FormEvent) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };
        if (user) form.put(`/admin/users/${user.id}`, options);
        else form.post('/admin/users', options);
    };
    return (
        <Modal open={open} onClose={onClose} title={user ? 'Edit user' : 'New user'}>
            <form onSubmit={submit} className="space-y-5" noValidate>
                <Field label="Name" error={form.errors.name}>{(id) => <Input id={id} value={form.data.name} required maxLength={120} autoComplete="off" onChange={(e) => form.setData('name', e.target.value)} />}</Field>
                <Field label="Email" error={form.errors.email}>{(id) => <Input id={id} type="email" value={form.data.email} required maxLength={190} autoComplete="off" onChange={(e) => form.setData('email', e.target.value)} />}</Field>
                <Field label="Role" error={form.errors.role} hint="Editors manage content and SEO. Administrators also manage settings and users.">
                    {(id) => <Select id={id} value={form.data.role} onChange={(e) => form.setData('role', e.target.value)}><option value="editor">Editor</option><option value="admin">Administrator</option></Select>}
                </Field>
                <Field label={user ? 'New password' : 'Password'} error={form.errors.password} hint={user ? 'Leave empty to keep the current password.' : 'At least 10 characters.'}>
                    {(id) => <Input id={id} type="password" value={form.data.password} autoComplete="new-password" onChange={(e) => form.setData('password', e.target.value)} />}
                </Field>
                {user && <Toggle checked={form.data.is_active} onChange={(v) => form.setData('is_active', v)} label="Active" description="Inactive users cannot sign in." />}
                <div className="flex justify-end gap-2 pt-1">
                    <Button variant="secondary" onClick={onClose}>Cancel</Button>
                    <Button type="submit" loading={form.processing}>{user ? 'Save' : 'Create user'}</Button>
                </div>
            </form>
        </Modal>
    );
}

export default function Index({ users }: { users: User[] }) {
    const { auth } = usePage<SharedProps>().props;
    const [editing, setEditing] = useState<User | null>(null);
    const [open, setOpen] = useState(false);
    const [removing, setRemoving] = useState<User | null>(null);

    return (
        <Layout title="Users">
            <PageHeader title="Users" description="People who can sign in to this dashboard."
                actions={<Button onClick={() => { setEditing(null); setOpen(true); }}><Plus className="size-4" /> New user</Button>} />
            <Card padded={false}>
                <Table head={<tr><Th>User</Th><Th>Role</Th><Th>Status</Th><Th>Last sign-in</Th><Th /></tr>}>
                    {users.map((user) => (
                        <tr key={user.id} className="border-t border-line hover:bg-paper/60">
                            <Td><span className="font-medium">{user.name}</span>{user.id === auth.user?.id && <span className="ml-2 text-xs text-ink-3">(you)</span>}<div className="text-xs text-ink-3">{user.email}</div></Td>
                            <Td><Badge tone={user.role === 'admin' ? 'gold' : 'neutral'}>{user.role === 'admin' ? 'Administrator' : 'Editor'}</Badge></Td>
                            <Td>{user.is_active ? <Badge tone="green">Active</Badge> : <Badge tone="red">Inactive</Badge>}</Td>
                            <Td className="text-ink-3">{user.last_login_at ? timeAgo(user.last_login_at) : 'Never'}</Td>
                            <Td className="text-right">
                                <button type="button" onClick={() => { setEditing(user); setOpen(true); }} className="inline-grid size-8 place-items-center rounded-lg text-ink-3 hover:bg-paper-2 hover:text-ink" aria-label={`Edit ${user.name}`}><Pencil className="size-4" /></button>
                                {user.id !== auth.user?.id && <button type="button" onClick={() => setRemoving(user)} className="inline-grid size-8 place-items-center rounded-lg text-ink-3 hover:bg-red-50 hover:text-red-700" aria-label={`Delete ${user.name}`}><Trash2 className="size-4" /></button>}
                            </Td>
                        </tr>
                    ))}
                </Table>
            </Card>
            <UserModal user={editing} open={open} onClose={() => setOpen(false)} />
            <ConfirmDialog open={!!removing} onClose={() => setRemoving(null)} title={`Delete ${removing?.name ?? 'user'}?`} text="They lose access immediately. Content they created is kept."
                onConfirm={() => removing && router.delete(`/admin/users/${removing.id}`, { preserveScroll: true, onFinish: () => setRemoving(null) })} />
        </Layout>
    );
}
