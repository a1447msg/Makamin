import { Head, Link, useForm } from '@inertiajs/react';
import { Badge, Btn, Card, Field, Input, PageHead, Select, Table, Td } from '../../components/ui';

export default function Forms({ forms, clubs }: any) {
    const f = useForm({ name: '', key: '', club_id: '' });
    return (
        <>
            <Head title="نماذج التسجيل" />
            <PageHead title="منشئ نماذج التسجيل" sub="كل تعديل جوهري ينشر نسخة جديدة وتُؤرشف السابقة دون تغيير سجلات المسجلين." />
            <Card className="mb-6"><form onSubmit={(e) => { e.preventDefault(); f.post('/admin/forms'); }} className="grid gap-3 md:grid-cols-4">
                <Field label="اسم النموذج" error={f.errors.name}><Input value={f.data.name} onChange={(e: any) => f.setData('name', e.target.value)} required /></Field>
                <Field label="المعرف (لاتيني)" error={f.errors.key}><Input dir="ltr" value={f.data.key} onChange={(e: any) => f.setData('key', e.target.value)} required /></Field>
                <Field label="النادي (فارغ = عام)"><Select value={f.data.club_id} onChange={(e: any) => f.setData('club_id', e.target.value)}><option value="">عام</option>{clubs.map((c: any) => <option key={c.id} value={c.id}>{c.name}</option>)}</Select></Field>
                <div className="flex items-end"><Btn type="submit">إنشاء نموذج</Btn></div></form></Card>
            <Table head={['النموذج', 'الإصدار المنشور', 'مسودة', '']}>{forms.map((x: any) => <tr key={x.id}><Td>{x.name}</Td><Td>{x.version ?? '—'}</Td><Td>{x.has_draft && <Badge tone="warn">لديه مسودة</Badge>}</Td><Td><Link className="font-bold text-primary underline" href={`/admin/forms/${x.id}`}>فتح المنشئ</Link></Td></tr>)}</Table>
        </>
    );
}
