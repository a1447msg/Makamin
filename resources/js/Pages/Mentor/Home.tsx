import { Head, Link } from '@inertiajs/react';
import { Badge, Card, Empty, PageHead } from '../../components/ui';

export default function Home({ cases }: any) {
    return (
        <>
            <Head title="حالاتي" />
            <PageHead title="حالاتي" sub="الحالات المسندة إليك فقط. يُسجَّل كل فتح لحالة في سجل التدقيق." />
            {!cases.length ? <Empty>لا حالات مسندة إليك.</Empty> : <div className="grid gap-4 md:grid-cols-2">{cases.map((c: any) => (
                <Card key={c.id}><div className="flex justify-between"><h2 className="font-bold text-deep">{c.name}</h2>{c.pending > 0 && <Badge tone="warn">{c.pending} بانتظار مراجعتك</Badge>}</div><p className="text-sm text-stone-600">{c.track} — {c.club} — {c.status_label}</p><Link href={`/mentor/cases/${c.id}`} className="mt-2 inline-block font-bold text-primary underline">فتح الحالة</Link></Card>
            ))}</div>}
        </>
    );
}
