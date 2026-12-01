import { Link, router, usePage } from '@inertiajs/react';
import { ReactNode, useState } from 'react';
import { Mark, cx } from './ui';
import Flash from './Flash';
import { SiteFooter } from './PublicLayout';

export default function AppLayout({ children }: { children: ReactNode }) {
    const { auth, app }: any = usePage().props;
    const url = usePage().url;
    const [open, setOpen] = useState(false);
    const groups: any[] = [];
    if (auth?.is_beneficiary || (!auth?.is_admin && !auth?.is_club_staff && !auth?.is_mentor)) {
        groups.push({ title: 'رحلتي', items: [['/journey', 'رحلتي'], ['/learn', 'تعلمي'], ['/instruments', 'أدواتي'], ['/evidence', 'شواهدي'], ['/tasks', 'مهماتي'], ['/cards', 'بطاقات ملاحظة أدائي'], ['/competitions', 'تحدي القوة في العمل'], ['/plan', 'خطتي'], ['/trials', 'تجاربي'], ['/card', 'بطاقتي'], ['/report', 'تقريري'], ['/certificates', 'شهاداتي'], ['/results', 'نتائج خارجية'], ['/guide', 'دليل مكامن']] });
    }
    if (auth?.is_club_staff) groups.push({ title: 'النادي', items: [['/club', 'نظرة عامة'], ['/club/profile', 'ملف النادي وتصنيفه'], ['/club/assessments', 'استبانة الاحتياجات'], ['/club/registrations', 'التسجيلات'], ['/club/cohorts', 'الدفعات والدعوات'], ['/club/roles', 'مختبر الأدوار'], ['/club/team-map', 'خريطة الفريق']] });
    if (auth?.is_mentor) groups.push({ title: 'الإرشاد', items: [['/mentor', 'حالاتي']] });
    if (auth?.roles?.includes('guardian')) groups.push({ title: 'ولي الأمر', items: [['/guardian', 'متابعة الأبناء']] });
    if (auth?.is_admin || auth?.is_editor || auth?.is_methodology || auth?.roles?.includes('tech_support')) groups.push({ title: 'الجمعية', items: [['/admin', 'لوحة الجمعية']] });
    const active = (h: string) => url === h || (h !== '/' && h.length > 6 && url.startsWith(h));
    return (
        <div className="flex min-h-screen flex-col">
            <a href="#main" className="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-gold focus:p-3">تخطَّ إلى المحتوى</a>
            {app.demo && <div className="bg-gold px-4 py-1.5 text-center text-sm font-semibold text-ink">بيئة عرض — بيانات توضيحية</div>}
            <header className="sticky top-0 z-40 bg-deep text-ivory shadow">
                <div className="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-2.5">
                    <div className="flex items-center gap-3">
                        <button className="rounded-lg p-2 hover:bg-white/10 lg:hidden" aria-label="القائمة" aria-expanded={open} onClick={() => setOpen(!open)}>
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M3 6h18M3 12h18M3 18h18" /></svg>
                        </button>
                        <Link href="/" className="flex items-center gap-2"><Mark size={34} tone="light" /><span className="text-lg font-bold">مَكامِن</span></Link>
                    </div>
                    <div className="flex items-center gap-3 text-sm">
                        <Link href="/notifications" className="relative rounded-lg p-2 hover:bg-white/10" aria-label={`الإشعارات${auth?.unread ? ` (${auth.unread} غير مقروء)` : ''}`}>
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.9 1.9 0 0 0 3.4 0" /></svg>
                            {auth?.unread > 0 && <span className="absolute -top-0.5 -end-0.5 grid size-5 place-items-center rounded-full bg-gold text-xs font-bold text-ink">{auth.unread}</span>}
                        </Link>
                        <Link href="/settings" className="hidden rounded-lg px-3 py-2 hover:bg-white/10 sm:block">{auth?.name}</Link>
                        <button onClick={() => router.post('/logout')} className="rounded-lg border border-white/30 px-3 py-2 hover:bg-white/10">خروج</button>
                    </div>
                </div>
            </header>
            <div className="mx-auto flex w-full max-w-7xl flex-1 gap-6 px-4 py-6">
                <aside className={cx('w-64 shrink-0 lg:block', open ? 'block' : 'hidden')} aria-label="التنقل">
                    <nav className="sticky top-20 space-y-5 rounded-2xl border border-line bg-white p-4">
                        {groups.map((g) => (
                            <div key={g.title}>
                                <p className="mb-1 text-xs font-bold tracking-wide text-stone-500">{g.title}</p>
                                <ul>{g.items.map(([h, l]: any) => (
                                    <li key={h}><Link href={h} onClick={() => setOpen(false)} className={cx('block rounded-lg px-3 py-2', active(h) ? 'bg-deep font-semibold text-white' : 'hover:bg-ivory')}>{l}</Link></li>
                                ))}</ul>
                            </div>
                        ))}
                        <div className="border-t border-line pt-3 text-xs text-stone-600">
                            <p>{auth?.role_labels?.join('، ')}</p>
                            <Link href="/settings" className="text-primary underline">الإعدادات</Link>
                        </div>
                    </nav>
                </aside>
                <main id="main" className="min-w-0 flex-1"><div className="mb-4"><Flash /></div>{children}</main>
            </div>
            <SiteFooter />
        </div>
    );
}
