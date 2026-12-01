import { Head, Link, usePage } from '@inertiajs/react';
import { Badge, Btn, Card, Mark } from '../../components/ui';

function Block({ b, app }: any) {
    switch (b.type) {
        case 'hero':
            return (
                <section className="relative overflow-hidden bg-deep text-ivory">
                    <div className="mx-auto grid max-w-6xl items-center gap-8 px-4 py-14 md:grid-cols-[1.4fr_1fr] md:py-20">
                        <div>
                            <p className="mb-3 inline-block rounded-full border border-gold px-3 py-1 text-sm text-gold">{app.tagline}</p>
                            <h1 className="text-3xl font-bold leading-snug md:text-5xl md:leading-snug">{b.title}</h1>
                            <p className="mt-4 max-w-2xl text-lg opacity-95">{b.text}</p>
                            <div className="mt-8 flex flex-wrap gap-3">
                                {(b.cta || []).map((c: any, i: number) => (
                                    <Link key={c.href} href={c.href} className={i === 0 ? 'rounded-xl bg-gold px-6 py-3 font-bold text-ink hover:bg-white' : 'rounded-xl border border-ivory px-6 py-3 font-bold hover:bg-white/10'}>{c.label}</Link>
                                ))}
                            </div>
                        </div>
                        <div className="hidden justify-center md:flex"><div className="rounded-full bg-white/5 p-8"><Mark size={220} tone="light" /></div></div>
                    </div>
                </section>
            );
        case 'cards':
            return (
                <Section title={b.title}>
                    <div className="grid gap-4 md:grid-cols-3">{(b.items || []).map((i: any) => <Card key={i.title}><h3 className="mb-2 text-lg font-bold text-deep">{i.title}</h3><p className="text-stone-700">{i.text}</p></Card>)}</div>
                </Section>
            );
        case 'steps':
            return (
                <Section title={b.title}>
                    <ol className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        {(b.items || []).map((s: string, i: number) => (
                            <li key={s} className="flex items-center gap-3 rounded-2xl border border-line bg-white p-4"><span className="grid size-9 shrink-0 place-items-center rounded-full bg-primary font-bold text-white">{i + 1}</span><span className="font-semibold">{s}</span></li>
                        ))}
                    </ol>
                </Section>
            );
        case 'sample_card':
            return (
                <Section title={b.title}>
                    <p className="mb-4 text-stone-700">{b.text}</p>
                    <Card className="relative max-w-2xl border-2 border-dashed border-gold bg-[#FFFDF8]">
                        <Badge tone="gold">نموذج توضيحي — ليس لشخص حقيقي</Badge>
                        <h3 className="mt-3 text-xl font-bold text-deep">بطاقة مكامن</h3>
                        <dl className="mt-3 grid gap-2 text-sm md:grid-cols-2">
                            <div><dt className="font-semibold">الأداة ومصدرها</dt><dd>مثال: نتيجة خارجية — مقدمة من المستفيد</dd></div>
                            <div><dt className="font-semibold">الميول كما تصفها الأداة</dt><dd>مثال: ميل تنظيمي وميل تحليلي</dd></div>
                            <div><dt className="font-semibold">شواهد مؤيدة / مخالفة</dt><dd>تُعرض كلتاهما مع مصدر كل شاهد</dd></div>
                            <div><dt className="font-semibold">مهارات مثبتة / تحتاج تنمية</dt><dd>من مهمات مقبولة وخطة التنمية</dd></div>
                            <div><dt className="font-semibold">دور مقترح للتجربة</dt><dd>مع أسباب الترشيح وحدود الاستنتاج</dd></div>
                            <div><dt className="font-semibold">خطة 30 يومًا</dt><dd>هدف وممارسة وموعد ومؤشر ومراجعة مرشد</dd></div>
                        </dl>
                    </Card>
                </Section>
            );
        case 'owner':
            return (
                <Section title={b.title}>
                    <Card className="flex flex-wrap items-center gap-4 border-gold"><Mark size={56} /><div><p className="text-lg font-bold text-deep">{b.text}</p><p className="text-stone-700">{b.org}</p></div></Card>
                </Section>
            );
        case 'faq':
            return (
                <Section title={b.title}>
                    <div className="space-y-2">{(b.items || []).map((i: any) => (
                        <details key={i.q} className="rounded-2xl border border-line bg-white p-4"><summary className="cursor-pointer font-semibold text-deep">{i.q}</summary><p className="mt-2 text-stone-700">{i.a}</p></details>
                    ))}</div>
                </Section>
            );
        default:
            return <Section title={b.title}><p className="max-w-3xl whitespace-pre-line text-stone-800">{b.text}</p></Section>;
    }
}
function Section({ title, children }: any) {
    return <section className="mx-auto max-w-6xl px-4 py-8"><h2 className="mb-4 text-2xl font-bold text-deep">{title}</h2>{children}</section>;
}

export default function Home({ blocks }: any) {
    const { app }: any = usePage().props;
    return (
        <>
            <Head title="الرئيسية" />
            {blocks.map((b: any) => <Block key={b.key || b.title} b={b} app={app} />)}
        </>
    );
}
