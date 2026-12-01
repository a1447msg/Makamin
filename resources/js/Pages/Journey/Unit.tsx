import { Head, Link, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Field, PageHead, Textarea } from '../../components/ui';

export default function Unit({ unit, progress, prev, next }: any) {
    const f = useForm({ answer: '', reflection: progress.reflection || '' });
    return (
        <>
            <Head title={unit.title} />
            <PageHead title={`${unit.no !== null ? `الدرس ${unit.no}: ` : ''}${unit.title}`} sub={unit.objective} actions={progress.completed ? <Badge tone="ok">مكتمل</Badge> : <Badge>≈ {unit.minutes} دقيقة</Badge>} />
            <article className="mx-auto max-w-3xl">
                <Card className="mb-5"><div className="prose-ar text-lg leading-9" dangerouslySetInnerHTML={{ __html: unit.body }} />
                    {unit.media_url && <p className="mt-3"><a className="font-bold text-primary underline" href={unit.media_url} target="_blank" rel="noopener noreferrer">فتح الوسائط ({unit.kind})</a></p>}
                    {unit.accessibility_alt && <details className="mt-4 rounded-xl bg-ivory p-3"><summary className="cursor-pointer font-semibold">بديل الوصول</summary><p className="mt-2">{unit.accessibility_alt}</p></details>}</Card>
                {unit.example && <Card className="mb-5 border-s-4 border-s-primary bg-[#F2FAF7]"><h2 className="mb-1 font-bold text-deep">مثال</h2><p>{unit.example}</p></Card>}
                {unit.activity_prompt && <Card className="mb-5 border-s-4 border-s-gold bg-[#FFFBF2]"><h2 className="mb-1 font-bold text-deep">تطبيق</h2><p>{unit.activity_prompt}</p></Card>}
                {!progress.completed ? (
                    <form onSubmit={(e) => { e.preventDefault(); f.post(`/learn/${unit.key}/complete`, { preserveScroll: true }); }} className="space-y-4">
                        {unit.question && (
                            <Card><h2 className="mb-2 font-bold text-deep">سؤال الاستيعاب</h2><p className="mb-2">{unit.question.question}</p>
                                {unit.question.options.map((o: any) => <label key={o.key} className="flex cursor-pointer items-start gap-2 rounded-lg px-2 py-1.5 hover:bg-ivory"><input type="radio" name="a" className="mt-2 size-4 accent-[#0C8B72]" checked={f.data.answer === o.key} onChange={() => f.setData('answer', o.key)} />{o.label}</label>)}
                                {f.errors.answer && <p role="alert" className="mt-1 font-medium text-danger">{f.errors.answer}</p>}</Card>
                        )}
                        {(unit.activity_prompt || unit.completion_method === 'reflection') && <Field label={unit.completion_method === 'reflection' ? 'تأملك (40 حرفًا على الأقل)' : 'اكتب تطبيقك (اختياري، يُحفظ لك)'} error={f.errors.reflection}><Textarea rows={4} value={f.data.reflection} onChange={(e: any) => f.setData('reflection', e.target.value)} /></Field>}
                        <Btn type="submit" disabled={f.processing || (!!unit.question && !f.data.answer)}>سجّل إكمال الدرس</Btn>
                    </form>
                ) : <Alert tone="ok">أكملت هذا الدرس{progress.reflection ? ' وحفظنا تطبيقك.' : '.'}</Alert>}
                <dl className="mt-6 grid gap-1 border-t border-line pt-3 text-sm text-stone-600 md:grid-cols-3"><div>المصدر: {unit.source}</div><div>الحقوق: {unit.rights}</div><div>الإصدار {unit.version}</div></dl>
                <nav className="mt-6 flex justify-between">{prev ? <Link className="text-primary underline" href={`/learn/${prev.key}`}>→ {prev.title}</Link> : <span />}{next ? <Link className="text-primary underline" href={`/learn/${next.key}`}>{next.title} ←</Link> : <span />}</nav>
            </article>
        </>
    );
}
