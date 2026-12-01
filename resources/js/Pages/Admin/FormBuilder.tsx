import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Btn, Card, Field, Input, PageHead, Select, Textarea } from '../../components/ui';
import FormFields from '../../components/FormFields';

const typeLabel: any = { text: 'نص قصير', textarea: 'نص طويل', email: 'بريد', phone: 'جوال', number: 'رقم', select: 'اختيار من قائمة', radio: 'اختيار فردي', checkbox_multi: 'اختيار متعدد', file: 'رفع ملف', consent: 'موافقة', date: 'تاريخ' };
const optsToText = (o: any[] = []) => o.map((x) => `${x.value}|${x.label}`).join('\n');
const textToOpts = (t: string) => t.split('\n').map((l) => l.trim()).filter(Boolean).map((l) => { const [v, ...r] = l.split('|'); return { value: v.trim(), label: (r.join('|') || v).trim() }; });

export default function FormBuilder({ form, draft, types, consent_types, errors_now }: any) {
    const page: any = usePage().props;
    const [schema, setSchema] = useState<any>(draft.schema);
    const [preview, setPreview] = useState<any>({});
    const errs = page.flash?.schema_errors || page.schema_errors || errors_now;
    const upd = (si: number, fn: (s: any) => any) => setSchema({ ...schema, sections: schema.sections.map((s: any, i: number) => (i === si ? fn(s) : s)) });
    const updField = (si: number, fi: number, patch: any) => upd(si, (s) => ({ ...s, fields: s.fields.map((f: any, j: number) => (j === fi ? { ...f, ...patch } : f)) }));
    const allFields = schema.sections.flatMap((s: any) => s.fields || []);
    const move = (arr: any[], i: number, d: number) => { const a = [...arr]; const j = i + d; if (j < 0 || j >= a.length) return a; [a[i], a[j]] = [a[j], a[i]]; return a; };
    return (
        <>
            <Head title={form.name} />
            <PageHead title={`منشئ: ${form.name}`} sub={`المسودة رقم ${draft.version} (${draft.status === 'draft' ? 'مسودة' : 'منشورة — أي تعديل ينشئ مسودة جديدة'}) — الإصدار المنشور: ${form.current_version ?? '—'}`} actions={<><Btn onClick={() => router.post(`/admin/forms/${form.id}/draft`, { schema }, { preserveScroll: true })}>حفظ المسودة</Btn><Btn variant="deep" onClick={() => confirm('نشر هذه النسخة وأرشفة السابقة؟') && router.post(`/admin/forms/${form.id}/publish`, {}, { preserveScroll: true })}>نشر</Btn><Btn variant="soft" href="/admin/forms">النماذج</Btn></>} />
            {errs?.length > 0 && <Alert tone="danger" className="mb-4"><b>مشكلات في المخطط:</b><ul className="list-disc ps-6">{errs.map((e: string) => <li key={e}>{e}</li>)}</ul></Alert>}
            <div className="grid gap-6 xl:grid-cols-[1.6fr_1fr]">
                <div className="space-y-4">
                    {schema.sections.map((s: any, si: number) => (
                        <Card key={si}>
                            <div className="flex items-end gap-2"><div className="flex-1"><Field label="عنوان القسم"><Input value={s.title} onChange={(e: any) => upd(si, (x) => ({ ...x, title: e.target.value }))} /></Field></div>
                                <Btn variant="soft" className="!py-1" onClick={() => setSchema({ ...schema, sections: move(schema.sections, si, -1) })}>↑</Btn><Btn variant="soft" className="!py-1" onClick={() => setSchema({ ...schema, sections: move(schema.sections, si, 1) })}>↓</Btn>
                                <Btn variant="ghost" className="!py-1" onClick={() => setSchema({ ...schema, sections: schema.sections.filter((_: any, i: number) => i !== si) })}>حذف القسم</Btn></div>
                            <div className="mt-3 space-y-3">{(s.fields || []).map((f: any, fi: number) => (
                                <div key={fi} className="rounded-xl border border-line bg-ivory p-3">
                                    <div className="grid gap-2 md:grid-cols-4">
                                        <label className="text-sm font-semibold">المفتاح<Input dir="ltr" value={f.key} onChange={(e: any) => updField(si, fi, { key: e.target.value })} /></label>
                                        <label className="text-sm font-semibold">النوع<Select value={f.type} onChange={(e: any) => updField(si, fi, { type: e.target.value })}>{types.map((t: string) => <option key={t} value={t}>{typeLabel[t]}</option>)}</Select></label>
                                        <label className="text-sm font-semibold md:col-span-2">التسمية<Input value={f.label} onChange={(e: any) => updField(si, fi, { label: e.target.value })} /></label>
                                        <label className="text-sm font-semibold md:col-span-2">رسالة الخطأ (اختياري)<Input value={f.error || ''} onChange={(e: any) => updField(si, fi, { error: e.target.value })} /></label>
                                        <label className="text-sm font-semibold md:col-span-2">نص مساعد<Input value={f.help || ''} onChange={(e: any) => updField(si, fi, { help: e.target.value })} /></label>
                                        <label className="flex items-center gap-2 text-sm font-semibold"><input type="checkbox" className="size-4 accent-[#0C8B72]" checked={!!f.required} onChange={(e) => updField(si, fi, { required: e.target.checked })} />إلزامي</label>
                                        {['number', 'text', 'textarea'].includes(f.type) && <label className="text-sm font-semibold">{f.type === 'number' ? 'الحد الأدنى / الأقصى' : 'أدنى / أقصى (أحرف)'}<div className="flex gap-1"><Input type="number" value={f.min ?? ''} onChange={(e: any) => updField(si, fi, { min: e.target.value === '' ? undefined : +e.target.value })} /><Input type="number" value={f.max ?? ''} onChange={(e: any) => updField(si, fi, { max: e.target.value === '' ? undefined : +e.target.value })} /></div></label>}
                                        {f.type === 'consent' && <label className="text-sm font-semibold">نوع الموافقة<Select value={f.consent_type || ''} onChange={(e: any) => updField(si, fi, { consent_type: e.target.value })}><option value="">—</option>{consent_types.map((c: string) => <option key={c}>{c}</option>)}</Select></label>}
                                        {['select', 'radio', 'checkbox_multi'].includes(f.type) && <label className="text-sm font-semibold md:col-span-4">الخيارات (سطر: قيمة|تسمية)<Textarea rows={3} dir="ltr" value={optsToText(f.options)} onChange={(e: any) => updField(si, fi, { options: textToOpts(e.target.value) })} /></label>}
                                    </div>
                                    <div className="mt-2 flex flex-wrap items-end gap-2 border-t border-line pt-2 text-sm">
                                        <span className="font-semibold">يظهر عندما:</span>
                                        <Select className="!w-auto" value={f.show_if?.field ? 'f:' + f.show_if.field : f.show_if?.context ? 'c:' + f.show_if.context : ''} onChange={(e: any) => { const v = e.target.value; updField(si, fi, { show_if: !v ? undefined : v.startsWith('f:') ? { field: v.slice(2), equals: f.show_if?.equals ?? '' } : { context: v.slice(2), in: [] } }); }}>
                                            <option value="">دائمًا</option>{allFields.filter((x: any) => x.key !== f.key && x.key).map((x: any) => <option key={x.key} value={'f:' + x.key}>الحقل: {x.label || x.key}</option>)}<option value="c:age_group">الفئة العمرية</option><option value="c:track">المسار</option><option value="c:club">النادي</option></Select>
                                        {f.show_if?.field && <>يساوي <Input className="!w-40" value={f.show_if.equals ?? ''} onChange={(e: any) => updField(si, fi, { show_if: { ...f.show_if, equals: e.target.value } })} /></>}
                                        {f.show_if?.context && <>ضمن (مفصولة بفاصلة) <Input className="!w-56" value={(f.show_if.in || []).join(',')} onChange={(e: any) => updField(si, fi, { show_if: { ...f.show_if, in: e.target.value.split(',').map((x: string) => x.trim()).filter(Boolean) } })} /></>}
                                        <span className="flex-1" />
                                        <button className="underline" onClick={() => upd(si, (x) => ({ ...x, fields: move(x.fields, fi, -1) }))}>↑</button><button className="underline" onClick={() => upd(si, (x) => ({ ...x, fields: move(x.fields, fi, 1) }))}>↓</button>
                                        <button className="text-danger underline" onClick={() => upd(si, (x) => ({ ...x, fields: x.fields.filter((_: any, j: number) => j !== fi) }))}>حذف الحقل</button>
                                    </div>
                                </div>
                            ))}</div>
                            <Btn variant="soft" className="mt-3" onClick={() => upd(si, (x) => ({ ...x, fields: [...(x.fields || []), { key: 'field_' + ((x.fields || []).length + 1), type: 'text', label: 'حقل جديد', required: false }] }))}>+ حقل</Btn>
                        </Card>
                    ))}
                    <Btn variant="soft" onClick={() => setSchema({ ...schema, sections: [...schema.sections, { key: 'sec' + (schema.sections.length + 1), title: 'قسم جديد', fields: [] }] })}>+ قسم</Btn>
                </div>
                <div>
                    <div className="sticky top-20">
                        <h2 className="mb-2 font-bold text-deep">معاينة الجوال</h2>
                        <div className="mx-auto max-h-[75vh] w-full max-w-[380px] overflow-y-auto rounded-[28px] border-8 border-ink bg-ivory p-3"><FormFields schema={schema} data={preview} setData={(k: string, v: any) => setPreview({ ...preview, [k]: v })} ctx={{ age_group: preview.age_group, track: 'leaders' }} /></div>
                        <p className="mt-2 text-xs text-stone-600">المعاينة للعرض فقط؛ التحقق الفعلي والإلزام على الخادم.</p>
                    </div>
                </div>
            </div>
        </>
    );
}
