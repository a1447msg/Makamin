import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Btn, Card, Field, Input, PageHead, Select, Textarea } from '../../components/ui';

const cat: any = { interest: 'استكشاف اهتمامات', club_needs: 'احتياج النادي', performance: 'ملاحظة أداء', local: 'محلية أخرى', external: 'نتيجة خارجية' };

function Assign({ i, tracks, cohorts }: any) {
    const f = useForm<any>({ track_id: '', cohort_id: '' });
    return (
        <form onSubmit={(e) => { e.preventDefault(); f.post(`/admin/instruments/${i.id}/assign`, { preserveScroll: true }); }} className="mt-2 flex flex-wrap items-end gap-2">
            <Select className="!w-auto" value={f.data.track_id} onChange={(e: any) => f.setData({ track_id: e.target.value, cohort_id: '' })}><option value="">— مسار —</option>{tracks.map((t: any) => <option key={t.id} value={t.id}>{t.name}</option>)}</Select>
            <Select className="!w-auto" value={f.data.cohort_id} onChange={(e: any) => f.setData({ cohort_id: e.target.value, track_id: '' })}><option value="">— دفعة —</option>{cohorts.map((t: any) => <option key={t.id} value={t.id}>{t.name}</option>)}</Select>
            <Btn type="submit" variant="soft" className="!py-1.5">نشر للمسار/الدفعة</Btn>{f.errors.track_id && <span className="text-danger text-sm">{f.errors.track_id}</span>}
        </form>
    );
}

export default function Instruments({ instruments, kinds, tracks, cohorts }: any) {
    const [creating, setCreating] = useState(false);
    const f = useForm<any>({ key: '', name: '', description: '', category: 'interest', kind: 'local_exploratory', source_note: '', rights_note: '' });
    const set = (k: string) => (e: any) => f.setData(k, e.target.value);
    return (
        <>
            <Head title="المقاييس والاستبانات" />
            <PageHead title="المقاييس والاستبانات" sub="أنشئ أداة وأضف أسئلتها وحدد طريقة حسابها وعاينها، ثم انشرها لمسار أو دفعة وتابع الإجابات وراجع النتائج. أي تعديل جوهري = نسخة جديدة تحفظ نتائج القديمة." actions={<Btn onClick={() => setCreating(!creating)}>أداة جديدة</Btn>} />
            <Alert tone="gold" className="mb-5">أدوات مكامن المحلية استكشافية غير معيارية، مستقلة عن مقياس 4Ti الأصلي. لا ينشر مقياس مرخص باسم الأداة الأصلية قبل توثيق الحقوق واعتماد مسؤول المنهجية.</Alert>
            {creating && (
                <Card className="mb-5 border-2 border-primary">
                    <form onSubmit={(e) => { e.preventDefault(); f.post('/admin/instruments', { onSuccess: () => setCreating(false) }); }} className="grid gap-3 md:grid-cols-3">
                        <Field label="المعرف (لاتيني)" error={f.errors.key}><Input dir="ltr" value={f.data.key} onChange={set('key')} required /></Field>
                        <Field label="الاسم" error={f.errors.name}><Input value={f.data.name} onChange={set('name')} required /></Field>
                        <Field label="الفئة"><Select value={f.data.category} onChange={set('category')}>{Object.entries(cat).map(([k, l]: any) => <option key={k} value={k}>{l}</option>)}</Select></Field>
                        <Field label="النوع"><Select value={f.data.kind} onChange={set('kind')}>{kinds.map((k: any) => <option key={k.value} value={k.value}>{k.label}</option>)}</Select></Field>
                        <div className="md:col-span-2"><Field label="الوصف الظاهر للمستخدم"><Textarea rows={2} value={f.data.description} onChange={set('description')} /></Field></div>
                        <Field label="المصدر"><Input value={f.data.source_note} onChange={set('source_note')} /></Field><Field label="إذن الاستخدام والحقوق"><Input value={f.data.rights_note} onChange={set('rights_note')} /></Field>
                        <div className="flex items-end"><Btn type="submit">إنشاء</Btn></div>
                    </form>
                </Card>
            )}
            <div className="space-y-4">{instruments.map((i: any) => (
                <Card key={i.id}>
                    <div className="flex flex-wrap items-start justify-between gap-2"><div><h2 className="text-lg font-bold text-deep">{i.name}</h2><p className="max-w-3xl text-sm text-stone-700">{i.description}</p></div>
                        <div className="flex flex-wrap gap-2"><Badge tone="gold">{cat[i.category] || i.category}</Badge><Badge>{i.kind}</Badge>{i.official ? <Badge tone="ok">رسمي</Badge> : <Badge>غير رسمي</Badge>}</div></div>
                    <p className="mt-2 text-sm">النسخة الحالية: {i.version ? `v${i.version}` : '—'} · البنود: {i.items} · محاولات مثبّتة: {i.attempts}</p>
                    <div className="mt-2 flex flex-wrap gap-2">{i.versions.map((v: any) => <Link key={v.id} href={`/admin/instrument-versions/${v.id}`} className="rounded-full border border-line px-3 py-1 text-sm hover:bg-ivory">v{v.version} — {v.status}{v.approved_by && ' ✓'}</Link>)}</div>
                    <div className="mt-3 flex flex-wrap gap-2">
                        {i.versions[0] && <Btn href={`/admin/instrument-versions/${i.versions[0].id}`} variant="soft" className="!py-1.5">فتح المنشئ</Btn>}
                        {i.versions.find((v: any) => v.status === 'published') && <Btn href={`/admin/instrument-versions/${i.versions.find((v: any) => v.status === 'published').id}/preview`} variant="soft" className="!py-1.5">معاينة</Btn>}
                        {i.kind !== 'نتيجة خارجية' && <Btn variant="soft" className="!py-1.5" onClick={() => router.post(`/admin/instruments/${i.id}/new-version`)}>نسخة جديدة للتعديل</Btn>}
                        <Btn href={`/admin/instruments/${i.id}/responses`} variant="soft" className="!py-1.5">الإجابات والمراجعة</Btn>
                    </div>
                    {i.category !== 'club_needs' && i.category !== 'performance' && (
                        <div className="mt-3 border-t border-line pt-2"><p className="text-sm font-semibold">متاحة لـ: {i.assignments.length ? i.assignments.map((a: any) => <span key={a.id} className="me-2 inline-flex items-center gap-1"><Badge tone="info">{a.label}</Badge><button className="text-xs text-danger underline" onClick={() => router.delete(`/admin/assignments/${a.id}`, { preserveScroll: true })}>إيقاف</button></span>) : 'لم تُسند بعد'}</p><Assign i={i} tracks={tracks} cohorts={cohorts} /></div>
                    )}
                    {i.category === 'club_needs' && <p className="mt-2 text-sm text-stone-600">تُملأ من مدير النادي في «لوحة النادي ← الاحتياجات».</p>}
                    {i.category === 'performance' && <p className="mt-2 text-sm text-stone-600">يملؤها المرشد/المقيّم من صفحة الحالة المسندة إليه بعد مهمة فعلية.</p>}
                </Card>
            ))}</div>
        </>
    );
}
