import { Head, Link, router, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Field, Input, PageHead, Select, Textarea } from '../../components/ui';

export default function Instruments({ instruments, kinds }: any) {
    const f = useForm({ key: '', name: '', kind: 'local_exploratory', source_note: '', rights_note: '' });
    return (
        <>
            <Head title="الأدوات" />
            <PageHead title="الأدوات والمقاييس" sub="ثلاث طرق: نتيجة خارجية، مقياس أصلي مرخص، أداة استكشاف محلية. لا ينشر مقياس باسم الأداة الأصلية قبل استكمال المادة وإذن الاستخدام والاعتماد." />
            <Alert tone="gold" className="mb-5">لم يتوفر بنك الأسئلة الأصلي ولا مفتاح التصحيح ولا الأوزان؛ المحرك جاهز لاستقبالها لاحقًا. لا يُفترض أن عدد الأسئلة 18.</Alert>
            <Card className="mb-6"><form onSubmit={(e) => { e.preventDefault(); f.post('/admin/instruments', { preserveScroll: true }); }} className="grid gap-3 md:grid-cols-3">
                <Field label="المعرف" error={f.errors.key}><Input dir="ltr" value={f.data.key} onChange={(e: any) => f.setData('key', e.target.value)} required /></Field>
                <Field label="الاسم" error={f.errors.name}><Input value={f.data.name} onChange={(e: any) => f.setData('name', e.target.value)} required /></Field>
                <Field label="النوع"><Select value={f.data.kind} onChange={(e: any) => f.setData('kind', e.target.value)}>{kinds.map((k: any) => <option key={k.value} value={k.value}>{k.label}</option>)}</Select></Field>
                <div className="md:col-span-3 grid gap-3 md:grid-cols-2"><Field label="المصدر"><Textarea rows={2} value={f.data.source_note} onChange={(e: any) => f.setData('source_note', e.target.value)} /></Field><Field label="إذن الاستخدام والحقوق"><Textarea rows={2} value={f.data.rights_note} onChange={(e: any) => f.setData('rights_note', e.target.value)} /></Field></div>
                <div className="md:col-span-3"><Btn type="submit">إنشاء</Btn></div></form></Card>
            <div className="space-y-4">{instruments.map((i: any) => (
                <Card key={i.id}><div className="flex flex-wrap items-center justify-between gap-2"><h2 className="font-bold text-deep">{i.name}</h2><div className="flex gap-2"><Badge tone="gold">{i.kind}</Badge>{i.official ? <Badge tone="ok">رسمي</Badge> : <Badge>غير رسمي</Badge>}</div></div>
                    <div className="mt-3 flex flex-wrap gap-2">{i.versions.map((v: any) => <Link key={v.id} href={`/admin/instrument-versions/${v.id}`} className="rounded-full border border-line px-3 py-1 text-sm hover:bg-ivory">v{v.version} — {v.status}{v.is_synthetic && ' (مصطنع)'}{v.approved_by && ' ✓معتمد'}</Link>)}</div>
                    <div className="mt-3 flex gap-2">{i.kind !== 'نتيجة خارجية' && <Btn variant="soft" className="!py-1" onClick={() => router.post(`/admin/instruments/${i.id}/new-version`)}>نسخة جديدة</Btn>}<Btn variant="ghost" className="!py-1" onClick={() => router.post(`/admin/instruments/${i.id}/official`, { official: !i.official })}>{i.official ? 'إزالة وسم الرسمي' : 'وسم رسمي (بشروط)'}</Btn></div></Card>
            ))}</div>
        </>
    );
}
