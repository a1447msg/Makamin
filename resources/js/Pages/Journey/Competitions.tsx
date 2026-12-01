import { Head, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Empty, Field, PageHead, Textarea } from '../../components/ui';
import FileUpload from '../../components/FileUpload';

function Challenge({ ch }: any) {
    const f = useForm<any>({ body: ch.entry?.body || '', file_id: null });
    const e = ch.entry;
    const locked = e && ['pending', 'approved'].includes(e.status);
    return (
        <Card className="bg-ivory/60">
            <div className="flex flex-wrap items-center justify-between gap-2"><h3 className="text-lg font-bold text-deep">{ch.title}</h3><Badge tone="gold">{ch.points} نقاط</Badge></div>
            <p className="mt-1">{ch.description}</p>
            <p className="mt-2 text-sm text-stone-600">المعيار: {ch.rubric?.map((r: any) => `${r.label} (0–${r.max})`).join(' · ')}</p>
            {e && <div className="mt-3"><Badge tone={e.status === 'approved' ? 'ok' : e.status === 'pending' ? 'warn' : 'danger'}>{{ approved: `مقيَّمة: ${e.score} من ${ch.points}`, pending: 'بانتظار التقييم', needs_changes: 'طُلب تعديلها' }[e.status as string]}</Badge>
                {e.feedback && <p className="mt-2 rounded-xl bg-white p-3 text-sm"><b>التغذية الراجعة:</b> {e.feedback}</p>}
                {e.rubric_scores && <ul className="mt-1 text-sm">{ch.rubric.map((r: any) => <li key={r.key}>{r.label}: {e.rubric_scores[r.key]} / {r.max}</li>)}</ul>}</div>}
            {!locked && (
                <form onSubmit={(ev) => { ev.preventDefault(); f.post(`/competitions/challenges/${ch.id}`, { preserveScroll: true }); }} className="mt-3 space-y-2">
                    <Field label={ch.instructions || 'صف ما فعلت وما تعلمته'} error={f.errors.body}><Textarea rows={4} value={f.data.body} onChange={(ev: any) => f.setData('body', ev.target.value)} required /></Field>
                    <Field label="دليل (اختياري)"><FileUpload purpose="task_evidence" onChange={(id) => f.setData('file_id', id)} /></Field>
                    <Btn type="submit" disabled={f.processing}>{e ? 'إعادة التسليم' : 'سلّم التحدي'}</Btn>
                </form>
            )}
        </Card>
    );
}
export default function Competitions({ competitions, my_points, badges, note }: any) {
    return (
        <>
            <Head title="المسابقات" />
            <PageHead title="تحدي القوة في العمل" sub={`نقاطي: ${my_points}`} />
            <Alert tone="gold" className="mb-5">{note}</Alert>
            {!competitions.length ? <Empty>لا مسابقات مفتوحة.</Empty> : competitions.map((c: any) => (
                <Card key={c.id} className="mb-5"><h2 className="text-xl font-bold text-deep">{c.title}</h2><p className="whitespace-pre-line text-stone-700">{c.rules}</p><p className="text-sm text-stone-500">تنتهي: {c.ends_at || '—'} · التعادل: {c.tiebreak === 'earliest' ? 'للأسبق' : 'مشاركة المركز'}</p>
                    <div className="mt-4 grid gap-3">{c.challenges.map((ch: any) => <Challenge key={ch.id} ch={ch} />)}</div>
                    {c.leaderboard && <div className="mt-4"><h3 className="font-bold">لوحة الترتيب (للموافقين وغير القاصرين فقط)</h3>{c.leaderboard.length ? <ol className="mt-1 list-decimal ps-6">{c.leaderboard.map((r: any) => <li key={r.rank + r.name}>{r.name} — {r.points}</li>)}</ol> : <p className="text-sm text-stone-600">لا ترتيب بعد.</p>}</div>}
                </Card>
            ))}
            <h2 className="mb-2 mt-6 text-xl font-bold text-deep">شاراتي</h2>
            {!badges.length ? <p className="text-stone-600">لا شارات بعد.</p> : <div className="flex flex-wrap gap-2">{badges.map((b: any) => <Badge key={b.name} tone="gold">{b.name} — {b.basis}</Badge>)}</div>}
        </>
    );
}
