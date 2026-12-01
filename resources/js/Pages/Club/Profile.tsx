import { Head, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Field, Input, PageHead, Progress } from '../../components/ui';

export default function Profile({ club, sections, statuses, can_status }: any) {
    const f = useForm<any>({ region: club.region || '', district: club.district || '', age_group: club.age_group || '', target_group: club.target_group || '', activity_field: club.activity_field || '', status: club.status });
    const { needs, coverage, interests, identity } = sections;
    const set = (k: string) => (e: any) => f.setData(k, e.target.value);
    return (
        <>
            <Head title="ملف النادي" />
            <PageHead title={`ملف النادي: ${club.name}`} sub="تصنيف من أربعة أجزاء منفصلة، دون وصف النادي بأنه أفضل أو أضعف." actions={<><Btn href="/club/assessments">استبانة الاحتياجات</Btn><Btn href="/club/roles" variant="soft">مختبر الأدوار</Btn></>} />
            <div className="grid gap-5 lg:grid-cols-2">
                <Card><h2 className="mb-3 font-bold text-deep">أ. البيانات التعريفية <Badge tone="info">{identity.status_label}</Badge></h2>
                    <form onSubmit={(e) => { e.preventDefault(); f.post('/club/profile', { preserveScroll: true }); }} className="grid gap-3 sm:grid-cols-2">
                        <Field label="المنطقة"><Input value={f.data.region} onChange={set('region')} /></Field><Field label="الحي"><Input value={f.data.district} onChange={set('district')} /></Field>
                        <Field label="الفئة العمرية"><Input value={f.data.age_group} onChange={set('age_group')} /></Field><Field label="الفئة المستهدفة"><Input value={f.data.target_group} onChange={set('target_group')} /></Field>
                        <div className="sm:col-span-2"><Field label="مجال الأنشطة"><Input value={f.data.activity_field} onChange={set('activity_field')} /></Field></div>
                        {can_status && <Field label="حالة التشغيل"><select className="w-full rounded-xl border border-line bg-white px-4 py-2.5" value={f.data.status} onChange={set('status')}>{Object.entries(statuses).map(([k, l]: any) => <option key={k} value={k}>{l}</option>)}</select></Field>}
                        <div className="sm:col-span-2"><Btn type="submit" disabled={f.processing}>حفظ (يُسجَّل التعديل)</Btn></div>
                    </form></Card>
                <Card><h2 className="mb-3 font-bold text-deep">ب. الاحتياج التشغيلي</h2>
                    {!needs.assessed ? <Alert tone="warn">{needs.message}</Alert> : <>
                        <p className="mb-2 text-sm text-stone-600">تقييم {needs.on} · {needs.status === 'reviewed' ? 'راجعه المخول' : 'بانتظار مراجعة الأولويات'}</p>
                        {Object.values(needs.axes).map((a: any) => <div key={a.label} className="mb-3"><div className="flex justify-between text-sm"><b>{a.label}</b><span>{a.score} من {a.max}</span></div><Progress value={(a.score / a.max) * 100} label={a.label} /></div>)}
                        <p className="text-sm">الأولويات: {needs.priorities.join('، ') || 'لا احتياج مسجل'}</p></>}</Card>
                <Card><h2 className="mb-3 font-bold text-deep">ج. تغطية الأدوار ({coverage.covered} من {coverage.total})</h2>
                    <p className="text-sm">فجوات: {coverage.gaps.join('، ') || 'لا فجوات'}</p>{coverage.overloaded.length > 0 && <Alert tone="warn" className="mt-2">أعباء زائدة: {coverage.overloaded.join('، ')}</Alert>}</Card>
                <Card><h2 className="mb-3 font-bold text-deep">د. ملخص الاهتمامات المجمّع</h2>
                    {!interests.available ? <Alert tone="info">{interests.message}</Alert> : <>{interests.means.map((m: any) => <div key={m.key} className="mb-3"><div className="flex justify-between text-sm"><b>{m.label}</b><span>{m.mean} / 5</span></div><Progress value={(m.mean / 5) * 100} label={m.label} /></div>)}<p className="text-xs text-stone-600">من {interests.count} مشاركًا. {interests.note}</p></>}</Card>
            </div>
        </>
    );
}
