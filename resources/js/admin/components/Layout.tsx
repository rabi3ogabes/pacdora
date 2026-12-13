import AccountDialog from '@/components/AccountDialog';
import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Boxes, CheckCircle2, CornerUpRight, ExternalLink, FileText, FolderTree, Gauge, Image as ImageIcon, LayoutDashboard, LogOut, Menu, Settings,
    Sparkles, TriangleAlert, Upload, Users, X,
} from 'lucide-react';
import { useEffect, useState, type ReactNode } from 'react';
import { cn } from '@/lib/utils';
import type { SharedProps } from '@/types';
import { ScoreRing } from './ui';

interface NavItem { href: string; label: string; icon: typeof LayoutDashboard; exact?: boolean }
const groups: { label: string; adminOnly?: boolean; items: NavItem[] }[] = [
    { label: 'Catalogue', items: [
        { href: '/admin', label: 'Dashboard', icon: LayoutDashboard, exact: true },
        { href: '/admin/mockups', label: 'Mockups', icon: Boxes },
        { href: '/admin/categories', label: 'Categories', icon: FolderTree },
        { href: '/admin/pages', label: 'Pages', icon: FileText },
        { href: '/admin/imports', label: 'Import', icon: Upload },
    ] },
    { label: 'Search performance', items: [
        { href: '/admin/seo', label: 'SEO Center', icon: Gauge, exact: true },
        { href: '/admin/seo/pages', label: 'Page audit', icon: FileText },
        { href: '/admin/seo/images', label: 'Image audit', icon: ImageIcon },
        { href: '/admin/redirects', label: 'Redirects', icon: CornerUpRight },
    ] },
    { label: 'Administration', adminOnly: true, items: [
        { href: '/admin/settings', label: 'Settings', icon: Settings },
        { href: '/admin/users', label: 'Team', icon: Users },
    ] },
];

function Toasts() {
    const { flash } = usePage<SharedProps>().props;
    const [toast, setToast] = useState<{ type: 'success' | 'error'; text: string } | null>(null);

    useEffect(() => {
        if (flash.error) setToast({ type: 'error', text: flash.error });
        else if (flash.success) setToast({ type: 'success', text: flash.success });
    }, [flash]);

    useEffect(() => {
        if (!toast) return;
        const timer = setTimeout(() => setToast(null), toast.type === 'error' ? 7000 : 4000);
        return () => clearTimeout(timer);
    }, [toast]);

    return (
        <div aria-live="polite" className="pointer-events-none fixed inset-x-0 bottom-5 z-50 flex justify-center px-4">
            {toast && (
                <div className={cn('pointer-events-auto flex max-w-lg items-start gap-3 rounded-xl px-4 py-3 text-sm shadow-xl', toast.type === 'error' ? 'bg-red-700 text-white' : 'bg-ink text-paper')}>
                    {toast.type === 'error' ? <TriangleAlert className="mt-0.5 size-4 shrink-0" /> : <CheckCircle2 className="mt-0.5 size-4 shrink-0 text-emerald-400" />}
                    <span>{toast.text}</span>
                    <button onClick={() => setToast(null)} aria-label="Dismiss" className="-mr-1 opacity-70 hover:opacity-100"><X className="size-4" /></button>
                </div>
            )}
        </div>
    );
}

