import axios from 'axios';
import { Head, router, useForm } from '@inertiajs/react';
import { useRef, useState } from 'react';
import { Alert, Badge, Btn, Card, Field, PageHead, Progress, Textarea, cx } from '../../components/ui';

const PAGE = 6;
export default function Instrument({ instrument, config, scale, items, attempt, can_retake, token }: any) {
    const [answers, setAnswers] = useState<any>(attempt?.answers || {});
    const [page, setPage] = useState(0);
    const [saved, setSaved] = useState<string | null>(null);
    const [confirm, setConfirm] = useState(false);
    const t = useRef<any>(null);
    const running = attempt?.status === 'in_progress';
    const done = Object.keys(answers).length;
    const total = attempt?.total || items.length;
    const pages = Math.ceil(items.length / PAGE);
    const slice = items.slice(page * PAGE, page * PAGE + PAGE);
    const pick = (id: number, key: string) => {
        setAnswers({ ...answers, [id]: key });
        clearTimeout(t.current);
        t.current = setTimeout(async () => { try { await axios.post(`/attempts/${attempt.id}/autosave`, { answers: { [id]: key } }); setSaved(new Date().toLocaleTimeString('ar-SA')); } catch { setSaved('تعذر الحفظ التلقائي'); } }, 350);
    };
    const refl = useForm<any>({ answers: attempt?.reflections || {} });
    const r = attempt?.result;
    const missingIds = items.filter((i: any) => !answers[i.id]).map((i: any) => i.id);
    return (
        <>
            <Head title={instrument.name} />
            <PageHead title={instrument.name} sub={instrument.description} actions={<Badge tone="gold">{instrument.kind_label}</Badge>} />
            <Alert tone="info" className="mb-4">{config.instructions}</Alert>
            {instrument.source_note && <p className="mb-4 text-xs text-stone-600">{instrument.source_note}</p>}

            {!attempt && <Card className="text-center"><p className="mb-3">لن يستغرق ذلك أكثر من دقائق. تُحفظ إجاباتك تلقائيًا ويمكنك الاستئناف لاحقًا.</p><Btn onClick={() => router.post(`/instruments/${instrument.key}/start`)}>ابدأ الأداة</Btn></Card>}

            {running && (
                <>
                    <div className="sticky top-16 z-10 mb-4 rounded-2xl bg-white/95 p-3 shadow"><div className="flex justify-between text-sm"><span>أجبت عن {done} من {total}</span><span className="text-stone-600">{saved ? `حُفظ تلقائيًا ${saved}` : 'يُحفظ تلقائيًا على الخادم'}</span></div><Progress value={Math.round((done / total) * 100)} /></div>
                    <div className="space-y-4">
                        {slice.map((it: any) => (
                            <Card as="fieldset" key={it.id} className={cx(!answers[it.id] && missingIds.length && page === pages - 1 && 'border-warn')}>
                                <legend className="mb-3 text-lg font-bold text-deep">{it.n}. {it.text}</legend>
                                <div className="grid gap-2 sm:grid-cols-5">{scale.map((o: any) => (
                                    <label key={o.key} className={cx('cursor-pointer rounded-xl border px-2 py-2.5 text-center text-sm leading-5 transition', answers[it.id] === o.key ? 'border-primary bg-primary font-semibold text-white' : 'border-line bg-white hover:bg-ivory')}>
                                        <input type="radio" className="sr-only" name={`i${it.id}`} checked={answers[it.id] === o.key} onChange={() => pick(it.id, o.key)} /><span className="block text-lg font-bold">{o.key}</span>{o.label}
                                    </label>
                                ))}</div>
                            </Card>
                        ))}
                    </div>
                    <div className="mt-5 flex flex-wrap items-center justify-between gap-3">
                        <Btn variant="soft" disabled={page === 0} onClick={() => setPage(page - 1)}>السابق</Btn><span className="text-sm">صفحة {page + 1} من {pages}</span>
                        {page < pages - 1 ? <Btn onClick={() => { setPage(page + 1); window.scrollTo({ top: 0 }); }}>التالي</Btn> : <span />}
                    </div>
                    {page === pages - 1 && (
                        <Card className="mt-5">
                            {missingIds.length > 0 ? <Alert tone="warn">تبقى {missingIds.length} عبارة بلا إجابة. لا نحتسب الناقص صفرًا؛ أكمل الإجابة أولًا. <button className="font-bold underline" onClick={() => { const first = items.findIndex((i: any) => missingIds.includes(i.id)); setPage(Math.floor(first / PAGE)); window.scrollTo({ top: 0 }); }}>اذهب إلى أول عبارة ناقصة</button></Alert> : (
                                <>
                                    <label className="flex items-start gap-2"><input type="checkbox" className="mt-1.5 size-4 accent-[#0C8B72]" checked={confirm} onChange={(e) => setConfirm(e.target.checked)} />راجعت إجاباتي وأؤكدها، وأعلم أنها تُثبَّت ولا تُعدَّل بعد التأكيد.</label>
                                    <Btn className="mt-3" disabled={!confirm} onClick={() => router.post(`/attempts/${attempt.id}/submit`, { token, confirm: true })}>تأكيد نهائي وعرض قراءتي</Btn>
                                </>
                            )}
                        </Card>
                    )}
                </>
            )}

            {attempt?.status === 'submitted' && r && (
                <>
                    <Card className="border-2 border-primary"><div className="flex flex-wrap items-center justify-between gap-2"><h2 className="text-xl font-bold text-deep">{r.status_label}</h2><Badge tone={r.review_status === 'reviewed' ? 'ok' : 'mute'}>{r.review_status === 'reviewed' ? 'راجعها مخوّل' : 'لم تُراجع بعد'}</Badge></div>
                        {r.mode === 'mean' ? (
                            <div className="mt-4 space-y-4">{r.order.map((k: string) => (
                                <div key={k}><div className="flex items-baseline justify-between"><b>{r.dimensions[k] || k}</b><span><b className="text-2xl text-primary">{r.means[k]}</b> <span className="text-sm text-stone-600">من 5 (المجموع {r.scores[k]} من {r.max_possible[k]})</span></span></div>
                                    <div className="mt-1 h-3 overflow-hidden rounded-full bg-stone-200"><div className="h-full rounded-full bg-primary" style={{ width: `${((r.means[k] || 0) / 5) * 100}%` }} /></div></div>
                            ))}</div>
                        ) : (
                            <table className="mt-3 w-full max-w-lg text-start"><tbody>{Object.entries(r.scores).map(([k, v]: any) => <tr key={k} className="border-b border-line"><td className="py-2">{r.dimensions[k] || k}</td><td className="py-2 font-bold">{v} <span className="font-normal text-stone-500">من {r.max_possible[k]}</span></td></tr>)}</tbody></table>
                        )}
                        {r.top && <p className="mt-3">أبرز ميل في هذه المحاولة: <b>{r.dimensions[r.top] || r.top}</b></p>}
                        <Alert tone="gold" className="mt-4"><b>{r.note}</b></Alert>
                        {r.calc_note && <p className="mt-2 text-sm text-stone-600">{r.calc_note}</p>}
                    </Card>

                    {config.reflections.length > 0 && (
                        <Card className="mt-5"><h2 className="mb-1 text-lg font-bold text-deep">اربط القراءة بتجربتك</h2><p className="mb-3 text-sm text-stone-600">لا تكتمل هذه الخطوة بالأرقام وحدها؛ أجب عن السؤالين لتتحول القراءة إلى شاهد وتجربة.</p>
                            {attempt.reflections ? <div className="space-y-3">{config.reflections.map((q: any) => <div key={q.key} className="rounded-xl bg-ivory p-3"><b>{q.text}</b><p className="mt-1">{attempt.reflections[q.key]}</p></div>)}<Alert tone="ok">حُفظ تأملك وسُجّل شاهدًا في ملفك.</Alert></div> : (
                                <form onSubmit={(e) => { e.preventDefault(); refl.post(`/attempts/${attempt.id}/reflect`, { preserveScroll: true }); }} className="space-y-3">
                                    {config.reflections.map((q: any) => <Field key={q.key} label={q.text}><Textarea rows={3} value={refl.data.answers[q.key] || ''} onChange={(e: any) => refl.setData('answers', { ...refl.data.answers, [q.key]: e.target.value })} required /></Field>)}
                                    <Btn type="submit" disabled={refl.processing}>حفظ تأملي</Btn></form>
                            )}</Card>
                    )}
                    <div className="mt-4 flex gap-2">{can_retake && <Btn variant="soft" onClick={() => router.post(`/instruments/${instrument.key}/start`)}>إعادة الأداة</Btn>}<Btn variant="soft" href="/journey">العودة إلى رحلتي</Btn></div>
                </>
            )}
        </>
    );
}
