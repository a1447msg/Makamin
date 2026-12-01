import { Head, useForm } from '@inertiajs/react';
import { Alert, Btn, Field, Input, PageHead, Select, Textarea } from '../../components/ui';

const list = (v: any) => (Array.isArray(v) ? v.join('\n') : '');
const arr = (s: string) => s.split('\n').map((x) => x.trim()).filter(Boolean);
export default function Plan({ plan, roles }: any) {
    const f = useForm<any>({
        goal: plan?.goal || '', target_role_card_id: plan?.target_role_card_id || '', skills: list(plan?.skills), readings: list(plan?.readings), relationships: list(plan?.relationships),
        experts: list(plan?.experts), practice: plan?.practice || '', due_on: plan?.due_on?.slice(0, 10) || '', indicator: plan?.indicator || '',
    });
    const set = (k: string) => (e: any) => f.setData(k, e.target.value);
    return (
        <>
            <Head title="خطتي" />
            <PageHead title="خطة التنمية (30 يومًا)" sub="عدد المهارات والقراءات والعلاقات والخبراء مرن بحسب الحاجة؛ المهم ممارسة فعلية وموعد ومؤشر إنجاز." />
            {plan?.mentor_review && <Alert tone="ok" className="mb-4"><b>مراجعة المرشد:</b> {plan.mentor_review}</Alert>}
            <form onSubmit={(e) => { e.preventDefault(); f.transform((d: any) => ({ ...d, skills: arr(d.skills), readings: arr(d.readings), relationships: arr(d.relationships), experts: arr(d.experts), target_role_card_id: d.target_role_card_id || null }));
                f.post('/plan'); }} className="grid gap-4 md:grid-cols-2">
                <div className="md:col-span-2"><Field label="هدف محدد" error={f.errors.goal} required><Input value={f.data.goal} onChange={set('goal')} required /></Field></div>
                <Field label="الدور المستهدف"><Select value={f.data.target_role_card_id} onChange={set('target_role_card_id')}><option value="">— لم أحدد —</option>{roles.map((r: any) => <option key={r.id} value={r.id}>{r.name}</option>)}</Select></Field>
                <Field label="الموعد" error={f.errors.due_on}><Input type="date" value={f.data.due_on} onChange={set('due_on')} /></Field>
                <Field label="مهارات ذات أولوية (سطر لكل مهارة)"><Textarea rows={4} value={f.data.skills} onChange={set('skills')} /></Field>
                <Field label="قراءات مناسبة (سطر لكل قراءة)"><Textarea rows={4} value={f.data.readings} onChange={set('readings')} /></Field>
                <Field label="علاقات نافعة"><Textarea rows={4} value={f.data.relationships} onChange={set('relationships')} /></Field>
                <Field label="خبراء يمكن التعلم منهم"><Textarea rows={4} value={f.data.experts} onChange={set('experts')} /></Field>
                <div className="md:col-span-2"><Field label="ممارسة فعلية" error={f.errors.practice}><Textarea value={f.data.practice} onChange={set('practice')} /></Field></div>
                <div className="md:col-span-2"><Field label="مؤشر إنجاز"><Input value={f.data.indicator} onChange={set('indicator')} /></Field></div>
                <div className="md:col-span-2"><Btn type="submit" disabled={f.processing}>حفظ الخطة</Btn><span className="ms-3 text-sm text-stone-600">تُعد الخطة نشطة عند اكتمال الممارسة والموعد والمؤشر.</span></div>
            </form>
        </>
    );
}
