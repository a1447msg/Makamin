import { Head, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Empty, Field, Input, PageHead, Textarea } from '../../components/ui';

export default function Evidence({ observations, evidence, prompts, prompts_note }: any) {
    const f = useForm<any>({ observed_on: new Date().toISOString().slice(0, 10), context: '', task: '', event_description: '', witness: '', interpretation: '', supports: '', contradicts: '', next_step: '' });
    const set = (k: string) => (e: any) => f.setData(k, e.target.value);
    return (
        <>
            <Head title="شواهدي" />
            <PageHead title="الشواهد والملاحظات" sub="الواقعة أولًا ثم التفسير. لا تحكم من موقف واحد، وأضف ما يؤيد الاستنتاج وما يخالفه." />
            <Card className="mb-6"><h2 className="mb-2 font-bold text-deep">أسئلة تأمل وملاحظة</h2><ul className="list-disc space-y-1 ps-6">{prompts.map((p: string) => <li key={p}>{p}</li>)}</ul><p className="mt-2 text-sm text-stone-600">{prompts_note}</p></Card>
            <form onSubmit={(e) => { e.preventDefault(); f.post('/evidence/observation', { preserveScroll: true, onSuccess: () => f.reset('context', 'task', 'event_description', 'witness', 'interpretation', 'supports', 'contradicts', 'next_step') }); }} className="mb-8 grid gap-4 rounded-2xl border border-line bg-white p-5 md:grid-cols-2">
                <h2 className="text-lg font-bold text-deep md:col-span-2">سجل ملاحظة جديد</h2>
                <Field label="التاريخ" error={f.errors.observed_on} required><Input type="date" value={f.data.observed_on} onChange={set('observed_on')} required /></Field>
                <Field label="السياق" error={f.errors.context} required><Input value={f.data.context} onChange={set('context')} required /></Field>
                <Field label="المهمة"><Input value={f.data.task} onChange={set('task')} /></Field>
                <Field label="الشاهد (من رأى أو يستطيع تأكيد الواقعة)"><Input value={f.data.witness} onChange={set('witness')} /></Field>
                <div className="md:col-span-2"><Field label="وصف ما حدث فعلًا (دون تفسير)" error={f.errors.event_description} required><Textarea value={f.data.event_description} onChange={set('event_description')} required /></Field></div>
                <div className="md:col-span-2"><Field label="تفسيري للواقعة (منفصل عنها)"><Textarea rows={3} value={f.data.interpretation} onChange={set('interpretation')} /></Field></div>
                <Field label="ما يؤيد الاستنتاج"><Textarea rows={3} value={f.data.supports} onChange={set('supports')} /></Field>
                <Field label="ما يخالفه"><Textarea rows={3} value={f.data.contradicts} onChange={set('contradicts')} /></Field>
                <div className="md:col-span-2"><Field label="الخطوة التالية"><Input value={f.data.next_step} onChange={set('next_step')} /></Field></div>
                <div className="md:col-span-2"><Btn type="submit" disabled={f.processing}>حفظ الملاحظة</Btn></div>
            </form>
            <h2 className="mb-3 text-xl font-bold text-deep">ملاحظاتي</h2>
            {!observations.length ? <Empty>لا ملاحظات بعد.</Empty> : <div className="mb-6 space-y-3">{observations.map((o: any) => <Card key={o.id}><p className="text-sm text-stone-600">{o.observed_on?.slice(0, 10)} · {o.context}</p><p>{o.event_description}</p></Card>)}</div>}
            <h2 className="mb-3 text-xl font-bold text-deep">كل شواهدي (ومصادرها)</h2>
            <div className="space-y-2">{evidence.map((e: any) => (
                <Card key={e.id}><div className="flex flex-wrap gap-2"><b>{e.title}</b><Badge tone={e.stance === 'contradicts' ? 'warn' : 'ok'}>{e.stance === 'contradicts' ? 'مخالف' : e.stance === 'neutral' ? 'محايد' : 'مؤيد'}</Badge><Badge>{{ self_info: 'معلومة قدمتها', practitioner_note: 'ملاحظة ممارس', performance: 'دليل أداء', ai_draft: 'مسودة ذكاء اصطناعي' }[e.type as string]}</Badge></div><p className="mt-1">{e.body}</p></Card>
            ))}</div>
        </>
    );
}
