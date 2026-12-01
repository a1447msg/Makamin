import { Link, router, usePage } from '@inertiajs/react';
import { ReactNode, useState } from 'react';
import Icon from './Icon';
import Flash from './Flash';
import { Mark, cx } from './ui';

/** غلاف لوحة الجمعية: قائمة جانبية بـ20 قسمًا مجمعة. */
export default function AdminLayout({ children }: { children: ReactNode }) {
    const { adminNav, auth, app }: any = usePage().props;
    const url = usePage().url.split('?')[0];
    const [open, setOpen] = useState(false);
    const active = (h: string) => (h === '/admin' ? url === '/admin' : url === h || url.startsWith(h + '/'));
    return (
        <div className="min-h-screen bg-[#EFEBDD]">
            <a href="#main" className="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-gold focus:p-3">تخطَّ إلى المحتوى</a>
            {app.demo && <div className="bg-gold px-4 py-1 text-center text-xs font-semibold text-ink">بيئة عرض — بيانات توضيحية</div>}
            <header className="sticky top-0 z-40 flex items-center justify-between gap-3 bg-deep px-4 py-2.5 text-ivory shadow">
                <div className="flex items-center gap-3">
                    <button className="rounded-lg p-2 hover:bg-white/10 lg:hidden" aria-label="القائمة" aria-expanded={open} onClick={() => setOpen(!open)}><Icon name="home" /></button>
                    <Link href="/admin" className="flex items-center gap-2"><Mark size={30} tone="light" /><span className="font-bold">مكامن</span><span className="hidden text-sm opacity-80 sm:inline">/ لوحة الجمعية</span></Link>
                </div>
                <div className="flex items-center gap-2 text-sm">
                    <Link href="/dashboard" className="hidden rounded-lg px-3 py-1.5 hover:bg-white/10 sm:block">{auth?.name}</Link>
                    <Link href="/" className="rounded-lg px-3 py-1.5 hover:bg-white/10">الموقع</Link>
                    <button onClick={() => router.post('/logout')} className="rounded-lg border border-white/30 px-3 py-1.5 hover:bg-white/10">خروج</button>
                </div>
            </header>
            <div className="mx-auto flex max-w-[1500px] gap-5 px-3 py-5 md:px-5">
                <aside className={cx('w-64 shrink-0 lg:block', open ? 'block' : 'hidden')} aria-label="أقسام الإدارة">
                    <nav className="sticky top-16 max-h-[calc(100vh-5rem)] space-y-4 overflow-y-auto rounded-2xl border border-line bg-white p-3 shadow-sm">
                        {(adminNav || []).map((g: any) => (
                            <div key={g.title}>
                                <p className="mb-1 px-2 text-[11px] font-bold tracking-wide text-stone-500">{g.title}</p>
                                {g.items.map((i: any) => (
                                    <Link key={i.href} href={i.href} onClick={() => setOpen(false)} className={cx('flex items-center gap-2.5 rounded-xl px-3 py-2 text-[15px]', active(i.href) ? 'bg-deep font-semibold text-white' : 'text-ink hover:bg-ivory')}>
                                        <Icon name={i.icon} size={18} className={active(i.href) ? 'text-gold' : 'text-primary'} />{i.label}
                                    </Link>
                                ))}
                            </div>
                        ))}
                    </nav>
                </aside>
                <main id="main" className="min-w-0 flex-1"><div className="mb-3"><Flash /></div>{children}</main>
            </div>
        </div>
    );
}
