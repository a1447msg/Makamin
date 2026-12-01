import { Head } from '@inertiajs/react';
import { Badge, Card, PageHead } from '../../components/ui';

export default function Integrations({ items, ai_usage }: any) {
    return (
        <>
            <Head title="التكاملات" />
            <PageHead title="التكاملات والمساعد" sub="الحالة الحقيقية لكل تكامل. لا يظهر تكامل «عاملًا» دون مزود فعلي مربوط." />
            <div className="space-y-3">{items.map((i: any) => <Card key={i.name}><div className="flex flex-wrap items-center justify-between gap-2"><b>{i.name}</b><Badge tone={i.real ? 'ok' : 'mute'}>{i.real ? 'عامل' : 'غير مفعّل'}</Badge></div><p className="mt-1 text-sm">{i.status}</p></Card>)}</div>
            <Card className="mt-6"><h2 className="font-bold text-deep">طلبات المساعد بحسب الحالة</h2><p className="mt-1">{Object.keys(ai_usage).length ? Object.entries(ai_usage).map(([k, v]: any) => `${k}: ${v}`).join(' · ') : 'لا طلبات.'}</p></Card>
        </>
    );
}
