import { Head } from '@inertiajs/react';
import { Card, PageHead, Progress } from '../../components/ui';

function M({ m }: any) {
    return (
        <Card><p className="font-semibold">{m.label}</p>
            {m.percent !== null && m.percent !== undefined ? <><p className="mt-1"><b className="text-2xl text-primary">{m.percent}%</b> <span className="text-sm text-stone-600">({m.numerator}/{m.denominator})</span></p><Progress value={m.percent} label={m.label} /></>
                : m.average !== undefined ? <p className="mt-1 text-xl font-bold text-primary">{m.average ?? '—'} / 5 <span className="text-sm font-normal text-stone-600">({m.respondents} مستجيب)</span></p>
                    : m.average_hours !== undefined ? <p>متوسط {m.average_hours ?? '—'} ساعة — اختناقات {m.numerator}</p> : <p className="text-stone-600">لا بيانات كافية (المقام {m.denominator})</p>}
            <p className="mt-1 text-xs text-stone-500">الفترة {m.period} · النسخة {m.track_version}</p></Card>
    );
}
export default function Metrics({ metrics, clubs }: any) {
    return (
        <>
            <Head title="المؤشرات" />
            <PageHead title="المؤشرات" sub="كل نسبة لها بسط ومقام وفترة ونسخة مسار. استكمال الملف لا يُسمى «دقة المقياس»، والرضا لا يُعد إثباتًا علميًا." />
            <h2 className="mb-2 text-xl font-bold text-deep">على مستوى الجمعية</h2><div className="mb-8 grid gap-3 md:grid-cols-2">{metrics.map((m: any) => <M key={m.key} m={m} />)}</div>
            {clubs.map((c: any) => <div key={c.club} className="mb-6"><h2 className="mb-2 text-lg font-bold text-deep">{c.club}</h2><div className="grid gap-3 md:grid-cols-2">{c.metrics.slice(0, 4).map((m: any) => <M key={m.key} m={m} />)}</div></div>)}
        </>
    );
}
