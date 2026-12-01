import { Head, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Field, Input, PageHead, Progress, Select } from '../../components/ui';

export default function ClubPage({ club, sections, statuses }: any) {
    const f = useForm<any>({ ...club, manager_id: club.manager_id || '' });
    const set = (k: string) => (e: any) => f.setData(k, e.target.value);
    const { identity, needs, coverage, interests } = sections;
    return (
        <>
            <Head title={club.name} />
            <PageHead title={club.name} sub="أربعة أجزاء منفصلة: البيانات التعريفية، الاحتياج التشغيلي، تغطية الأدوار، وملخص الاهتمامات المجمّع." actions={<Btn href="/admin/clubs" variant="soft">الأندية</Btn>} />
            <div className="grid gap-5 lg:grid-cols-2">
                <Card><h2 className="mb-3 font-bold text-deep">أ. البيانات التعريفية</h2>
                    <form onSubmit={(e) => { e.preventDefault(); f.post(`/admin/clubs/${club.id}`); }} className="grid gap-3 sm:grid-cols-2">
                        <Field label="الاسم"><Input value={f.data.name} onChange={set('name')} /></Field>
                        <Field label="الحالة"><Select value={f.data.status} onChange={set('status')}>{Object.entries(statuses).map(([k, l]: any) => <option key={k} value={k}>{l}</option>)}</Select></Field>
                        <Field label="المنطقة"><Input value={f.data.region || ''} onChange={set('region')} /></Field><Field label="الحي"><Input value={f.data.district || ''} onChange={set('district')} /></Field>
                        <Field label="الفئة العمرية"><Input value={f.data.age_group || ''} onChange={set('age_group')} /></Field><Field label="الفئة المستهدفة"><Input value={f.data.target_group || ''} onChange={set('target_group')} /></Field>
                        <div className="sm:col-span-2"><Field label="مجال الأنشطة"><Input value={f.data.activity_field || ''} onChange={set('activity_field')} /></Field></div>
                        <input type="hidden" value={f.data.slug} /><div className="sm:col-span-2"><Btn type="submit" disabled={f.processing}>حفظ مع سجل</Btn></div>
                    </form>
                    <p className="mt-3 text-sm text-stone-600">المدير: {identity.manager || '—'} · الدفعات: {identity.cohorts.map((c: any) => c.name).join('، ') || '—'}</p></Card>
                <Card><h2 className="mb-3 font-bold text-deep">ب. الاحتياج التشغيلي</h2>
                    {!needs.assessed ? <Alert tone="warn">{needs.message}</Alert> : (
                        <>
                            <p className="mb-2 text-sm text-stone-600">تاريخ التقييم: {needs.on} · الحالة: {needs.status === 'reviewed' ? 'مراجَعة' : 'بانتظار مراجعة الأولويات'}</p>
                            {Object.values(needs.axes).map((a: any) => <div key={a.label} className="mb-3"><div className="flex justify-between text-sm"><b>{a.label}</b><span>{a.score} من {a.max}</span></div><Progress value={(a.score / a.max) * 100} label={a.label} />{a.evidence && <p className="mt-1 text-xs text-stone-600">الشواهد: {a.evidence}</p>}</div>)}
                            <p className="text-sm">الأولويات (كما أجاب المسؤول): {needs.priorities.join('، ') || 'لا احتياج مسجل'}</p>
                            <p className="mt-2 text-xs text-stone-600">{needs.note}</p>
                        </>
                    )}</Card>
                <Card><h2 className="mb-3 font-bold text-deep">ج. تغطية الأدوار ({coverage.covered} من {coverage.total})</h2>
                    <p className="mb-2 text-sm">فجوات: {coverage.gaps.length ? coverage.gaps.join('، ') : 'لا فجوات'}</p>
                    {coverage.overloaded.length > 0 && <Alert tone="warn" className="mb-2">أعباء زائدة (3 أدوار جارية فأكثر): {coverage.overloaded.join('، ')}</Alert>}
                    <ul className="max-h-60 space-y-1 overflow-y-auto text-sm">{coverage.rows.map((r: any) => <li key={r.id} className="flex justify-between gap-2 border-b border-line py-1"><span>{r.name}</span><span>{r.covered ? <Badge tone="ok">{r.holders.join('، ')}</Badge> : <Badge>غير مغطّى</Badge>}</span></li>)}</ul></Card>
                <Card><h2 className="mb-3 font-bold text-deep">د. ملخص الاهتمامات (مجمّع)</h2>
                    {!interests.available ? <Alert tone="info">{interests.message}</Alert> : (
                        <>{interests.means.map((m: any) => <div key={m.key} className="mb-3"><div className="flex justify-between text-sm"><b>{m.label}</b><span>{m.mean} / 5</span></div><Progress value={(m.mean / 5) * 100} label={m.label} /></div>)}<p className="text-xs text-stone-600">من {interests.count} مشاركًا. {interests.note}</p></>
                    )}</Card>
            </div>
        </>
    );
}
