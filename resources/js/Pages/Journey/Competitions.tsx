import { Head, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Empty, PageHead, Textarea } from '../../components/ui';

function Challenge({ ch }: any) {
    const f = useForm({ evidence: '' });
    return (
        <li className="rounded-xl bg-ivory p-3">
            <div className="flex flex-wrap items-center justify-between gap-2"><b>{ch.title}</b><span className="text-sm">{ch.points} نقطة</span></div>
            <p className="text-sm">{ch.description}</p>
            {ch.entry_status ? <Badge tone={ch.entry_status === 'approved' ? 'ok' : ch.entry_status === 'pending' ? 'warn' : 'danger'}>{{ approved: 'معتمدة', pending: 'قيد مراجعة الدليل', rejected: 'مرفوضة' }[ch.entry_status as string]}</Badge> : (
                <form onSubmit={(e) => { e.preventDefault(); f.post(`/competitions/challenges/${ch.id}`, { preserveScroll: true }); }} className="mt-2 space-y-2"><Textarea rows={2} placeholder="دليلك (إن طُلب)" value={f.data.evidence} onChange={(e: any) => f.setData('evidence', e.target.value)} /><Btn type="submit" variant="soft" className="!py-1">شارك</Btn></form>
            )}
        </li>
    );
}
export default function Competitions({ competitions, my_points, badges, note }: any) {
    return (
        <>
            <Head title="المسابقات" />
            <PageHead title="المسابقات والشارات" sub={`نقاطي: ${my_points}`} />
            <Alert tone="gold" className="mb-5">{note}</Alert>
            {!competitions.length ? <Empty>لا مسابقات مفتوحة.</Empty> : competitions.map((c: any) => (
                <Card key={c.id} className="mb-4"><h2 className="text-lg font-bold text-deep">{c.title}</h2><p className="whitespace-pre-line text-sm">{c.rules}</p><p className="text-sm text-stone-600">تنتهي: {c.ends_at || '—'} · المحاولات: {c.max_attempts}</p>
                    <ul className="mt-3 space-y-2">{c.challenges.map((ch: any) => <Challenge key={ch.id} ch={ch} />)}</ul>
                    {c.leaderboard && <div className="mt-4"><h3 className="font-bold">لوحة الترتيب (للموافقين وغير القاصرين فقط)</h3><ol className="mt-1 list-decimal ps-6">{c.leaderboard.map((r: any) => <li key={r.rank + r.name}>{r.name} — {r.points}</li>)}</ol></div>}
                </Card>
            ))}
            <h2 className="mb-2 mt-6 text-xl font-bold text-deep">شاراتي</h2>
            {!badges.length ? <p className="text-stone-600">لا شارات بعد.</p> : <div className="flex flex-wrap gap-2">{badges.map((b: any) => <Badge key={b.name} tone="gold">{b.name} — {b.basis}</Badge>)}</div>}
        </>
    );
}
