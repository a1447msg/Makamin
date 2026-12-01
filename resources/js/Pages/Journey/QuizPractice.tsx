import axios from 'axios';
import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Btn, Card, PageHead } from '../../components/ui';

export default function QuizPractice({ quiz, questions }: any) {
    const [res, setRes] = useState<any>({});
    const check = async (q: any, key: string) => { const r = await axios.post('/quizzes-practice/check', { question_id: q.id, answer: key }); setRes({ ...res, [q.id]: { ...r.data, given: key } }); };
    return (
        <>
            <Head title="وضع التدريب" />
            <PageHead title={`تدريب: ${quiz.title}`} sub="وضع تدريب منفصل: يعرض التفسير مباشرة بعد كل إجابة، ولا يُسجَّل ولا يُكمل متطلبًا." actions={<Btn href={`/quizzes/${quiz.key}`} variant="soft">إلى المحاولة المقيَّمة</Btn>} />
            <div className="space-y-4">{questions.map((q: any, i: number) => {
                const r = res[q.id];
                return (
                    <Card key={q.id}><p className="mb-2 font-bold text-deep">{i + 1}. {q.text}</p>
                        <div className="space-y-1">{q.options.map((o: any) => (
                            <button key={o.key} disabled={!!r} onClick={() => check(q, o.key)} className={`block w-full rounded-xl border px-3 py-2 text-start ${r ? (o.key === r.correct_key ? 'border-primary bg-emerald-50' : o.key === r.given ? 'border-danger bg-red-50' : 'border-line') : 'border-line hover:bg-ivory'}`}>{o.label}</button>
                        ))}</div>
                        {r && <Alert tone={r.correct ? 'ok' : 'warn'} className="mt-2"><b>{r.correct ? 'أحسنت!' : 'ليست الإجابة الصحيحة.'}</b> {r.explanation}</Alert>}</Card>
                );
            })}</div>
            <div className="mt-4"><Btn variant="soft" onClick={() => window.location.reload()}>أسئلة تدريب جديدة</Btn></div>
        </>
    );
}
