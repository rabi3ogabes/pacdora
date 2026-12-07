import { useForm, usePage } from '@inertiajs/react';
import { useEffect, type FormEvent } from 'react';
import { Button, Field, Input, Modal } from '@/components/ui';
import type { SharedProps } from '@/types';

export default function AccountDialog({ open, onClose }: { open: boolean; onClose: () => void }) {
    const { auth } = usePage<SharedProps>().props;
    const form = useForm({ name: auth.user?.name ?? '', current_password: '', password: '', password_confirmation: '' });
    useEffect(() => {
        if (!open) return;
        form.clearErrors();
        form.setData({ name: auth.user?.name ?? '', current_password: '', password: '', password_confirmation: '' });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [open]);
    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put('/admin/account', { preserveScroll: true, onSuccess: onClose });
    };
    return (
        <Modal open={open} onClose={onClose} title="Your account">
            <form onSubmit={submit} className="space-y-5" noValidate>
                <Field label="Name" error={form.errors.name}>{(id) => <Input id={id} value={form.data.name} required maxLength={120} autoComplete="name" onChange={(e) => form.setData('name', e.target.value)} />}</Field>
                <p className="border-t border-line pt-4 text-[13px] text-ink-3">Change password — leave empty to keep your current one. Other signed-in devices are signed out.</p>
                <Field label="Current password" error={form.errors.current_password}>{(id) => <Input id={id} type="password" value={form.data.current_password} autoComplete="current-password" onChange={(e) => form.setData('current_password', e.target.value)} />}</Field>
                <Field label="New password" error={form.errors.password} hint="At least 10 characters.">{(id) => <Input id={id} type="password" value={form.data.password} autoComplete="new-password" onChange={(e) => form.setData('password', e.target.value)} />}</Field>
                <Field label="Confirm new password">{(id) => <Input id={id} type="password" value={form.data.password_confirmation} autoComplete="new-password" onChange={(e) => form.setData('password_confirmation', e.target.value)} />}</Field>
                <div className="flex justify-end gap-2 pt-1">
                    <Button variant="secondary" onClick={onClose}>Cancel</Button>
                    <Button type="submit" loading={form.processing}>Save</Button>
                </div>
            </form>
        </Modal>
    );
}