export default function Layout({ title, children }: { title: string; children: ReactNode }) {
    const { auth, app } = usePage<SharedProps>().props;
    const [account, setAccount] = useState(false);
    const { url } = usePage();
    const [open, setOpen] = useState(false);
    const path = url.split('?')[0];

    useEffect(() => setOpen(false), [url]);

    const nav = (
        <nav className="flex-1 space-y-6 overflow-y-auto px-3 py-5" aria-label="Admin">
            {groups.filter((g) => !g.adminOnly || auth.user?.role === 'admin').map((group) => (
                <div key={group.label}>
                    <p className="px-3 text-[11px] font-medium uppercase tracking-[0.14em] text-paper/40">{group.label}</p>
                    <ul className="mt-2 space-y-0.5">
                        {group.items.map((item) => {
                            const active = item.exact ? path === item.href : path.startsWith(item.href);
                            return (
                                <li key={item.href}>
                                    <Link
                                        href={item.href} aria-current={active ? 'page' : undefined}
                                        className={cn('flex items-center gap-3 rounded-lg px-3 py-2 text-sm transition', active ? 'bg-white/10 font-medium text-white' : 'text-paper/65 hover:bg-white/5 hover:text-white')}
                                    >
                                        <item.icon className={cn('size-4', active && 'text-gold-soft')} aria-hidden />
                                        {item.label}
                                    </Link>
                                </li>
                            );
                        })}
                    </ul>
                </div>
            ))}
        </nav>
    );

    return (
        <div className="min-h-screen bg-paper font-sans text-ink lg:pl-64">
            <Head title={title} />

            <aside className={cn('fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-ink text-paper transition-transform lg:translate-x-0', open ? 'translate-x-0' : '-translate-x-full')}>
                <div className="flex h-16 items-center gap-2.5 border-b border-white/10 px-6">
                    <span className="grid size-8 place-items-center rounded-lg bg-paper text-ink"><Boxes className="size-4" /></span>
                    <span className="truncate font-display text-lg">{app.name}</span>
                </div>
                {nav}
                <div className="space-y-3 border-t border-white/10 p-4">
                    <Link href="/admin/seo" className="flex items-center gap-3 rounded-xl bg-white/5 p-3 transition hover:bg-white/10">
                        <span className="rounded-full bg-paper"><ScoreRing score={app.seo_score} size={40} label="Site SEO score" /></span>
                        <span className="text-[13px] leading-tight">
                            <span className="block font-medium text-white">SEO health</span>
                            <span className="text-paper/50">{app.seo_score === null ? 'No audit yet' : 'Latest audit'}</span>
                        </span>
                    </Link>
                    <div className="flex items-center gap-2 px-1 text-[12px] text-paper/50">
                        <Sparkles className="size-3.5" />
                        {app.ai_driver === 'anthropic' ? 'AI writer: Claude' : 'AI writer: built-in templates'}
                    </div>
                </div>
            </aside>
            {open && <button className="fixed inset-0 z-30 bg-ink/40 lg:hidden" aria-label="Close menu" onClick={() => setOpen(false)} />}

            <header className="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-line bg-paper/85 px-4 backdrop-blur sm:px-8">
                <button className="grid size-9 place-items-center rounded-lg border border-line lg:hidden" onClick={() => setOpen(true)} aria-label="Open menu"><Menu className="size-4" /></button>
                <a href={app.url} target="_blank" rel="noreferrer" className="ml-auto inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-[13px] text-ink-2 hover:bg-paper-2 hover:text-ink">
                    View site <ExternalLink className="size-3.5" />
                </a>
                <div className="flex items-center gap-3 border-l border-line pl-4">
                    <button type="button" onClick={() => setAccount(true)} className="rounded-lg px-2 py-1 text-right leading-tight hover:bg-paper-2" title="Your account">
                        <span className="block text-[13px] font-medium">{auth.user?.name}</span>
                        <span className="block text-xs capitalize text-ink-3">{auth.user?.role}</span>
                    </button>
                    <button onClick={() => router.post('/admin/logout')} className="grid size-9 place-items-center rounded-lg text-ink-3 hover:bg-paper-2 hover:text-ink" aria-label="Sign out" title="Sign out">
                        <LogOut className="size-4" />
                    </button>
                </div>
            </header>

            <main className="mx-auto max-w-[1280px] px-4 py-8 sm:px-8">{children}</main>
            <AccountDialog open={account} onClose={() => setAccount(false)} />
            <Toasts />
        </div>
    );
}
