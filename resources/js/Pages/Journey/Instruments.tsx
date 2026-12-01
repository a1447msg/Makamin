import { Head } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Empty, PageHead } from '../../components/ui';

const st: any = { new: ['لم تبدأ', 'mute'], running: ['قيد الإجابة', 'warn'], done: ['مكتملة', 'ok'], unavailable: ['غير متاحة', 'mute'] };
export default function Instruments({ tools, note }: any) {
    return (
        <>
            <Head title="أدواتي" />
            <PageHead title="أدواتي" sub="أدوات التأمل المسندة لمسارك." />
            <Alert tone="gold" className="mb-5">{note}</Alert>
            {!tools.length ? <Empty>لا أدوات مسندة لمسارك حاليًا.</Empty> : <div className="grid gap-4 md:grid-cols-2">{tools.map((t: any) => (
                <Card key={t.key} className="card-hover"><div className="flex justify-between gap-2"><h2 className="text-lg font-bold text-deep">{t.name}</h2><Badge tone={st[t.state][1]}>{st[t.state][0]}</Badge></div>
                    <p className="mt-1 text-stone-700">{t.description}</p><p className="mt-2 text-sm text-stone-500">{t.items} عبارة · {t.kind_label}{t.done_at && ` · أُنجزت في ${t.done_at}`}</p>
                    {t.state !== 'unavailable' && <Btn className="mt-3" href={`/instruments/${t.key}`}>{t.state === 'done' ? 'عرض نتيجتي' : t.state === 'running' ? 'تابع الإجابة' : 'ابدأ'}</Btn>}</Card>
            ))}</div>}
        </>
    );
}
