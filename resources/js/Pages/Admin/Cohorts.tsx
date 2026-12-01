import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Btn, Card, Field, Input, PageHead, Select, Table, Td } from '../../components/ui';

export default function Cohorts({ cohorts, clubs, tracks, forms }: any) {
    const [editing, setEditing] = useState<any>(null);
    const blank = { club_id: clubs[0]?.id || '', track_id: tracks[0]?.id || '', form_id: '', name: '', starts_on: '', ends_on: '', status: 'open' };
    const f = useForm<any>(blank);
    const open = (c: any) => { setEditing(c || {}); f.setData(c ? { club_id: c.club_id, track_id: c.track_id, form_id: '', name: c.name, starts_on: c.starts_on || '', ends_on: c.ends_on || '', status: c.status } : blank); };
    const set = (k: string) => (e: any) => f.setData(k, e.target.value);
    return (
        <>
            <Head title="الدفعات والمجموعات" />
            <PageHead title="الدفعات والمجموعات" sub="الدفعة تربط ناديًا بمسار ونموذج تسجيل وفترة زمنية. روابط الدعوة تُنشأ من لوحة النادي." actions={<Btn onClick={() => open(null)}>دفعة جديدة</Btn>} />
            {editing && (
                <Card className="mb-5 border-2 border-primary">
                    <form onSubmit={(e) => { e.preventDefault(); f.post(editing.id ? `/admin/cohorts/${editing.id}` : '/admin/cohorts', { onSuccess: () => setEditing(null) }); }} className="grid gap-3 md:grid-cols-3">
                        <Field label="الاسم" error={f.errors.name}><Input value={f.data.name} onChange={set('name')} required /></Field>
                        <Field label="النادي"><Select value={f.data.club_id} onChange={set('club_id')}>{clubs.map((c: any) => <option key={c.id} value={c.id}>{c.name}</option>)}</Select></Field>
                        <Field label="المسار"><Select value={f.data.track_id} onChange={set('track_id')}>{tracks.map((c: any) => <option key={c.id} value={c.id}>{c.name}</option>)}</Select></Field>
                        <Field label="نموذج التسجيل"><Select value={f.data.form_id} onChange={set('form_id')}><option value="">— الافتراضي —</option>{forms.map((c: any) => <option key={c.id} value={c.id}>{c.name}</option>)}</Select></Field>
                        <Field label="البداية"><Input type="date" value={f.data.starts_on} onChange={set('starts_on')} /></Field>
                        <Field label="النهاية" error={f.errors.ends_on}><Input type="date" value={f.data.ends_on} onChange={set('ends_on')} /></Field>
                        <Field label="الحالة"><Select value={f.data.status} onChange={set('status')}><option value="open">مفتوحة</option><option value="closed">مغلقة</option></Select></Field>
                        <div className="flex items-end gap-2"><Btn type="submit">حفظ</Btn><Btn variant="soft" onClick={() => setEditing(null)}>إلغاء</Btn></div>
                    </form>
                </Card>
            )}
            <Table head={['الدفعة', 'النادي', 'المسار', 'الفترة', 'المسجلون', 'الحالة', '']}>{cohorts.map((c: any) => (
                <tr key={c.id}><Td className="font-semibold">{c.name}</Td><Td>{c.club}</Td><Td>{c.track}</Td><Td>{c.starts_on || '—'} → {c.ends_on || '—'}</Td><Td>{c.members}</Td><Td><Badge tone={c.status === 'open' ? 'ok' : 'mute'}>{c.status === 'open' ? 'مفتوحة' : 'مغلقة'}</Badge></Td><Td><button className="underline" onClick={() => open(c)}>تعديل</button></Td></tr>
            ))}</Table>
        </>
    );
}
