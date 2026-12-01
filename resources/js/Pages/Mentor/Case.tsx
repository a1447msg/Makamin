import { Head, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Field, Input, PageHead, Progress, Select, Textarea } from '../../components/ui';

function ResultReview({ id, r }: any) {
    const f = useForm({ status: 'reviewed_by_practitioner', note: '' });
    return (
        <Card><div className="flex justify-between gap-2"><b>{r.source}</b><Badge>{r.review_status}</Badge></div><p className="whitespace-pre-line">{r.result_text}</p>{r.file && <a href={r.file.url} className="text-primary underline">{r.file.name}</a>}
            <form onSubmit={(e) => { e.preventDefault(); f.post(`/mentor/cases/${id}/results/${r.id}`, { preserveScroll: true }); }} className="mt-2 grid gap-2 md:grid-cols-[1fr_2fr_auto]">
                <Select value={f.data.status} onChange={(e: any) => f.setData('status', e.target.value)}><option value="reviewed_by_practitioner">راجعها الممارس</option><option value="needs_completion">تحتاج استكمالًا</option></Select>
                <Input placeholder="ملاحظة (مطلوبة عند الاستكمال)" value={f.data.note} onChange={(e: any) => f.setData('note', e.target.value)} />
                <Btn type="submit" variant="soft" className="!py-1">تسجيل</Btn>
            </form>{f.errors.note && <p className="text-danger">{f.errors.note}</p>}</Card>
    );
}
function TaskReview({ id, t }: any) {
    const f = useForm<any>({ status: 'accepted', feedback: '', criteria_result: (t.criteria || []).map(() => true) });
    return (
        <Card><div className="flex justify-between gap-2"><b>{t.task}</b><Badge>{t.status}</Badge></div><p className="whitespace-pre-line">{t.body}</p>{t.file && <a href={t.file.url} className="text-primary underline">{t.file.name}</a>}
            {t.status !== 'accepted' && (
                <form onSubmit={(e) => { e.preventDefault(); f.post(`/mentor/cases/${id}/tasks/${t.id}`, { preserveScroll: true }); }} className="mt-3 space-y-2">
                    {(t.criteria || []).map((c: string, i: number) => <label key={c} className="flex items-center gap-2"><input type="checkbox" className="size-4 accent-[#0C8B72]" checked={f.data.criteria_result[i]} onChange={(e) => f.setData('criteria_result', f.data.criteria_result.map((x: boolean, j: number) => (j === i ? e.target.checked : x)))} />{c}</label>)}
                    <Select value={f.data.status} onChange={(e: any) => f.setData('status', e.target.value)}><option value="accepted">قبول</option><option value="needs_changes">يحتاج تعديلًا</option></Select>
                    <Textarea rows={2} placeholder="ملاحظات التقييم" value={f.data.feedback} onChange={(e: any) => f.setData('feedback', e.target.value)} required /><Btn type="submit" variant="soft" className="!py-1">تسجيل التقييم</Btn>
                </form>
            )}</Card>
    );
}
export default function Case({ reg, progress, results, attempts, observations, evidence, tasks, plan, report, cards }: any) {
    const id = reg.id;
    const o = useForm<any>({ observed_on: new Date().toISOString().slice(0, 10), context: '', task: '', event_description: '', witness: '', interpretation: '', supports: '', contradicts: '', next_step: '' });
    const ev = useForm<any>({ title: '', body: '', stance: 'supports', type: 'practitioner_note' });
    const pr = useForm({ mentor_review: '' });
    const rv = useForm({ note: '' });
    return (
        <>
            <Head title={reg.name} />
            <PageHead title={reg.name} sub={`${reg.track} — ${reg.club} — ${reg.status_label}`} actions={<><Btn href={`/mentor/cases/${id}/card`}>بطاقة ملاحظة أداء</Btn><Btn href="/mentor" variant="soft">حالاتي</Btn></>} />
            <Alert tone="info" className="mb-4">تعرض هذه الصفحة الإجابات والملاحظات الخاصة لأنك المرشد المسند. لا تُنسخ ولا تُشارك خارج حدود الحالة.</Alert>
            <Card className="mb-4"><div className="flex justify-between"><h2 className="font-bold text-deep">تقدم الرحلة</h2><b>{progress.percent}%</b></div><Progress value={progress.percent} /></Card>
            <h2 className="mb-2 mt-6 text-xl font-bold text-deep">النتائج الخارجية</h2><div className="space-y-3">{results.length ? results.map((r: any) => <ResultReview key={r.id} id={id} r={r} />) : <p className="text-stone-600">لا نتائج.</p>}</div>
            <h2 className="mb-2 mt-6 text-xl font-bold text-deep">بطاقات ملاحظة الأداء</h2>
            {cards?.length ? <div className="space-y-2">{cards.map((c: any) => <Card key={c.id}><b>{c.task_title}</b> <span className="text-sm text-stone-600">({String(c.evaluated_on).slice(0, 10)})</span>{c.beneficiary_opinion && <p className="text-sm">رأي المستفيد: {c.beneficiary_opinion}</p>}</Card>)}</div> : <p className="text-stone-600">لا بطاقات.</p>}
            <h2 className="mb-2 mt-6 text-xl font-bold text-deep">محاولات الأدوات</h2>
            {attempts.length ? attempts.map((a: any, i: number) => <Card key={i} className="mb-2"><b>{a.instrument}</b> ({a.submitted_at}) — {a.result.mode === 'mean' ? 'المتوسطات: ' + JSON.stringify(a.result.means) : 'الدرجات: ' + JSON.stringify(a.result.scores)} {a.result.tie?.length > 1 && `— تعادل: ${a.result.tie.join('، ')}`} {a.result.needs_review && <Badge tone="warn">تحتاج مراجعة</Badge>}{a.reflections && <p className="mt-1 text-sm">التأمل: {Object.values(a.reflections).join(' | ')}</p>}</Card>) : <p className="text-stone-600">لا محاولات.</p>}
            <h2 className="mb-2 mt-6 text-xl font-bold text-deep">الملاحظات والشواهد</h2>
            <div className="space-y-2">{observations.map((x: any) => <Card key={x.id}><p className="text-sm text-stone-600">{x.observed_on?.slice(0, 10)} · {x.context} · {x.kind}</p><p>{x.event_description}</p>{x.supports && <p className="text-sm">يؤيد: {x.supports}</p>}{x.contradicts && <p className="text-sm text-warn">يخالف: {x.contradicts}</p>}</Card>)}
                {evidence.map((x: any) => <Card key={'e' + x.id}><b>{x.title}</b> <Badge tone={x.stance === 'contradicts' ? 'warn' : 'ok'}>{x.stance}</Badge> <Badge>{x.type}</Badge><p>{x.body}</p></Card>)}</div>
            <div className="mt-4 grid gap-5 lg:grid-cols-2">
                <Card><h3 className="mb-2 font-bold text-deep">تسجيل ملاحظة ممارس</h3>
                    <form onSubmit={(e) => { e.preventDefault(); o.post(`/mentor/cases/${id}/observations`, { preserveScroll: true, onSuccess: () => o.reset('context', 'event_description', 'supports', 'contradicts', 'interpretation', 'next_step') }); }} className="space-y-2">
                        <Input type="date" value={o.data.observed_on} onChange={(e: any) => o.setData('observed_on', e.target.value)} />
                        <Input placeholder="السياق" value={o.data.context} onChange={(e: any) => o.setData('context', e.target.value)} required />
                        <Textarea rows={3} placeholder="ما حدث فعلًا" value={o.data.event_description} onChange={(e: any) => o.setData('event_description', e.target.value)} required />
                        <Textarea rows={2} placeholder="تفسير الملاحظ (منفصل)" value={o.data.interpretation} onChange={(e: any) => o.setData('interpretation', e.target.value)} />
                        <Textarea rows={2} placeholder="ما يؤيد" value={o.data.supports} onChange={(e: any) => o.setData('supports', e.target.value)} />
                        <Textarea rows={2} placeholder="ما يخالف" value={o.data.contradicts} onChange={(e: any) => o.setData('contradicts', e.target.value)} />
                        <Btn type="submit" variant="soft">حفظ</Btn></form></Card>
                <Card><h3 className="mb-2 font-bold text-deep">إضافة شاهد / دليل أداء</h3>
                    <form onSubmit={(e) => { e.preventDefault(); ev.post(`/mentor/cases/${id}/evidence`, { preserveScroll: true, onSuccess: () => ev.reset('title', 'body') }); }} className="space-y-2">
                        <Input placeholder="العنوان" value={ev.data.title} onChange={(e: any) => ev.setData('title', e.target.value)} required />
                        <Textarea rows={3} placeholder="الوصف" value={ev.data.body} onChange={(e: any) => ev.setData('body', e.target.value)} required />
                        <div className="grid grid-cols-2 gap-2"><Select value={ev.data.stance} onChange={(e: any) => ev.setData('stance', e.target.value)}><option value="supports">مؤيد</option><option value="contradicts">مخالف</option><option value="neutral">محايد</option></Select><Select value={ev.data.type} onChange={(e: any) => ev.setData('type', e.target.value)}><option value="practitioner_note">ملاحظة ممارس</option><option value="performance">دليل أداء</option></Select></div>
                        <Btn type="submit" variant="soft">حفظ</Btn></form></Card>
            </div>
            <h2 className="mb-2 mt-6 text-xl font-bold text-deep">المهمات</h2><div className="space-y-3">{tasks.length ? tasks.map((t: any) => <TaskReview key={t.id} id={id} t={t} />) : <p className="text-stone-600">لا مهمات.</p>}</div>
            <h2 className="mb-2 mt-6 text-xl font-bold text-deep">خطة التنمية</h2>
            {plan ? <Card><p><b>{plan.goal}</b></p><p>{plan.practice}</p>{plan.mentor_review ? <Alert tone="ok" className="mt-2">مراجعتك: {plan.mentor_review}</Alert> : (
                <form onSubmit={(e) => { e.preventDefault(); pr.post(`/mentor/cases/${id}/plan`, { preserveScroll: true }); }} className="mt-2 space-y-2"><Textarea rows={3} placeholder="مراجعة الخطة" value={pr.data.mentor_review} onChange={(e: any) => pr.setData('mentor_review', e.target.value)} required /><Btn type="submit" variant="soft">تسجيل المراجعة</Btn></form>)}</Card> : <p className="text-stone-600">لا خطة بعد.</p>}
            <Card className="mt-6"><h2 className="mb-2 font-bold text-deep">مراجعة موسعة للحالة</h2><p className="mb-2 text-sm text-stone-600">تحدّث التقرير وتُسجَّل مراجعتك باسمك وتاريخها، وتكمل متطلب «المراجعة». الحالة الحالية للتقرير: {report?.status || 'لا تقرير'}.</p>
                <form onSubmit={(e) => { e.preventDefault(); rv.post(`/mentor/cases/${id}/review`, { preserveScroll: true }); }} className="space-y-2"><Textarea rows={3} placeholder="خلاصة مراجعتك وحدود الاستنتاج" value={rv.data.note} onChange={(e: any) => rv.setData('note', e.target.value)} required /><Btn type="submit">اعتماد المراجعة</Btn></form></Card>
        </>
    );
}
