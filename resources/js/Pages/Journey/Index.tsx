import { Head, Link } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Empty, PageHead, Progress } from '../../components/ui';

const tone: any = { completed: 'ok', in_progress: 'info', accepted: 'ok', pending_review: 'warn', needs_completion: 'warn', incomplete: 'warn', role_trial: 'gold', followup_done: 'ok', withdrawn: 'mute', awaiting_mentor: 'warn' };
const typeLabel: any = { lesson: 'تعلم', quiz: 'اختبار', task: 'مهمة', instrument: 'أداة', external_result: 'نتيجة خارجية', observation: 'ملاحظة', reflection: 'تأمل', plan: 'خطة', review: 'مراجعة', role_trial: 'تجربة دور' };

export default function Index({ registration, progress, pending_reviews, notifications }: any) {
    if (!registration) return <><Head title="رحلتي" /><PageHead title="رحلتي" /><Empty>لا يوجد تسجيل نشط. افتح رابط الدعوة الذي أرسله لك ناديك للانضمام إلى مسار.</Empty></>;
    return (
        <>
            <Head title="رحلتي" />
            <PageHead title="رحلتي" sub={`${registration.track} — ${registration.club}${registration.cohort ? ' — ' + registration.cohort : ''}`} actions={<Badge tone={tone[registration.status]}>{registration.status_label}</Badge>} />
            {['incomplete', 'needs_completion'].includes(registration.status) && (
                <Alert tone="warn" className="mb-5">
                    {registration.status === 'needs_completion' ? <>طُلب منك استكمال التسجيل: {registration.decision_reason}. </> : <>أكمل نموذج التسجيل لتبدأ رحلتك. </>}
                    <Link className="font-bold underline" href="/journey/registration">افتح نموذج التسجيل</Link>
                </Alert>
            )}
            {registration.status === 'pending_review' && <Alert tone="info" className="mb-5">أُرسل تسجيلك وهو بانتظار مراجعة مدير ناديك. ستصلك إشعارات بالقرار.</Alert>}
            {registration.status === 'withdrawn' && <Alert tone="danger" className="mb-5">{registration.decision_reason || 'أُغلق هذا التسجيل.'}</Alert>}
            {progress && (
                <>
                    <Card className="mb-5">
                        <div className="mb-2 flex items-center justify-between"><h2 className="text-lg font-bold text-deep">ما أنجزته وما بقي</h2><span className="font-bold text-primary">{progress.percent}%</span></div>
                        <Progress value={progress.percent} />
                        <p className="mt-2 text-sm text-stone-700">أنجزت {progress.done} من {progress.total} متطلبًا إلزاميًا — بقي {progress.remaining}.</p>
                        {progress.next && <p className="mt-3 rounded-xl bg-ivory p-3"><b>الإجراء التالي:</b> {progress.next.requirement.title} <span className="text-stone-600">({progress.next.stage})</span> {progress.next.requirement.url && <Link className="ms-2 font-bold text-primary underline" href={progress.next.requirement.url}>ابدأ</Link>}</p>}
                        {progress.complete && <p className="mt-3 rounded-xl bg-emerald-50 p-3 text-emerald-900">أتممت متطلبات الرحلة. ملاحظة: إتمام الرحلة لا يساوي التعيين؛ يبقى التكليف قرارًا بشريًا بعد تجربة وموافقتك.</p>}
                    </Card>
                    {(pending_reviews.results > 0 || pending_reviews.tasks > 0) && <Alert tone="info" className="mb-5">مراجعات معلّقة: {pending_reviews.results} نتيجة خارجية، {pending_reviews.tasks} مهمة.</Alert>}
                    <div className="space-y-4">
                        {progress.stages.map((s: any, i: number) => (
                            <Card key={s.id} className={s.unlocked ? '' : 'bg-stone-50 opacity-90'}>
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <h3 className="text-lg font-bold text-deep"><span className="me-2 inline-grid size-7 place-items-center rounded-full bg-deep text-sm text-white">{i + 1}</span>{s.name}</h3>
                                    <div className="flex gap-2">{s.due_on && <Badge>الموعد المقترح: {s.due_on}</Badge>}<Badge tone={s.complete ? 'ok' : s.unlocked ? 'info' : 'mute'}>{s.complete ? 'مكتملة' : s.unlocked ? 'مفتوحة' : 'مقفلة'}</Badge></div>
                                </div>
                                {!s.unlocked && <p className="mt-2 text-sm text-warn">🔒 {s.locked_reason}</p>}
                                <ul className="mt-3 divide-y divide-line">
                                    {s.requirements.map((r: any) => (
                                        <li key={r.id} className="flex flex-wrap items-center justify-between gap-2 py-2">
                                            <span className={r.done || r.exempt ? 'text-stone-500 line-through' : ''}>{r.title} <span className="text-xs text-stone-500">· {typeLabel[r.type]}</span></span>
                                            {r.done ? <Badge tone="ok">تم</Badge> : r.exempt ? <Badge tone="gold">معفى</Badge> : r.url ? <Btn href={r.url} variant="soft" className="!py-1">فتح</Btn> : s.unlocked && r.waits_for ? <Badge tone="warn">بانتظار {r.waits_for}</Badge> : null}
                                        </li>
                                    ))}
                                </ul>
                            </Card>
                        ))}
                    </div>
                </>
            )}
            {notifications.length > 0 && <Card className="mt-6"><h2 className="mb-2 font-bold text-deep">آخر الإشعارات</h2><ul className="space-y-1">{notifications.map((n: any) => <li key={n.id} className={n.read_at ? 'text-stone-600' : 'font-semibold'}>{n.title}{n.body && <span className="font-normal text-stone-600"> — {n.body}</span>}</li>)}</ul></Card>}
        </>
    );
}
