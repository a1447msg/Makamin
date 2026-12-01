import { Head } from '@inertiajs/react';
import { Badge, Btn, Card, Empty, PageHead } from '../../components/ui';

const st: any = { submitted: ['بانتظار التقييم', 'warn'], needs_changes: ['يحتاج تعديلًا', 'warn'], accepted: ['مقبولة', 'ok'] };
export default function Tasks({ tasks }: any) {
    return (
        <>
            <Head title="مهماتي" />
            <PageHead title="المهمات التطبيقية" sub="المهمة تُظهر الأداء في موقف أو مخرج حقيقي، ويقيّمها مقيّم بمعايير معلنة." />
            {!tasks.length ? <Empty>لا مهمات.</Empty> : <div className="grid gap-4 md:grid-cols-2">{tasks.map((t: any) => (
                <Card key={t.key}><div className="flex justify-between gap-2"><h2 className="font-bold text-deep">{t.title}</h2>{t.status && <Badge tone={st[t.status][1]}>{st[t.status][0]}</Badge>}</div><div className="mt-3"><Btn href={`/tasks/${t.key}`} variant="soft">فتح</Btn></div></Card>
            ))}</div>}
        </>
    );
}
