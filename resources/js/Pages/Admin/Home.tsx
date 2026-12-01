import { Head, Link } from '@inertiajs/react';
import { Card, PageHead } from '../../components/ui';

export default function Home({ sections, counts }: any) {
    return (
        <>
            <Head title="لوحة الجمعية" />
            <PageHead title="لوحة الجمعية" sub="الأندية، المستخدمون، النماذج، المسارات، الأدوات، المحتوى، الاختبارات، المسابقات، الشارات، الشهادات، الأدوار، التقارير، المراجعة المنهجية، الأتمتة، الهوية، التكاملات، سجل التدقيق، صحة النظام." />
            {counts && <div className="mb-6 grid gap-3 sm:grid-cols-4">{Object.entries({ المستخدمون: counts.users, الأندية: counts.clubs, التسجيلات: counts.registrations, الشهادات: counts.certificates }).map(([k, v]: any) => <Card key={k} className="text-center"><p className="text-3xl font-bold text-deep">{v}</p><p>{k}</p></Card>)}</div>}
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">{sections.map((s: any) => <Link key={s.href} href={s.href}><Card className="font-semibold text-deep hover:border-primary hover:shadow">{s.label}</Card></Link>)}</div>
        </>
    );
}
