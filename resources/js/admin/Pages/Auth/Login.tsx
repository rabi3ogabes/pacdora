import { Head, useForm } from '@inertiajs/react';
import { Boxes } from 'lucide-react';
import type { FormEvent } from 'react';
import { Button, Field, Input } from '@/components/ui';

export default function Login() {
    const form = useForm({ email: '', password: '', remember: false });
    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/admin/login', { onFinish: () => form.reset('password') });
    };

    return (
        <div className="grid min-h-screen bg-paper font-sans text-ink lg:grid-cols-2">
            <Head title="Sign in" />
            <div className="relative hidden overflow-hidden bg-ink p-14 text-paper lg:flex lg:flex-col lg:justify-between">
                <div className="pointer-events-none absolute inset-0 bg-[radial-gradient(40rem_26rem_at_15%_110%,rgba(166,124,55,0.35),transparent)]" />
                <div className="relative flex items-center gap-2.5">
                    <span className="grid size-9 place-items-center rounded-lg bg-paper text-ink"><Boxes className="size-4" /></span>
                    <span className="font-display text-xl">Studio</span>
                </div>
                <div className="relative">
                    <p className="font-display text-4xl leading-tight tracking-tight">Your catalogue, your content, your search performance — in one place.</p>
                    <p className="mt-5 max-w-md text-paper/60">Manage mockups and collections, generate page copy, and keep every page healthy with the built-in SEO audit.</p>
                </div>
            </div>
            <div className="flex items-center justify-center px-6 py-16">
                <form onSubmit={submit} className="w-full max-w-sm space-y-5" noValidate>
                    <div>
                        <h1 className="font-display text-3xl font-medium tracking-tight">Sign in</h1>
                        <p className="mt-1.5 text-sm text-ink-3">Use your team account to continue.</p>
                    </div>
                    <Field label="Email" error={form.errors.email}>
                        {(id) => <Input id={id} type="email" autoComplete="username" autoFocus required value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} />}
                    </Field>
                    <Field label="Password" error={form.errors.password}>
                        {(id) => <Input id={id} type="password" autoComplete="current-password" required value={form.data.password} onChange={(e) => form.setData('password', e.target.value)} />}
                    </Field>
                    <label className="flex items-center gap-2 text-sm text-ink-2">
                        <input type="checkbox" checked={form.data.remember} onChange={(e) => form.setData('remember', e.target.checked)} className="size-4 accent-[#16150f]" />
                        Keep me signed in
                    </label>
                    <Button type="submit" className="w-full" loading={form.processing}>Sign in</Button>
                </form>
            </div>
        </div>
    );
}
