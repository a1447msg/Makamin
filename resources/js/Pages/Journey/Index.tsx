import { Head, Link } from '@inertiajs/react';
import Icon from '../../components/Icon';
import { Alert, Badge, Btn, Card, Empty, PageHead, Progress, cx } from '../../components/ui';

const tone: any = { completed: 'ok', in_progress: 'info', accepted: 'ok', pending_review: 'warn', needs_completion: 'warn', incomplete: 'warn', role_trial: 'gold', followup_done: 'ok', withdrawn: 'mute', awaiting_mentor: 'warn' };
const typeLabel: any = { lesson: 'درس', quiz: 'اختبار', task: 'مهمة', instrument: 'أداة', external_result: 'نتيجة خارجية', observation: 'ملاحظة', reflection: 'تأمل', plan: 'خطة', review: 'مراجعة', role_trial: 'تجربة دور', observation_card: 'بطاقة ملاحظة' };

export default function Index({ registration, progress, pending_reviews, notifications }: any) {
    if (!registration) return <><Head title="رحلتي" /><PageHead title="رحلتي" /><Empty>لا يوجد تسجيل نشط. افتح رابط الدعوة الذي أرسله لك ناديك للانضمام إلى مسار.</Empty></>;
    const cur = progress?.stages?.find((s: any) => s.unlocked && !s.complete);
    const next = progress?.next;
    return (
        <>
            <Head title="رحلتي" />
            <PageHead title="رحلتي من اكتشاف القوة إلى تفعيل الدور" sub={`${registration.track} — ${registration.club}${registration.cohort ? ' — ' + registration.cohort : ''}`} actions={<Badge tone={tone[registration.status]}>{registration.status_label}</Badge>} />
            {['incomplete', 'needs_completion'].includes(registration.status) && (
                <Card className="mb-5 border-2 border-gold bg-[#FFFBF2]"><p className="font-bold text-deep">{registration.status === 'needs_completion' ? 'طُلب منك استكمال التسجيل' : 'خطوتك الأولى: أكمل نموذج التسجيل'}</p>{registration.decision_reason && <p className="text-sm">{registration.decision_reason}</p>}<Btn className="mt-3" href="/journey/registration">افتح نموذج التسجيل</Btn></Card>
            )}
            {registration.status === 'pending_review' && <Alert tone="info" className="mb-5">أُرسل تسجيلك وهو بانتظار مراجعة مدير ناديك. ستصلك إشعارات بالقرار.</Alert>}
            {registration.status === 'withdrawn' && <Alert tone="danger" className="mb-5">{registration.decision_reason || 'أُغلق هذا التسجيل.'}</Alert>}
            {progress && (
                <>
                    <section className="mb-6 overflow-hidden rounded-3xl bg-deep text-ivory shadow-lg">
                        <div className="grid gap-5 p-6 md:grid-cols-[1.5fr_1fr] md:p-8">
                            <div>
                                {progress.complete ? (
                                    <><p className="text-sm text-gold">أتممت متطلبات الرحلة</p><h2 className="mt-1 text-2xl font-bold md:text-3xl">مبارك! ما التالي؟</h2><p className="mt-2 opacity-90">اطلع على تقريرك وبطاقتك وأصدر شهادتك، ثم ناقش مع ناديك فرصة تجربة دور. إتمام الرحلة لا يساوي التعيين؛ القرار بشري وبموافقتك.</p>
                                        <div className="mt-4 flex flex-wrap gap-2"><Btn href="/report" className="!bg-gold !text-ink">تقريري</Btn><Btn href="/certificates" variant="soft">شهاداتي</Btn><Btn href="/trials" variant="soft">تجاربي</Btn></div></>
                                ) : (
                                    <><p className="text-sm text-gold">{cur ? `المرحلة ${progress.stages.indexOf(cur) + 1} من ${progress.stages.length}: ${cur.name}` : 'الخطوة التالية'}</p>
                                        <h2 className="mt-1 text-2xl font-bold md:text-3xl">{next ? next.requirement.title : 'بانتظار خطوة من جهة أخرى'}</h2>
                                        {next && !next.requirement.url && <p className="mt-2 opacity-90">هذه الخطوة تتم بمشاركة {({ review: 'مرشدك (مراجعة ملفك)', role_trial: 'مدير ناديك وبموافقتك', observation_card: 'مشرفك (بطاقة ملاحظة أدائك)' } as any)[next.requirement.type] || 'جهة أخرى'}؛ تابع بقية الخطوات أو تواصل معهم.</p>}
                                        <div className="mt-4">{next?.requirement.url ? <Link href={next.requirement.url} className="inline-flex items-center gap-2 rounded-2xl bg-gold px-7 py-3 text-lg font-bold text-ink shadow hover:bg-white"><Icon name="play" size={20} />تابع رحلتي</Link> : <span className="rounded-2xl bg-white/10 px-5 py-3">لا إجراء مطلوب منك الآن</span>}</div></>
                                )}
                            </div>
                            <div className="rounded-2xl bg-white/10 p-5"><div className="flex items-baseline justify-between"><span className="text-sm opacity-90">ما أنجزته</span><b className="text-3xl">{progress.percent}%</b></div>
                                <div className="mt-2 h-3 overflow-hidden rounded-full bg-white/20" role="progressbar" aria-valuenow={progress.percent} aria-valuemin={0} aria-valuemax={100}><div className="h-full rounded-full bg-gold" style={{ width: `${progress.percent}%` }} /></div>
                                <p className="mt-3 text-sm opacity-90">أنجزت {progress.done} من {progress.total} خطوة إلزامية، وبقي {progress.remaining}.</p></div>
                        </div>
                    </section>
                    {(pending_reviews.results > 0 || pending_reviews.tasks > 0) && <Alert tone="info" className="mb-5">مراجعات معلّقة: {pending_reviews.results} نتيجة خارجية، {pending_reviews.tasks} مهمة.</Alert>}
                    <h2 className="mb-3 text-xl font-bold text-deep">خريطة المراحل</h2>
                    <ol className="space-y-3">
                        {progress.stages.map((s: any, i: number) => {
                            const state = s.complete ? 'done' : s.unlocked ? 'open' : 'locked';
                            return (
                                <li key={s.id}>
                                    <Card className={cx('relative', state === 'open' && 'border-2 border-primary shadow-md', state === 'locked' && 'bg-stone-50 opacity-80')}>
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <div className="flex items-center gap-3"><span className={cx('grid size-9 place-items-center rounded-full font-bold text-white', state === 'done' ? 'bg-primary' : state === 'open' ? 'bg-deep' : 'bg-stone-400')}>{state === 'done' ? '✓' : i + 1}</span><h3 className="text-lg font-bold text-deep">{s.name}</h3></div>
                                            <div className="flex gap-2">{s.due_on && <Badge>الموعد المقترح: {s.due_on}</Badge>}<Badge tone={state === 'done' ? 'ok' : state === 'open' ? 'info' : 'mute'}>{state === 'done' ? 'مكتملة' : state === 'open' ? 'مفتوحة' : 'مقفلة'}</Badge></div>
                                        </div>
                                        {state === 'locked' && <p className="mt-2 flex items-center gap-1 text-sm text-warn"><Icon name="lock" size={16} />{s.locked_reason}</p>}
                                        <ul className="mt-3 divide-y divide-line">
                                            {s.requirements.map((r: any) => (
                                                <li key={r.id} className="flex flex-wrap items-center justify-between gap-2 py-2">
                                                    <span className={r.done || r.exempt ? 'text-stone-500 line-through' : ''}>{r.title} <span className="text-xs text-stone-500">· {typeLabel[r.type]}{!r.required && ' · اختياري'}</span></span>
                                                    {r.done ? <Badge tone="ok">تم</Badge> : r.exempt ? <Badge tone="gold">معفى</Badge> : r.url ? <Btn href={r.url} variant={state === 'open' ? 'primary' : 'soft'} className="!py-1">فتح</Btn> : s.unlocked && r.waits_for ? <Badge tone="warn">بانتظار {r.waits_for}</Badge> : null}
                                                </li>
                                            ))}
                                        </ul>
                                    </Card>
                                </li>
                            );
                        })}
                    </ol>
                </>
            )}
            {notifications.length > 0 && <Card className="mt-6"><h2 className="mb-2 font-bold text-deep">آخر الإشعارات</h2><ul className="space-y-1">{notifications.map((n: any) => <li key={n.id} className={n.read_at ? 'text-stone-600' : 'font-semibold'}>{n.title}{n.body && <span className="font-normal text-stone-600"> — {n.body}</span>}</li>)}</ul></Card>}
        </>
    );
}
