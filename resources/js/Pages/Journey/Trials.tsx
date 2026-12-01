import { Head, router } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Empty, PageHead } from '../../components/ui';

const st: any = { consent_pending: ['بانتظار موافقتك', 'warn'], in_progress: ['جارية', 'info'], completed: ['مكتملة', 'ok'], declined: ['اعتذرت', 'mute'], withdrawn: ['منسحبة', 'mute'], proposed: ['مقترحة', 'mute'] };
export default function Trials({ trials, note }: any) {
    return (
        <>
            <Head title="تجاربي" />
            <PageHead title="تجارب الأدوار" sub="لا تبدأ التجربة دون موافقتك. لك أن توافق أو تعتذر." />
            <Alert tone="gold" className="mb-5">{note}</Alert>
            {!trials.length ? <Empty>لا تجارب مقترحة حاليًا.</Empty> : <div className="space-y-4">{trials.map((t: any) => (
                <Card key={t.id}>
                    <div className="flex flex-wrap items-center justify-between gap-2"><h2 className="text-lg font-bold text-deep">{t.role}</h2><Badge tone={st[t.status][1]}>{st[t.status][0]}</Badge></div>
                    <p className="mt-1">{t.purpose}</p>
                    <dl className="mt-3 grid gap-2 text-sm md:grid-cols-2">
                        <div><dt className="font-semibold">المدة</dt><dd>{t.starts_on} → {t.ends_on}</dd></div>
                        <div><dt className="font-semibold">معيار النجاح</dt><dd>{t.success_criteria}</dd></div>
                        <div><dt className="font-semibold">حالة الترشيح</dt><dd>{t.label}</dd></div>
                        <div><dt className="font-semibold">سبب القرار</dt><dd>{t.reason}</dd></div>
                        <div><dt className="font-semibold">الدعم</dt><dd>{t.support}</dd></div>
                    </dl>
                    {t.followups.length > 0 && <p className="mt-2 text-sm">المتابعات: {t.followups.map((f: any) => `${f.day} يومًا (${f.due_on})${f.done ? ' ✓' : ''}`).join('، ')}</p>}
                    {t.status === 'consent_pending' && <div className="mt-3 flex gap-2"><Btn onClick={() => router.post(`/trials/${t.id}/respond`, { accept: true })}>أوافق وأبدأ</Btn><Btn variant="ghost" onClick={() => router.post(`/trials/${t.id}/respond`, { accept: false })}>أعتذر</Btn></div>}
                </Card>
            ))}</div>}
        </>
    );
}
