import { Head, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Field, PageHead, Textarea } from '../../components/ui';
import FileUpload from '../../components/FileUpload';

export default function Task({ task, submission }: any) {
    const f = useForm<any>({ body: submission?.body || '', file_id: null });
    const locked = submission && ['submitted', 'accepted'].includes(submission.status);
    return (
        <>
            <Head title={task.title} />
            <PageHead title={task.title} />
            <Card className="mb-4"><p className="whitespace-pre-line">{task.description}</p><h2 className="mt-4 font-bold text-deep">معايير النجاح</h2><ul className="list-disc ps-6">{task.criteria.map((c: string) => <li key={c}>{c}</li>)}</ul></Card>
            {submission && (
                <Alert tone={submission.status === 'accepted' ? 'ok' : 'warn'} className="mb-4">
                    <b>حالة المهمة: {submission.status === 'accepted' ? 'مقبولة' : submission.status === 'needs_changes' ? 'تحتاج تعديلًا' : 'بانتظار التقييم'}</b>
                    {submission.feedback && <p className="mt-1">ملاحظات المقيّم: {submission.feedback}</p>}
                    {submission.criteria_result && <ul className="mt-1 list-disc ps-6">{task.criteria.map((c: string, i: number) => <li key={c}>{c}: {submission.criteria_result[i] ? 'تحقق' : 'لم يتحقق'}</li>)}</ul>}
                    {submission.file && <a className="underline" href={submission.file.url}>الملف: {submission.file.name}</a>}
                </Alert>
            )}
            {!locked && (
                <form onSubmit={(e) => { e.preventDefault(); f.post(`/tasks/${task.key}`); }} className="space-y-4">
                    <Field label="مخرجك (لا يقل عن 30 حرفًا)" error={f.errors.body} required><Textarea rows={8} value={f.data.body} onChange={(e: any) => f.setData('body', e.target.value)} required /></Field>
                    <Field label="دليل مرفق (اختياري)"><FileUpload purpose="task_evidence" onChange={(id) => f.setData('file_id', id)} /></Field>
                    <Btn type="submit" disabled={f.processing}>{submission ? 'إعادة التسليم' : 'تسليم المهمة'}</Btn>
                </form>
            )}
        </>
    );
}
