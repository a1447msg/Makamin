import { Head, Link, usePage } from '@inertiajs/react';
import Icon from '../../components/Icon';
import { Alert, Card, PageHead } from '../../components/ui';

export default function Home({ stats, todo, ops }: any) {
    const { adminNav }: any = usePage().props;
    return (
        <>
            <Head title="لوحة الجمعية" />
            <PageHead title="لوحة تشغيل البرنامج" sub="كل ما يلزم لتشغيل رحلة مكامن: الأندية والدفعات والمقاييس والدروس والاختبارات والمسابقات والتقييمات والتقارير." />
            {stats && (
                <div className="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    {stats.map((s: any) => (
                        <Link key={s.label} href={s.href}><Card className="card-hover flex items-center justify-between"><div><p className="text-3xl font-bold text-deep">{s.value}</p><p className="text-sm text-stone-600">{s.label}</p></div></Card></Link>
                    ))}
                </div>
            )}
            {todo?.length > 0 && <Card className="mb-6 border-gold bg-[#FFFBF2]"><h2 className="mb-2 font-bold text-deep">يحتاج انتباهك</h2><ul className="space-y-1">{todo.map((t: any) => <li key={t.text}><Link className="text-primary underline" href={t.href}>{t.text}</Link></li>)}</ul></Card>}
            {!ops && <Alert tone="info" className="mb-6">حسابك يملك صلاحيات محتوى محددة؛ تظهر لك الأقسام المتاحة فقط.</Alert>}
            <div className="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                {(adminNav || []).filter((g: any) => g.title !== 'نظرة عامة').map((g: any) => (
                    <Card key={g.title}><h2 className="mb-3 font-bold text-deep">{g.title}</h2>
                        <ul className="space-y-1">{g.items.map((i: any) => <li key={i.href}><Link href={i.href} className="flex items-center gap-2 rounded-lg px-2 py-1.5 hover:bg-ivory"><Icon name={i.icon} size={18} className="text-primary" />{i.label}</Link></li>)}</ul></Card>
                ))}
            </div>
        </>
    );
}
