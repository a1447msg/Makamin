import { Head } from '@inertiajs/react';
import { Badge, Btn, Card, Empty, PageHead } from '../../components/ui';

export default function Learn({ units }: any) {
    const done = units.filter((u: any) => u.completed).length;
    return (
        <>
            <Head title="تعلمي" />
            <PageHead title="تعلمي" sub={`أنجزت ${done} من ${units.length} درسًا. كل درس: نص، مثال، تطبيق، وسؤال استيعاب يثبت الفهم (فتح الدرس وحده لا يكفي).`} />
            {!units.length ? <Empty>لا دروس منشورة.</Empty> : (
                <div className="grid gap-4 md:grid-cols-2">{units.map((u: any) => (
                    <Card key={u.key} className="card-hover flex flex-col justify-between">
                        <div><div className="flex items-start justify-between gap-2"><div className="flex items-center gap-3"><span className="grid size-9 shrink-0 place-items-center rounded-full bg-deep font-bold text-white">{u.no}</span><h2 className="text-lg font-bold text-deep">{u.title}</h2></div>{u.completed && <Badge tone="ok">مكتمل</Badge>}</div>
                            <p className="mt-2 text-stone-700">{u.objective}</p><p className="mt-1 text-sm text-stone-500">≈ {u.minutes} دقيقة</p></div>
                        <div className="mt-3"><Btn href={`/learn/${u.key}`} variant={u.completed ? 'soft' : 'primary'}>{u.completed ? 'مراجعة الدرس' : 'ابدأ الدرس'}</Btn></div>
                    </Card>
                ))}</div>
            )}
        </>
    );
}
