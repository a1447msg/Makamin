import axios from 'axios';
import { Head, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { Alert, Badge, Btn, Card, PageHead } from '../../components/ui';

export default function Instrument({ instrument, intro, items, attempt }: any) {
    const [answers, setAnswers] = useState<any>(attempt?.answers || {});
    const [saved, setSaved] = useState<string | null>(null);
    const [review, setReview] = useState<any>(null);
    const [confirm, setConfirm] = useState(false);
    const [token] = useState(() => crypto.randomUUID());
    const t = useRef<any>(null);
    const running = attempt && attempt.status === 'in_progress';
    const choose = (id: number, key: string) => {
        const next = { ...answers, [id]: key };
        setAnswers(next);
        clearTimeout(t.current);
        t.current = setTimeout(async () => {
            try { await axios.post(`/attempts/${attempt.id}/autosave`, { answers: { [id]: key } }); setSaved(new Date().toLocaleTimeString('ar-SA')); } catch { setSaved('تعذر الحفظ التلقائي'); }
        }, 400);
    };
    const doReview = async () => { const r = await axios.get(`/attempts/${attempt.id}/review`); setReview(r.data); };
    return (
        <>
            <Head title={instrument.name} />
            <PageHead title={instrument.name} sub={intro} actions={<Badge tone={instrument.official ? 'ok' : 'gold'}>{instrument.kind_label}</Badge>} />
            {instrument.synthetic && <Alert tone="warn" className="mb-4">نموذج تصحيح مصطنع لبيئة العرض فقط. لا يُعد مقياسًا أصليًا ولا ينتج نتيجة رسمية.</Alert>}
            {instrument.source_note && <p className="mb-4 text-sm text-stone-600">المصدر: {instrument.source_note}</p>}
            {!attempt && <form onSubmit={(e) => { e.preventDefault(); router.post(`/instruments/${instrument.key}/start`); }}><Btn type="submit">ابدأ المحاولة</Btn></form>}
            {attempt?.status === 'submitted' && attempt.result && (
                <Card className="border-2 border-primary">
                    <h2 className="text-xl font-bold text-deep">{attempt.result.status_label}</h2>
                    <p className="mt-1 text-sm">أجبت عن {attempt.result.answered} من {attempt.result.total} بندًا.</p>
                    <table className="mt-3 w-full max-w-md text-start"><tbody>{Object.entries(attempt.result.scores).map(([k, v]: any) => (
                        <tr key={k} className="border-b border-line"><td className="py-2">{attempt.result.dimensions[k] || k}</td><td className="py-2 font-bold">{v} <span className="font-normal text-stone-500">من {attempt.result.max_possible[k]}</span></td></tr>
                    ))}</tbody></table>
                    {attempt.result.top && <p className="mt-3">أبرز ميل في هذه المحاولة: <b>{attempt.result.dimensions[attempt.result.top] || attempt.result.top}</b></p>}
                    {attempt.result.tie?.length > 1 && <p className="mt-3">تساوت الميول: <b>{attempt.result.tie.map((d: string) => attempt.result.dimensions[d] || d).join(' و ')}</b> — لا نختار بينها اعتباطًا؛ تُراجع مع مرشدك.</p>}
                    {Object.values(attempt.result.interpretation || {}).map((x: any) => <p key={x} className="mt-2 rounded-xl bg-ivory p-3 text-sm">{x}</p>)}
                    <p className="mt-3 text-sm text-stone-600">{attempt.result.note}</p>
                </Card>
            )}
            {running && (
                <>
                    <div className="sticky top-16 z-10 mb-4 flex flex-wrap items-center justify-between rounded-xl bg-white/95 p-3 shadow"><span>أجبت عن {Object.keys(answers).length} من {items.length}</span><span className="text-sm text-stone-600">{saved ? `حُفظ تلقائيًا ${saved}` : 'يُحفظ تلقائيًا على الخادم'}</span></div>
                    <div className="space-y-4">{items.map((it: any) => (
                        <Card as="fieldset" key={it.id}><legend className="mb-2 font-bold text-deep">{it.position}. {it.text}</legend>
                            {it.options.map((o: any) => (
                                <label key={o.key} className="flex cursor-pointer items-start gap-2 rounded-lg px-2 py-1.5 hover:bg-ivory"><input type="radio" name={`i${it.id}`} className="mt-2 size-4 accent-[#0C8B72]" checked={answers[it.id] === o.key} onChange={() => choose(it.id, o.key)} />{o.label}</label>
                            ))}
                        </Card>
                    ))}</div>
                    <div className="mt-6 space-y-3">
                        <Btn variant="soft" onClick={doReview}>مراجعة إجاباتي قبل التأكيد</Btn>
                        {review && (
                            <Card>
                                <p>أجبت عن {review.answered} من {review.total}.{review.unanswered_item_ids.length > 0 && <span className="text-danger"> تبقى {review.unanswered_item_ids.length} بند بلا إجابة.</span>}</p>
                                <label className="mt-3 flex items-start gap-2"><input type="checkbox" className="mt-1.5 size-4 accent-[#0C8B72]" checked={confirm} onChange={(e) => setConfirm(e.target.checked)} />أؤكد إجاباتي وأعلم أنها تُثبَّت ولا تُعدَّل بعد التأكيد.</label>
                                <Btn className="mt-3" disabled={!confirm} onClick={() => router.post(`/attempts/${attempt.id}/submit`, { token, confirm: true })}>تأكيد نهائي وتثبيت المحاولة</Btn>
                            </Card>
                        )}
                    </div>
                </>
            )}
            {attempt?.status === 'submitted' && <div className="mt-4"><Btn variant="soft" onClick={() => router.post(`/instruments/${instrument.key}/start`)}>إعادة المحاولة (إن سمحت القواعد)</Btn></div>}
        </>
    );
}
