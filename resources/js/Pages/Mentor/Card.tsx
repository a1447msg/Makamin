import { Head, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Field, Input, PageHead, Select, Textarea, cx } from '../../components/ui';

export default function CardForm({ reg, items, scale, instructions, roles, previous }: any) {
    const f = useForm<any>({ task_title: '', evaluated_on: new Date().toISOString().slice(0, 10), role_card_id: '', next_step: '', ratings: Object.fromEntries(items.map((i: any) => [i.id, { score: '', evidence: '' }])) });
    const set = (id: number, p: any) => f.setData('ratings', { ...f.data.ratings, [id]: { ...f.data.ratings[id], ...p } });
    const rated = Object.values(f.data.ratings).filter((r: any) => r.score !== '').length;
    return (
        <>
            <Head title="بطاقة ملاحظة الأداء" />
            <PageHead title={`بطاقة ملاحظة الأداء: ${reg.name}`} sub="تُملأ بعد مهمة فعلية. اترك البند «غير ملاحظ» إن لم تلاحظه (لا يتحول إلى صفر)، واكتب شاهدًا لكل بند تقيّمه." actions={<Btn href={`/mentor/cases/${reg.id}`} variant="soft">الحالة</Btn>} />
            <Alert tone="info" className="mb-4">{instructions} المقياس: {Object.entries(scale).map(([k, l]: any) => `${k} = ${l}`).join(' · ')}. لا يُنتج رقم شامل يسمى ذكاء الشخص.</Alert>
            {previous.length > 0 && <p className="mb-3 text-sm text-stone-600">بطاقات سابقة: {previous.map((p: any) => `${p.task_title} (${String(p.evaluated_on).slice(0, 10)})`).join('، ')}</p>}
            <form onSubmit={(e) => { e.preventDefault(); f.post(`/mentor/cases/${reg.id}/card`); }} className="space-y-4">
                <Card className="grid gap-3 md:grid-cols-3">
                    <Field label="المهمة المنفذة" error={f.errors.task_title} required><Input value={f.data.task_title} onChange={(e: any) => f.setData('task_title', e.target.value)} required /></Field>
                    <Field label="تاريخ التقييم" error={f.errors.evaluated_on}><Input type="date" value={f.data.evaluated_on} onChange={(e: any) => f.setData('evaluated_on', e.target.value)} /></Field>
                    <Field label="الدور المرتبط (للمقارنة بمتطلباته)"><Select value={f.data.role_card_id} onChange={(e: any) => f.setData('role_card_id', e.target.value)}><option value="">— بلا —</option>{roles.map((r: any) => <option key={r.id} value={r.id}>{r.name}</option>)}</Select></Field>
                </Card>
                {items.map((it: any) => {
                    const r = f.data.ratings[it.id];
                    return (
                        <Card key={it.id}><p className="mb-2 font-bold text-deep">{it.position}. {it.text}</p>
                            <div className="flex flex-wrap gap-2">{[['', 'غير ملاحظ'], ...Object.entries(scale)].map(([k, l]: any) => (
                                <label key={k} className={cx('cursor-pointer rounded-xl border px-3 py-1.5 text-sm', String(r.score) === String(k) ? 'border-primary bg-primary text-white' : 'border-line bg-white')}><input type="radio" className="sr-only" name={`r${it.id}`} checked={String(r.score) === String(k)} onChange={() => set(it.id, { score: k })} />{k ? `${k} — ${l}` : l}</label>
                            ))}</div>
                            {r.score !== '' && <div className="mt-2"><Textarea rows={2} placeholder="الشاهد المرتبط بالتقييم (واقعة محددة، 10 أحرف على الأقل)" value={r.evidence} onChange={(e: any) => set(it.id, { evidence: e.target.value })} required /></div>}
                        </Card>
                    );
                })}
                <Card><Field label="الخطوة التالية"><Input value={f.data.next_step} onChange={(e: any) => f.setData('next_step', e.target.value)} /></Field><p className="mt-2 text-sm text-stone-600">قيّمت {rated} من {items.length} بندًا.</p></Card>
                <Btn type="submit" disabled={f.processing || rated === 0}>حفظ البطاقة</Btn>
            </form>
        </>
    );
}
