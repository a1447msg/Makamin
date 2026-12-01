import { Head, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Field, PageHead, Textarea } from '../../components/ui';

export default function Unit({ unit, progress }: any) {
    const f = useForm({ reflection: progress.reflection || '', answer: '' });
    return (
        <>
            <Head title={unit.title} />
            <PageHead title={unit.title} sub={unit.objective} actions={progress.completed ? <Badge tone="ok">مكتملة</Badge> : null} />
            <Card className="mb-5">
                {unit.media_url && <p className="mb-3"><a className="font-bold text-primary underline" href={unit.media_url} target="_blank" rel="noopener noreferrer">فتح الوسائط ({unit.kind})</a></p>}
                <div className="prose-ar leading-9" dangerouslySetInnerHTML={{ __html: unit.body }} />
                {unit.accessibility_alt && <details className="mt-4 rounded-xl bg-ivory p-3"><summary className="cursor-pointer font-semibold">بديل الوصول</summary><p className="mt-2">{unit.accessibility_alt}</p></details>}
                <dl className="mt-4 grid gap-1 border-t border-line pt-3 text-sm text-stone-600 md:grid-cols-3">
                    <div><dt className="inline font-semibold">المصدر: </dt><dd className="inline">{unit.source}</dd></div>
                    <div><dt className="inline font-semibold">الحقوق: </dt><dd className="inline">{unit.rights}</dd></div>
                    <div><dt className="inline font-semibold">الإصدار: </dt><dd className="inline">{unit.version} · ≈ {unit.minutes} دقيقة</dd></div>
                </dl>
            </Card>
            {unit.activity_prompt && <Alert tone="gold" className="mb-4"><b>النشاط:</b> {unit.activity_prompt}</Alert>}
            {!progress.completed && (
                <form onSubmit={(e) => { e.preventDefault(); f.post(`/learn/${unit.key}/complete`, { preserveScroll: true }); }} className="space-y-4">
                    {unit.completion_method === 'comprehension' && unit.question ? (
                        <Card><p className="mb-2 font-bold">{unit.question.question}</p>{unit.question.options.map((o: any) => (
                            <label key={o.key} className="block py-1"><input type="radio" name="a" className="me-2 size-4 accent-[#0C8B72]" checked={f.data.answer === o.key} onChange={() => f.setData('answer', o.key)} />{o.label}</label>
                        ))}{f.errors.answer && <p className="text-danger">{f.errors.answer}</p>}</Card>
                    ) : (
                        <Field label="تأملك (لا يقل عن 40 حرفًا): ما الذي فهمته وكيف ينطبق عليك؟" error={f.errors.reflection}><Textarea rows={5} value={f.data.reflection} onChange={(e: any) => f.setData('reflection', e.target.value)} /></Field>
                    )}
                    <Btn type="submit" disabled={f.processing}>تسجيل الإكمال</Btn>
                </form>
            )}
        </>
    );
}
