import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Btn, Card, Field, Input, PageHead, Select, Table, Td } from '../../components/ui';

const tone: any = { planned: 'info', active: 'ok', paused: 'warn', archived: 'mute' };
export default function Clubs({ clubs, statuses, filters, managers }: any) {
    const [editing, setEditing] = useState<any>(null);
    const f = useForm<any>({ name: '', slug: '', city: '', region: '', district: '', age_group: '', target_group: '', activity_field: '', status: 'planned', manager_id: '' });
    const flt = useForm<any>({ q: filters.q || '', status: filters.status || '', region: filters.region || '' });
    const open = (c: any) => { setEditing(c || {}); f.setData(c ? { name: c.name, slug: c.slug || '', city: c.city || '', region: c.region || '', district: c.district || '', age_group: c.age_group || '', target_group: c.target_group || '', activity_field: c.activity_field || '', status: c.status, manager_id: '' } : { name: '', slug: '', city: '', region: '', district: '', age_group: '', target_group: '', activity_field: '', status: 'planned', manager_id: '' }); };
    const set = (k: string) => (e: any) => f.setData(k, e.target.value);
    return (
        <>
            <Head title="الأندية وتصنيفاتها" />
            <PageHead title="الأندية وتصنيفاتها" sub="بيانات تعريفية، حالة تشغيل، احتياج تشغيلي، تغطية أدوار، وملخص اهتمامات مجمّع يحترم الخصوصية. كل تعديل يسجَّل." actions={<Btn onClick={() => open(null)}>نادٍ جديد</Btn>} />
            <form onSubmit={(e) => { e.preventDefault(); router.get('/admin/clubs', flt.data); }} className="mb-4 flex flex-wrap items-end gap-3 rounded-2xl border border-line bg-white p-3">
                <label className="text-sm font-semibold">بحث<Input value={flt.data.q} onChange={(e: any) => flt.setData('q', e.target.value)} /></label>
                <label className="text-sm font-semibold">المنطقة<Input value={flt.data.region} onChange={(e: any) => flt.setData('region', e.target.value)} /></label>
                <label className="text-sm font-semibold">الحالة<Select value={flt.data.status} onChange={(e: any) => flt.setData('status', e.target.value)}><option value="">الكل</option>{Object.entries(statuses).map(([k, l]: any) => <option key={k} value={k}>{l}</option>)}</Select></label>
                <Btn type="submit" variant="soft">تصفية</Btn>
            </form>
            {editing && (
                <Card className="mb-5 border-2 border-primary">
                    <h2 className="mb-3 font-bold text-deep">{editing.id ? 'تعديل نادٍ' : 'نادٍ جديد'}</h2>
                    <form onSubmit={(e) => { e.preventDefault(); f.post(editing.id ? `/admin/clubs/${editing.id}` : '/admin/clubs', { onSuccess: () => setEditing(null) }); }} className="grid gap-3 md:grid-cols-3">
                        <Field label="اسم النادي" error={f.errors.name}><Input value={f.data.name} onChange={set('name')} required /></Field>
                        <Field label="المعرف (لاتيني)" error={f.errors.slug}><Input dir="ltr" value={f.data.slug} onChange={set('slug')} required /></Field>
                        <Field label="الحالة التشغيلية"><Select value={f.data.status} onChange={set('status')}>{Object.entries(statuses).map(([k, l]: any) => <option key={k} value={k}>{l}</option>)}</Select></Field>
                        <Field label="المنطقة"><Input value={f.data.region} onChange={set('region')} /></Field>
                        <Field label="المدينة"><Input value={f.data.city} onChange={set('city')} /></Field>
                        <Field label="الحي"><Input value={f.data.district} onChange={set('district')} /></Field>
                        <Field label="الفئة العمرية"><Input value={f.data.age_group} onChange={set('age_group')} /></Field>
                        <Field label="الفئة المستهدفة"><Input value={f.data.target_group} onChange={set('target_group')} /></Field>
                        <Field label="مجال الأنشطة"><Input value={f.data.activity_field} onChange={set('activity_field')} /></Field>
                        <Field label="المدير (من مديري النوادي)"><Select value={f.data.manager_id} onChange={set('manager_id')}><option value="">—</option>{managers.map((m: any) => <option key={m.id} value={m.id}>{m.name}</option>)}</Select></Field>
                        <div className="flex items-end gap-2 md:col-span-3"><Btn type="submit" disabled={f.processing}>حفظ</Btn><Btn variant="soft" onClick={() => setEditing(null)}>إلغاء</Btn></div>
                    </form>
                </Card>
            )}
            <Table head={['النادي', 'المنطقة / الحي', 'الفئة', 'المجال', 'المدير', 'الدفعات', 'الأعضاء', 'الحالة', '']}>
                {clubs.map((c: any) => (
                    <tr key={c.id}><Td className="font-semibold">{c.name}</Td><Td>{c.region || '—'} / {c.district || '—'}</Td><Td>{c.age_group || '—'}<div className="text-xs text-stone-500">{c.target_group}</div></Td><Td>{c.activity_field || '—'}</Td><Td>{c.manager || '—'}</Td><Td>{c.cohorts}</Td><Td>{c.members}</Td>
                        <Td><Badge tone={tone[c.status]}>{c.status_label}</Badge></Td>
                        <Td className="whitespace-nowrap"><Link className="me-3 font-bold text-primary underline" href={`/admin/clubs/${c.id}`}>الملف والتصنيف</Link><button className="underline" onClick={() => open(c)}>تعديل</button></Td></tr>
                ))}
            </Table>
        </>
    );
}
