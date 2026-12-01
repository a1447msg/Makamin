import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Btn, Card, Field, Input, PageHead, Select, Table, Td, Textarea, cx } from '../../components/ui';

const show = (v: any) => (v === null || v === undefined ? '' : typeof v === 'boolean' ? (v ? 'نعم' : 'لا') : typeof v === 'object' ? JSON.stringify(v).slice(0, 40) : String(v).slice(0, 60));
const init = (fields: any[], row: any) => Object.fromEntries(fields.map((f) => {
    let v = row?.[f.name];
    if (f.type === 'json') v = v ? JSON.stringify(v, null, 2) : '';
    if (f.type === 'lines') v = Array.isArray(v) ? v.join('\n') : '';
    if (f.type === 'checkbox') v = !!v;
    if (f.type === 'options') v = Array.isArray(v) && v.length ? v : [{ key: 'a', label: '' }, { key: 'b', label: '' }];
    if (f.type === 'comprehension') v = v && typeof v === 'object' ? v : { question: '', options: [{ key: 'a', label: '' }, { key: 'b', label: '' }], correct: 'a' };
    if (f.type === 'select' && v !== undefined && v !== null) v = String(v);
    return [f.name, v ?? (f.type === 'checkbox' ? false : f.options?.[0]?.value ?? '')];
}));

function OptionsEditor({ value, onChange }: any) {
    const set = (i: number, p: any) => onChange(value.map((o: any, k: number) => (k === i ? { ...o, ...p } : o)));
    return (
        <div>{value.map((o: any, i: number) => (
            <div key={i} className="mb-1 grid grid-cols-[70px_1fr_auto] gap-2"><Input dir="ltr" value={o.key} onChange={(e: any) => set(i, { key: e.target.value })} aria-label="مفتاح" /><Input value={o.label} onChange={(e: any) => set(i, { label: e.target.value })} aria-label="نص الخيار" /><button type="button" className="text-danger underline" onClick={() => onChange(value.filter((_: any, k: number) => k !== i))}>حذف</button></div>
        ))}<button type="button" className="mt-1 rounded-lg border border-line px-3 py-1 text-sm" onClick={() => onChange([...value, { key: String.fromCharCode(97 + value.length), label: '' }])}>+ خيار</button></div>
    );
}
function Comprehension({ value, onChange }: any) {
    return (
        <div className="space-y-2 rounded-xl bg-ivory p-3"><Input placeholder="نص السؤال" value={value.question} onChange={(e: any) => onChange({ ...value, question: e.target.value })} />
            <OptionsEditor value={value.options} onChange={(o: any) => onChange({ ...value, options: o })} />
            <label className="block text-sm font-semibold">مفتاح الإجابة الصحيحة<Select value={value.correct} onChange={(e: any) => onChange({ ...value, correct: e.target.value })}>{value.options.map((o: any) => <option key={o.key} value={o.key}>{o.key} — {o.label.slice(0, 30)}</option>)}</Select></label></div>
    );
}

export default function Resource({ resource, rows, nav }: any) {
    const [editing, setEditing] = useState<any>(null);
    const f = useForm<any>(init(resource.fields, null));
    const open = (row: any) => { setEditing(row || {}); f.setData(init(resource.fields, row)); f.clearErrors(); };
    const save = (e: any) => {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: () => setEditing(null) };
        editing?.id ? f.put(`/admin/r/${resource.key}/${editing.id}`, opts) : f.post(`/admin/r/${resource.key}`, opts);
    };
    return (
        <>
            <Head title={resource.title} />
            <PageHead title={resource.title} actions={<><Btn onClick={() => open(null)}>إضافة</Btn><Btn href="/admin" variant="soft">اللوحة</Btn></>} />
            <div className="mb-4 flex flex-wrap gap-2">{nav.map((n: any) => <Link key={n.key} href={`/admin/r/${n.key}`} className={cx('rounded-full border px-3 py-1 text-sm', n.key === resource.key ? 'border-deep bg-deep text-white' : 'border-line bg-white')}>{n.title}</Link>)}</div>
            {editing && (
                <Card className="mb-6 border-2 border-primary">
                    <h2 className="mb-3 font-bold text-deep">{editing.id ? 'تعديل' : 'إضافة'}</h2>
                    <form onSubmit={save} className="grid gap-4 md:grid-cols-2">
                        {resource.fields.map((fl: any) => (
                            <div key={fl.name} className={['textarea', 'json', 'lines', 'richtext', 'options', 'comprehension'].includes(fl.type) ? 'md:col-span-2' : ''}>
                                {fl.type === 'checkbox' ? <label className="flex items-center gap-2 pt-6"><input type="checkbox" className="size-5 accent-[#0C8B72]" checked={!!f.data[fl.name]} onChange={(e) => f.setData(fl.name, e.target.checked)} />{fl.label}</label> : (
                                    <Field label={fl.label} error={f.errors[fl.name]}>
                                        {fl.type === 'options' ? <OptionsEditor value={f.data[fl.name]} onChange={(v: any) => f.setData(fl.name, v)} />
                                            : fl.type === 'comprehension' ? <Comprehension value={f.data[fl.name]} onChange={(v: any) => f.setData(fl.name, v)} /> :
                                        fl.type === 'select' ? <Select value={f.data[fl.name]} onChange={(e: any) => f.setData(fl.name, e.target.value)}>{fl.options.map((o: any) => <option key={o.value} value={o.value}>{o.label}</option>)}</Select>
                                            : ['textarea', 'lines'].includes(fl.type) ? <Textarea rows={4} value={f.data[fl.name]} onChange={(e: any) => f.setData(fl.name, e.target.value)} />
                                                : ['json', 'richtext'].includes(fl.type) ? <Textarea rows={8} dir={fl.type === 'json' ? 'ltr' : undefined} className={fl.type === 'json' ? 'font-mono text-sm' : ''} value={f.data[fl.name]} onChange={(e: any) => f.setData(fl.name, e.target.value)} />
                                                    : <Input type={fl.type === 'number' ? 'number' : 'text'} value={f.data[fl.name]} onChange={(e: any) => f.setData(fl.name, e.target.value)} />}
                                    </Field>
                                )}
                            </div>
                        ))}
                        <div className="flex gap-2 md:col-span-2"><Btn type="submit" disabled={f.processing}>حفظ</Btn><Btn variant="soft" onClick={() => setEditing(null)}>إلغاء</Btn></div>
                    </form>
                </Card>
            )}
            <Table head={[...resource.columns, '']}>
                {rows.data.map((r: any) => (
                    <tr key={r.id}>{resource.columns.map((c: string) => <Td key={c}>{show(r[c])}</Td>)}
                        <Td className="whitespace-nowrap"><button className="me-3 font-bold text-primary underline" onClick={() => open(r)}>تعديل</button><button className="text-danger underline" onClick={() => confirm('حذف هذا السجل؟') && router.delete(`/admin/r/${resource.key}/${r.id}`, { preserveScroll: true })}>حذف</button></Td></tr>
                ))}
            </Table>
            <div className="mt-3 flex flex-wrap gap-2">{rows.links.map((l: any, i: number) => l.url && <Link key={i} href={l.url} className={cx('rounded-lg border px-3 py-1', l.active ? 'bg-deep text-white' : 'bg-white')} dangerouslySetInnerHTML={{ __html: l.label }} />)}</div>
        </>
    );
}
