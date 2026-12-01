import { Head, Link, router } from '@inertiajs/react';
import { Badge, Btn, Card, PageHead, Progress, Select } from '../../components/ui';

export default function Home({ club, clubs, by_status, labels, metrics }: any) {
    return (
        <>
            <Head title="لوحة النادي" />
            <PageHead title={club.name} sub="لوحة النادي: التسجيلات، الدفعات، التقدم، المرشدون، المراجعات، المهام، خريطة الأدوار، المتابعة، التقارير." actions={<><Btn href="/club/registrations">التسجيلات</Btn><Btn href="/club/cohorts" variant="soft">الدفعات والدعوات</Btn><Btn href="/club/roles" variant="soft">مختبر الأدوار</Btn></>} />
            {clubs.length > 1 && <div className="mb-4 max-w-xs"><Select value={club.id} onChange={(e: any) => router.get('/club', { club: e.target.value })}>{clubs.map((c: any) => <option key={c.id} value={c.id}>{c.name}</option>)}</Select></div>}
            <div className="mb-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">{Object.entries(by_status).map(([s, c]: any) => <Link key={s} href={`/club/registrations?status=${s}`}><Card className="text-center hover:border-primary"><p className="text-3xl font-bold text-deep">{c}</p><p className="text-sm">{labels[s]}</p></Card></Link>)}</div>
            <h2 className="mb-3 text-xl font-bold text-deep">المؤشرات (آخر 90 يومًا)</h2>
            <p className="mb-3 text-sm text-stone-600">لكل نسبة بسط ومقام وفترة. الرضا لا يُعد إثباتًا لصدق الأداة علميًا.</p>
            <div className="grid gap-3 md:grid-cols-2">{metrics.map((m: any) => (
                <Card key={m.key}><p className="font-semibold">{m.label}</p>
                    {m.percent !== null && m.percent !== undefined ? <><div className="mt-2 flex items-baseline gap-2"><span className="text-3xl font-bold text-primary">{m.percent}%</span><span className="text-sm text-stone-600">({m.numerator} من {m.denominator})</span></div><Progress value={m.percent} label={m.label} /></>
                        : m.average !== undefined ? <p className="mt-2 text-2xl font-bold text-primary">{m.average ?? '—'}<span className="text-sm font-normal text-stone-600"> / 5 ({m.respondents} مستجيب)</span></p>
                            : m.average_hours !== undefined ? <p className="mt-2">متوسط زمن المراجعة: <b>{m.average_hours ?? '—'}</b> ساعة · اختناقات: <b>{m.numerator}</b></p> : <p className="mt-2 text-stone-600">لا بيانات كافية (المقام {m.denominator}).</p>}
                    <p className="mt-1 text-xs text-stone-500">الفترة: {m.period} · النسخة: {m.track_version}</p>
                    {m.uncovered?.length > 0 && <p className="mt-2 text-sm">أدوار غير مغطاة: {m.uncovered.slice(0, 6).join('، ')}{m.uncovered.length > 6 ? '…' : ''}</p>}
                </Card>
            ))}</div>
        </>
    );
}
