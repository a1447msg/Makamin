import { Head } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Empty, PageHead } from '../../components/ui';

export default function Learn({ units }: any) {
    return (
        <>
            <Head title="تعلمي" />
            <PageHead title="تعلمي" sub="فتح الملف أو تشغيل الفيديو لا يكفي لإثبات الفهم: تُكمل كل وحدة بتأمل مكتوب أو سؤال استيعاب." />
            {!units.length ? <Empty>لا توجد وحدات منشورة.</Empty> : (
                <div className="grid gap-4 md:grid-cols-2">{units.map((u: any) => (
                    <Card key={u.key} className="flex flex-col justify-between">
                        <div><div className="flex justify-between"><h2 className="text-lg font-bold text-deep">{u.title}</h2>{u.completed && <Badge tone="ok">مكتملة</Badge>}</div><p className="mt-1">{u.objective}</p><p className="mt-2 text-sm text-stone-600">≈ {u.minutes} دقيقة</p></div>
                        <div className="mt-3"><Btn href={`/learn/${u.key}`} variant={u.completed ? 'soft' : 'primary'}>{u.completed ? 'مراجعة' : 'ابدأ'}</Btn></div>
                    </Card>
                ))}</div>
            )}
        </>
    );
}
