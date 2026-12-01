import { Head, usePage, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Field, PageHead, Select, Textarea } from '../../components/ui';

export default function Guide({ status, history }: any) {
    const res = (usePage().props as any).flash?.ai || null;
    const f = useForm({ message: '', purpose: 'explain' });
    return (
        <>
            <Head title="دليل مكامن" />
            <PageHead title="دليل مكامن" sub="مساعد يشرح المفاهيم من المواد المعتمدة، ويساعدك على وصف شواهدك وصياغة خطتك. لا يختلق نتيجة، ولا يلقن أجوبة المقياس، ولا يعيّن ولا يعتمد." />
            <Alert tone={status.available ? 'ok' : 'warn'} className="mb-4">{status.message}</Alert>
            <form onSubmit={(e) => { e.preventDefault(); f.post('/guide', { preserveScroll: true }); }} className="mb-6 space-y-3 rounded-2xl border border-line bg-white p-5">
                <Field label="الغرض"><Select value={f.data.purpose} onChange={(e: any) => f.setData('purpose', e.target.value)}><option value="explain">شرح مفهوم من المواد المعتمدة</option><option value="evidence_help">مساعدة في وصف شاهد حقيقي</option><option value="plan_suggest">اقتراح تعلم ومهام وخطة</option><option value="report_draft">مسودة تقرير للمراجعة</option></Select></Field>
                <Field label="سؤالك" error={f.errors.message}><Textarea rows={4} value={f.data.message} onChange={(e: any) => f.setData('message', e.target.value)} required /></Field>
                <Btn type="submit" disabled={f.processing}>اسأل</Btn>
            </form>
            {res && <AiCard res={res} />}
            <h2 className="mb-2 text-lg font-bold text-deep">آخر طلباتي</h2>
            <ul className="space-y-1 text-sm">{history.map((h: any, i: number) => <li key={i}>{h.purpose} — <Badge>{h.status}</Badge></li>)}</ul>
        </>
    );
}
function AiCard({ res }: any) {
    const tone = res.status === 'answered' ? 'ok' : res.status === 'refused' ? 'danger' : 'warn';
    return (
        <Card className="mb-6 border-2 border-primary">
            <Badge tone={tone}>{res.status}</Badge>
            {res.message && <p className="mt-2">{res.message}</p>}
            {res.conclusion && <><h3 className="mt-3 font-bold">الاستنتاج</h3><p className="whitespace-pre-line">{res.conclusion}</p></>}
            {res.evidence?.length > 0 && <><h3 className="mt-3 font-bold">الأدلة (المصادر)</h3><ul className="list-disc ps-6">{res.evidence.map((e: any, i: number) => <li key={i}>{e.title} — {e.source}</li>)}</ul></>}
            {res.missing_info?.length > 0 && <><h3 className="mt-3 font-bold">المعلومات الناقصة</h3><ul className="list-disc ps-6">{res.missing_info.map((m: string) => <li key={m}>{m}</li>)}</ul></>}
            {res.suggested_action && <><h3 className="mt-3 font-bold">الإجراء المقترح</h3><p>{res.suggested_action}</p></>}
            {res.review_status && <p className="mt-3 text-sm text-stone-600">حالة المراجعة: {res.review_status}</p>}
        </Card>
    );
}
