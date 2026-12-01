import { Head, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, PageHead } from '../../components/ui';

export default function Quiz({ quiz, last, token, draw }: any) {
    const f = useForm<any>({ answers: {}, token, draw });
    const total = quiz.questions.length;
    const done = Object.keys(f.data.answers).length;
    return (
        <>
            <Head title={quiz.title} />
            <PageHead title={quiz.title} sub={quiz.description} actions={quiz.practice ? <Btn href={`/quizzes/${quiz.key}/practice`} variant="soft">وضع التدريب (تفسير فوري)</Btn> : undefined} />
            <Alert tone="info" className="mb-4">درجة النجاح {quiz.pass_percent}%. {quiz.note} لا تظهر الإجابة الصحيحة أثناء المحاولة المقيَّمة؛ يظهر التفسير بعد التسليم.</Alert>
            {last && (
                <Card className={`mb-6 border-2 ${last.passed ? 'border-primary' : 'border-warn'}`}>
                    <h2 className="text-lg font-bold">آخر محاولة: {last.percent}% — {last.passed ? 'ناجح ✓' : 'لم تبلغ درجة النجاح، يمكنك الإعادة بأسئلة جديدة'}</h2>
                    <ol className="mt-3 space-y-3">{last.review.map((q: any, i: number) => (
                        <li key={q.id} className="rounded-xl bg-ivory p-3"><p className="font-semibold">{i + 1}. {q.text}</p>
                            <p className={q.correct ? 'text-emerald-800' : 'text-danger'}>{q.correct ? 'إجابة صحيحة' : 'إجابة غير صحيحة'} — الصحيح: {q.options.find((o: any) => o.key === q.correct_key)?.label}</p>
                            <p className="text-sm">{q.explanation}</p></li>
                    ))}</ol>
                </Card>
            )}
            <form onSubmit={(e) => { e.preventDefault(); f.post(`/quizzes/${quiz.key}`); }} className="space-y-4">
                <p className="text-sm text-stone-600">{last ? 'محاولة جديدة:' : 'المحاولة المقيَّمة:'}</p>
                {quiz.questions.map((q: any, i: number) => (
                    <Card as="fieldset" key={q.id}><legend className="mb-2 font-bold text-deep">{i + 1}. {q.text}</legend>
                        {q.options.map((o: any) => <label key={o.key} className="flex cursor-pointer items-start gap-2 rounded-lg px-2 py-1.5 hover:bg-ivory"><input type="radio" name={`q${q.id}`} className="mt-2 size-4 accent-[#0C8B72]" checked={f.data.answers[q.id] === o.key} onChange={() => f.setData('answers', { ...f.data.answers, [q.id]: o.key })} />{o.label}</label>)}
                    </Card>
                ))}
                <div className="flex items-center gap-3"><Btn type="submit" disabled={f.processing || done < total}>تسليم الإجابات</Btn><span className="text-sm text-stone-600">أجبت عن {done} من {total}</span></div>
            </form>
        </>
    );
}
