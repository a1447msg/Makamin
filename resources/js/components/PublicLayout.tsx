import { Link, usePage } from '@inertiajs/react';
import { ReactNode } from 'react';
import { Mark } from './ui';
import Flash from './Flash';

export default function PublicLayout({ children }: { children: ReactNode }) {
    const { app, auth }: any = usePage().props;
    const nav = [['/', 'الرئيسية'], ['/about', 'عن المنصة'], ['/tracks', 'المسارات'], ['/methodology', 'المنهجية'], ['/library', 'المكتبة'], ['/sources', 'المراجع والمصادر'], ['/verify', 'التحقق من شهادة'], ['/help', 'المساعدة']];
    return (
        <div className="flex min-h-screen flex-col">
            <a href="#main" className="sr-only focus:not-sr-only focus:absolute focus:z-50 focus:bg-gold focus:p-3">تخطَّ إلى المحتوى</a>
            {app.demo && <div className="bg-gold px-4 py-1.5 text-center text-sm font-semibold text-ink">بيئة عرض — بيانات توضيحية فقط ولا تخص أشخاصًا حقيقيين</div>}
            <header className="bg-deep text-ivory">
                <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3">
                    <Link href="/" className="flex items-center gap-3"><Mark size={40} tone="light" /><span><span className="block text-xl font-bold leading-tight">مَكامِن</span><span className="block text-xs tracking-widest opacity-80">MAKAMIN</span></span></Link>
                    <nav aria-label="التنقل الرئيسي" className="flex flex-wrap gap-x-5 gap-y-1 text-sm">
                        {nav.map(([h, l]) => <Link key={h} href={h} className="py-2 hover:text-gold">{l}</Link>)}
                    </nav>
                    <div className="flex gap-2">
                        {auth ? <Link href="/dashboard" className="rounded-xl bg-gold px-4 py-2 font-semibold text-ink">لوحتي</Link>
                            : <Link href="/login" className="rounded-xl bg-gold px-4 py-2 font-semibold text-ink">دخول</Link>}
                    </div>
                </div>
            </header>
            <main id="main" className="flex-1"><div className="mx-auto max-w-6xl px-4 pt-4"><Flash /></div>{children}</main>
            <SiteFooter />
        </div>
    );
}

export function SiteFooter() {
    const { app }: any = usePage().props;
    return (
        <footer className="mt-12 bg-deep text-ivory">
            <div className="mx-auto grid max-w-6xl gap-6 px-4 py-8 md:grid-cols-3">
                <div>
                    <div className="flex items-center gap-2 text-lg font-bold"><Mark size={32} tone="light" />مَكامِن | MAKAMIN</div>
                    <p className="mt-2 text-sm opacity-90">{app.tagline}</p>
                    <p className="mt-1 text-sm opacity-90">تحت مظلة {app.association}</p>
                </div>
                <div className="text-sm leading-7">
                    <p className="font-semibold text-gold">{app.owner_title}: {app.owner}</p>
                    <p className="mt-2 opacity-90">{app.methodology_note}</p>
                </div>
                <nav aria-label="روابط التذييل" className="flex flex-col gap-1 text-sm">
                    <Link href="/privacy" className="hover:text-gold">الخصوصية</Link>
                    <Link href="/terms" className="hover:text-gold">الشروط</Link>
                    <Link href="/accessibility" className="hover:text-gold">تيسير الوصول</Link>
                    <Link href="/verify" className="hover:text-gold">التحقق من الشهادة</Link>
                </nav>
            </div>
            <div className="border-t border-white/15 px-4 py-3 text-center text-xs opacity-80">لا تدّعي المنصة إشرافًا علميًا أو شراكة أو اعتمادًا رسميًا من الدكتور رضا الحديثي أو أكاديمية 4Talents.</div>
        </footer>
    );
}
