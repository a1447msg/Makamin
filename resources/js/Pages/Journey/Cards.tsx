import { Head, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Empty, PageHead, Textarea } from '../../components/ui';

const tone: any = { meets: 'ok', needs_training: 'warn', not_observed: 'mute' };
const lab: any = { meets: 'يفي', needs_training: 'يحتاج تدريبًا', not_observed: 'غير ملاحظ' };
function Opinion({ c }: any) {
    const f = useForm({ opinion: c.opinion || '' });
    return c.opinion ? <Alert tone="ok" className="mt-3"><b>رأيي:</b> {c.opinion}</Alert> : (
        <form onSubmit={(e) => { e.preventDefault(); f.post(`/cards/${c.id}/opinion`, { preserveScroll: true }); }} className="mt-3 space-y-2"><Textarea rows={3} placeholder="رأيك في هذا التقييم (10 أحرف على الأقل)" value={f.data.opinion} onChange={(e: any) => f.setData('opinion', e.target.value)} required />{f.errors.opinion && <p className="text-danger">{f.errors.opinion}</p>}<Btn type="submit" variant="soft">حفظ رأيي</Btn></form>
    );
}
export default function Cards({ cards, scale }: any) {
    return (
        <>
            <Head title="بطاقات الملاحظة" />
            <PageHead title="بطاقات ملاحظة أدائي" sub="يملؤها مشرفك بعد مهمة فعلية. كل تقييم مرتبط بشاهد، و«غير ملاحظ» لا يعني ضعفًا، ولا يوجد رقم شامل." />
            {!cards.length ? <Empty>لا بطاقات بعد. تُنشأ بعد مهمة فعلية بتقييم مشرفك.</Empty> : cards.map((c: any) => (
                <Card key={c.id} className="mb-5"><div className="flex flex-wrap justify-between gap-2"><h2 className="text-lg font-bold text-deep">{c.task}</h2><span className="text-sm text-stone-600">{c.on} · المقيّم: {c.evaluator}</span></div>
                    {c.compare.role && c.compare.summary && <Alert tone="info" className="mt-2"><b>مقارنة بمتطلبات «{c.compare.role}»:</b> يفي: {c.compare.summary.meets.join('، ') || '—'} · يحتاج تدريبًا: {c.compare.summary.needs_training.join('، ') || '—'} · غير ملاحظ: {c.compare.summary.not_observed.join('، ') || '—'}</Alert>}
                    <div className="mt-3 divide-y divide-line">{c.compare.rows.map((r: any) => (
                        <div key={r.position} className="py-2"><div className="flex flex-wrap items-center justify-between gap-2"><span><b>{r.position}.</b> {r.text} {r.required_for_role && <Badge tone="gold">مطلوب للدور</Badge>}</span><Badge tone={tone[r.status]}>{r.label}</Badge></div>{r.evidence && <p className="mt-1 text-sm text-stone-600">الشاهد: {r.evidence}</p>}</div>
                    ))}</div>
                    {c.next_step && <p className="mt-3"><b>الخطوة التالية:</b> {c.next_step}</p>}
                    <Opinion c={c} /></Card>
            ))}
        </>
    );
}
