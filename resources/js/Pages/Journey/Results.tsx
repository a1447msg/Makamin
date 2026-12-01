import { Head, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Empty, Field, Input, PageHead, Textarea } from '../../components/ui';
import FileUpload from '../../components/FileUpload';

const tone: any = { submitted_by_user: 'mute', reviewed_by_practitioner: 'ok', needs_completion: 'warn' };
export default function Results({ results, links, note }: any) {
    const f = useForm<any>({ source: '', performed_on: '', version_label: '', result_text: '', file_id: null });
    return (
        <>
            <Head title="نتائجي" />
            <PageHead title="نتائجي الخارجية" sub="أجرِ المقياس لدى المصدر الرسمي ثم قدّم نتيجتك أو تقريرك هنا. نحفظ المصدر والتاريخ والإصدار والنتيجة كما وردت وحالة المراجعة." />
            <Alert tone="gold" className="mb-5">{note}</Alert>
            <Card className="mb-6"><h2 className="mb-2 font-bold text-deep">روابط المصدر</h2><ul className="list-disc ps-6">{links.map((l: any) => <li key={l.url}><a className="text-primary underline" href={l.url} target="_blank" rel="noopener noreferrer">{l.label}</a></li>)}</ul></Card>
            <h2 className="mb-3 text-xl font-bold text-deep">تقديم نتيجة</h2>
            <form onSubmit={(e) => { e.preventDefault(); f.post('/results', { preserveScroll: true, onSuccess: () => f.reset() }); }} className="mb-8 grid gap-4 rounded-2xl border border-line bg-white p-5 md:grid-cols-2">
                <Field label="المصدر (اسم المقياس والجهة)" error={f.errors.source} required><Input value={f.data.source} onChange={(e: any) => f.setData('source', e.target.value)} required /></Field>
                <Field label="تاريخ الإجراء" error={f.errors.performed_on}><Input type="date" value={f.data.performed_on} onChange={(e: any) => f.setData('performed_on', e.target.value)} /></Field>
                <Field label="الإصدار (إن عُرف)"><Input value={f.data.version_label} onChange={(e: any) => f.setData('version_label', e.target.value)} /></Field>
                <Field label="ملف التقرير (اختياري، خاص بك)"><FileUpload purpose="imported_result" onChange={(id) => f.setData('file_id', id)} /></Field>
                <div className="md:col-span-2"><Field label="النتيجة كما وردت" error={f.errors.result_text} required><Textarea value={f.data.result_text} onChange={(e: any) => f.setData('result_text', e.target.value)} required /></Field></div>
                <div className="md:col-span-2"><Btn type="submit" disabled={f.processing}>تقديم النتيجة</Btn></div>
            </form>
            {!results.length ? <Empty>لم تقدم نتائج بعد.</Empty> : (
                <div className="space-y-3">{results.map((r: any) => (
                    <Card key={r.id}><div className="flex flex-wrap items-center justify-between gap-2"><h3 className="font-bold text-deep">{r.source}</h3><Badge tone={tone[r.review_status]}>{r.review_label}</Badge></div>
                        <p className="mt-1 whitespace-pre-line">{r.result_text}</p>
                        <p className="mt-1 text-sm text-stone-600">{r.performed_on && `التاريخ: ${r.performed_on} · `}{r.version_label && `الإصدار: ${r.version_label}`}</p>
                        {r.review_note && <Alert tone="warn" className="mt-2">ملاحظة المراجع: {r.review_note}</Alert>}
                        {r.file && <a className="mt-2 inline-block text-primary underline" href={r.file.url}>الملف: {r.file.name}</a>}
                    </Card>
                ))}</div>
            )}
        </>
    );
}
