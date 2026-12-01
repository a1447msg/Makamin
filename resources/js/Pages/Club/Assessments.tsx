import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Btn, Card, Field, Input, PageHead, Progress, Select, Textarea, cx } from '../../components/ui';

function Review({ a }: any) {
    const f = useForm({ note: '' });
    return a.status === 'reviewed' ? <Alert tone="ok" className="mt-3"><b>اعتُمدت المراجعة:</b> {a.review_note}</Alert> : (
        <form onSubmit={(e) => { e.preventDefault(); f.post(`/club/assessments/${a.id}/review`, { preserveScroll: true }); }} className="mt-3 flex flex-wrap items-end gap-2"><div className="min-w-[260px] flex-1"><Field label="مراجعة الأولويات (مدير النادي/الجمعية)" error={f.errors.note}><Input value={f.data.note} onChange={(e: any) => f.setData('note', e.target.value)} placeholder="10 أحرف على الأقل" /></Field></div><Btn type="submit" variant="soft">اعتماد المراجعة</Btn></form>
    );
}
function ActionForm({ a, axes, team }: any) {
    const f = useForm<any>({ axis: a.priorities[0]?.axis || Object.keys(axes)[0], title: '', owner_id: '', due_on: '' });
    return (
        <form onSubmit={(e) => { e.preventDefault(); f.post(`/club/assessments/${a.id}/actions`, { preserveScroll: true, onSuccess: () => f.reset('title') }); }} className="mt-3 grid gap-2 rounded-xl bg-ivory p-3 md:grid-cols-5">
            <Select value={f.data.axis} onChange={(e: any) => f.setData('axis', e.target.value)}>{Object.entries(axes).map(([k, l]: any) => <option key={k} value={k}>{l}</option>)}</Select>
            <div className="md:col-span-2"><Input placeholder="مهمة معالجة" value={f.data.title} onChange={(e: any) => f.setData('title', e.target.value)} required /></div>
            <Select value={f.data.owner_id} onChange={(e: any) => f.setData('owner_id', e.target.value)}><option value="">— المسؤول —</option>{team.map((u: any) => <option key={u.id} value={u.id}>{u.name}</option>)}</Select>
            <Input type="date" value={f.data.due_on} onChange={(e: any) => f.setData('due_on', e.target.value)} />
            <div className="md:col-span-5"><Btn type="submit" variant="soft" className="!py-1.5">+ مهمة معالجة</Btn>{f.errors.title && <span className="text-danger ms-2">{f.errors.title}</span>}</div>
        </form>
    );
}
export default function Assessments({ club, instrument, axes, items, scale, history, team }: any) {
    const [open, setOpen] = useState(!history.length);
    const f = useForm<any>({ answers: {}, notes: {}, assessed_on: new Date().toISOString().slice(0, 10) });
    const sums = Object.fromEntries(Object.keys(axes).map((k) => [k, items.filter((i: any) => i.axis === k).reduce((s: number, i: any) => s + (+f.data.answers[i.id] || 0), 0)]));
    return (
        <>
            <Head title="استبانة احتياجات النادي" />
            <PageHead title="استبانة احتياجات النادي التشغيلية" sub={instrument.description} actions={<><Btn onClick={() => setOpen(!open)}>{open ? 'إخفاء النموذج' : 'تقييم جديد'}</Btn><Btn href="/club/profile" variant="soft">ملف النادي</Btn></>} />
            <Alert tone="gold" className="mb-5">{instrument.result_note}</Alert>
            {open && (
                <form onSubmit={(e) => { e.preventDefault(); f.post('/club/assessments', { preserveScroll: true, onSuccess: () => setOpen(false) }); }} className="mb-8 space-y-4">
                    <Card><Field label="تاريخ التقييم"><Input type="date" value={f.data.assessed_on} onChange={(e: any) => f.setData('assessed_on', e.target.value)} /></Field><p className="mt-2 text-sm text-stone-600">{instrument.instructions}</p></Card>
                    {Object.entries(axes).map(([ak, al]: any) => (
                        <Card key={ak}><div className="mb-2 flex justify-between"><h2 className="font-bold text-deep">{al}</h2><Badge>{sums[ak]} من 4</Badge></div>
                            {items.filter((i: any) => i.axis === ak).map((i: any) => (
                                <div key={i.id} className="mb-3"><p className="mb-1">{i.code}. {i.text}</p>
                                    <div className="flex flex-wrap gap-2">{scale.map((o: any) => <label key={o.key} className={cx('cursor-pointer rounded-xl border px-3 py-1.5 text-sm', f.data.answers[i.id] === o.key ? 'border-primary bg-primary text-white' : 'border-line bg-white')}><input type="radio" className="sr-only" name={`a${i.id}`} onChange={() => f.setData('answers', { ...f.data.answers, [i.id]: o.key })} />{o.key} — {o.label}</label>)}</div></div>
                            ))}
                            <Field label={`وصف الشواهد في «${al}» (مطلوب إن كان فيه احتياج)`}><Textarea rows={2} value={f.data.notes[ak] || ''} onChange={(e: any) => f.setData('notes', { ...f.data.notes, [ak]: e.target.value })} /></Field></Card>
                    ))}
                    {f.errors.answers && <Alert tone="danger">{f.errors.answers}</Alert>}
                    <Btn type="submit" disabled={f.processing}>حفظ الاستبانة</Btn>
                </form>
            )}
            <h2 className="mb-3 text-xl font-bold text-deep">التقييمات السابقة</h2>
            {history.map((a: any) => (
                <Card key={a.id} className="mb-4"><div className="flex flex-wrap justify-between gap-2"><b>{a.on} — {a.by}</b><Badge tone={a.status === 'reviewed' ? 'ok' : 'warn'}>{a.status === 'reviewed' ? 'مراجَعة' : 'بانتظار مراجعة الأولويات'}</Badge></div>
                    <div className="mt-3 grid gap-3 md:grid-cols-2">{Object.values(a.axes).map((x: any) => <div key={x.label}><div className="flex justify-between text-sm"><b>{x.label}</b><span>{x.score} من {x.max}</span></div><Progress value={(x.score / x.max) * 100} label={x.label} />{x.evidence && <p className="mt-1 text-xs text-stone-600">الشواهد: {x.evidence}</p>}</div>)}</div>
                    <p className="mt-2 text-sm">الأولويات كما أجاب المسؤول: {a.priorities.map((p: any) => p.label).join('، ') || 'لا احتياج'} (قد توجد أكثر من أولوية)</p>
                    <Review a={a} />
                    <h3 className="mt-3 font-bold">مهام المعالجة</h3>
                    {a.actions.length ? <ul className="mt-1 space-y-1">{a.actions.map((x: any) => <li key={x.id} className="flex flex-wrap items-center justify-between gap-2 border-b border-line py-1"><span>{x.title} <span className="text-xs text-stone-500">· {axes[x.axis]} · {x.owner || 'بلا مسؤول'} {x.due_on && `· ${x.due_on}`}</span></span><Select className="!w-auto" value={x.status} onChange={(e: any) => router.post(`/club/actions/${x.id}`, { status: e.target.value }, { preserveScroll: true })}><option value="open">مفتوحة</option><option value="doing">جارية</option><option value="done">منجزة</option></Select></li>)}</ul> : <p className="text-sm text-stone-600">لا مهام بعد.</p>}
                    <ActionForm a={a} axes={axes} team={team} /></Card>
            ))}
        </>
    );
}
