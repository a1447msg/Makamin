import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Btn, Card, Empty, Field, Input, PageHead, Select, Textarea } from '../../components/ui';

function CompForm({ c, onDone }: any) {
    const f = useForm<any>({ title: c?.title || '', rules: c?.rules || '', starts_at: c?.starts_at || '', ends_at: c?.ends_at || '', max_attempts: c?.max_attempts || 1, tiebreak: c?.tiebreak || 'earliest', leaderboard_enabled: c?.leaderboard_enabled ?? true, status: c?.status || 'draft' });
    const set = (k: string) => (e: any) => f.setData(k, e.target.value);
    return (
        <form onSubmit={(e) => { e.preventDefault(); f.post(c ? `/admin/competitions/${c.id}` : '/admin/competitions', { preserveScroll: true, onSuccess: onDone }); }} className="grid gap-3 md:grid-cols-3">
            <Field label="العنوان" error={f.errors.title}><Input value={f.data.title} onChange={set('title')} required /></Field>
            <Field label="الحالة"><Select value={f.data.status} onChange={set('status')}><option value="draft">مسودة</option><option value="open">مفتوحة</option><option value="closed">مغلقة</option></Select></Field>
            <Field label="سياسة التعادل"><Select value={f.data.tiebreak} onChange={set('tiebreak')}><option value="earliest">الأسبق</option><option value="shared">مشاركة المركز</option></Select></Field>
            <Field label="البداية"><Input type="datetime-local" value={f.data.starts_at} onChange={set('starts_at')} /></Field>
            <Field label="النهاية" error={f.errors.ends_at}><Input type="datetime-local" value={f.data.ends_at} onChange={set('ends_at')} /></Field>
            <Field label="أقصى محاولات"><Input type="number" min={1} value={f.data.max_attempts} onChange={set('max_attempts')} /></Field>
            <div className="md:col-span-3"><Field label="قواعد المشاركة"><Textarea rows={3} value={f.data.rules} onChange={set('rules')} /></Field></div>
            <label className="flex items-center gap-2 md:col-span-2"><input type="checkbox" className="size-4 accent-[#0C8B72]" checked={!!f.data.leaderboard_enabled} onChange={(e) => f.setData('leaderboard_enabled', e.target.checked)} />لوحة ترتيب اختيارية (للموافقين وغير القاصرين)</label>
            <div><Btn type="submit" disabled={f.processing}>حفظ المسابقة</Btn></div>
        </form>
    );
}

function ChallengeForm({ comp, ch, onDone }: any) {
    const f = useForm<any>({ title: ch?.title || '', description: ch?.description || '', instructions: ch?.instructions || '', rubric: ch?.rubric || [{ key: 'goal', label: 'وضوح الهدف', max: 2 }, { key: 'application', label: 'وجود دليل تطبيق', max: 2 }, { key: 'reflection', label: 'جودة التأمل والتعلم', max: 2 }] });
    const upd = (i: number, p: any) => f.setData('rubric', f.data.rubric.map((r: any, k: number) => (k === i ? { ...r, ...p } : r)));
    return (
        <form onSubmit={(e) => { e.preventDefault(); f.post(ch ? `/admin/competitions/${comp.id}/challenges/${ch.id}` : `/admin/competitions/${comp.id}/challenges`, { preserveScroll: true, onSuccess: onDone }); }} className="space-y-3 rounded-xl bg-ivory p-3">
            <Field label="عنوان التحدي" error={f.errors.title}><Input value={f.data.title} onChange={(e: any) => f.setData('title', e.target.value)} required /></Field>
            <Field label="الوصف"><Textarea rows={2} value={f.data.description} onChange={(e: any) => f.setData('description', e.target.value)} /></Field>
            <Field label="تعليمات التسليم"><Input value={f.data.instructions} onChange={(e: any) => f.setData('instructions', e.target.value)} /></Field>
            <div><p className="mb-1 text-sm font-semibold">معيار التقييم (البنود وسقف درجة كل بند)</p>
                {f.data.rubric.map((r: any, i: number) => (
                    <div key={i} className="mb-1 grid grid-cols-[1fr_2fr_90px_auto] gap-2"><Input dir="ltr" value={r.key} onChange={(e: any) => upd(i, { key: e.target.value })} aria-label="المفتاح" /><Input value={r.label} onChange={(e: any) => upd(i, { label: e.target.value })} aria-label="البند" /><Input type="number" min={1} max={10} value={r.max} onChange={(e: any) => upd(i, { max: +e.target.value })} aria-label="الحد الأقصى" /><button type="button" className="text-danger underline" onClick={() => f.setData('rubric', f.data.rubric.filter((_: any, k: number) => k !== i))}>حذف</button></div>
                ))}
                <Btn variant="soft" className="!py-1" onClick={() => f.setData('rubric', [...f.data.rubric, { key: 'item' + (f.data.rubric.length + 1), label: '', max: 2 }])}>+ بند</Btn>
                <p className="mt-1 text-xs text-stone-600">درجة التحدي = مجموع البنود: {f.data.rubric.reduce((a: number, r: any) => a + (+r.max || 0), 0)}. النقاط للتحدي فقط ولا تغير نتائج الأدوات.</p></div>
            <Btn type="submit" disabled={f.processing}>حفظ التحدي</Btn>
        </form>
    );
}

function Grade({ e }: any) {
    const f = useForm<any>({ rubric: Object.fromEntries((e.rubric || []).map((r: any) => [r.key, e.rubric_scores?.[r.key] ?? 0])), feedback: e.feedback || '', decision: 'approved' });
    return (
        <Card>
            <div className="flex flex-wrap justify-between gap-2"><b>{e.user} — {e.challenge}</b><Badge tone={e.status === 'approved' ? 'ok' : e.status === 'pending' ? 'warn' : 'mute'}>{{ approved: 'معتمدة', pending: 'بانتظار التقييم', needs_changes: 'طُلب تعديلها' }[e.status as string]}{e.score !== null && ` — ${e.score}`}</Badge></div>
            <p className="mt-1 whitespace-pre-line">{e.body}</p>{e.file && <a className="text-primary underline" href={e.file.url}>الدليل: {e.file.name}</a>}
            <form onSubmit={(ev) => { ev.preventDefault(); f.post(`/admin/entries/${e.id}/grade`, { preserveScroll: true }); }} className="mt-3 grid gap-2 md:grid-cols-4">
                {(e.rubric || []).map((r: any) => (
                    <label key={r.key} className="text-sm font-semibold">{r.label} (0–{r.max})<Select value={f.data.rubric[r.key]} onChange={(ev: any) => f.setData('rubric', { ...f.data.rubric, [r.key]: +ev.target.value })}>{Array.from({ length: r.max + 1 }, (_, n) => <option key={n} value={n}>{n}</option>)}</Select></label>
                ))}
                <div className="md:col-span-4"><Textarea rows={2} placeholder="تغذية راجعة (مطلوبة)" value={f.data.feedback} onChange={(ev: any) => f.setData('feedback', ev.target.value)} required /></div>
                <Select value={f.data.decision} onChange={(ev: any) => f.setData('decision', ev.target.value)}><option value="approved">اعتماد ومنح النقاط</option><option value="needs_changes">طلب تعديل</option></Select>
                <div><Btn type="submit" variant="soft" disabled={f.processing}>تسجيل التقييم</Btn></div>
            </form>
        </Card>
    );
}

export default function Competitions({ competitions, queue, ledger, badges, users }: any) {
    const [sel, setSel] = useState<any>(competitions[0]?.id ?? 'new');
    const [chEdit, setChEdit] = useState<any>(null);
    const c = competitions.find((x: any) => x.id === sel);
    const award = useForm<any>({ user_id: users[0]?.id || '', badge_id: badges[0]?.id || '', basis: '' });
    return (
        <>
            <Head title="المسابقات والتحديات" />
            <PageHead title="المسابقات والتحديات" sub="إنشاء ونشر وتحديد مواعيد وتحديات بمعيار تقييم معلن، ثم تقييم التسليمات ومنح النقاط والشارات. سجل النقاط مستقل عن نتائج الأدوات." />
            <div className="mb-4 flex flex-wrap gap-2">{competitions.map((x: any) => <Btn key={x.id} variant={sel === x.id ? 'deep' : 'soft'} onClick={() => setSel(x.id)}>{x.title}</Btn>)}<Btn variant={sel === 'new' ? 'deep' : 'soft'} onClick={() => setSel('new')}>+ مسابقة جديدة</Btn></div>
            <Card className="mb-6"><h2 className="mb-3 font-bold text-deep">{c ? 'بيانات المسابقة' : 'مسابقة جديدة'}</h2><CompForm key={sel} c={c} onDone={() => {}} /></Card>
            {c && (
                <>
                    <h2 className="mb-2 text-xl font-bold text-deep">التحديات</h2>
                    <div className="mb-6 space-y-3">
                        {c.challenges.map((ch: any) => (
                            <Card key={ch.id}><div className="flex flex-wrap justify-between gap-2"><b>{ch.title}</b><span className="text-sm">{ch.points} نقطة · {ch.rubric?.map((r: any) => `${r.label} (0–${r.max})`).join(' · ')}</span></div><p className="text-sm text-stone-700">{ch.description}</p>
                                {chEdit === ch.id ? <div className="mt-2"><ChallengeForm comp={c} ch={ch} onDone={() => setChEdit(null)} /></div> : <button className="mt-1 underline" onClick={() => setChEdit(ch.id)}>تعديل</button>}</Card>
                        ))}
                        {chEdit === 'new' ? <ChallengeForm comp={c} onDone={() => setChEdit(null)} /> : <Btn variant="soft" onClick={() => setChEdit('new')}>+ تحدٍّ جديد</Btn>}
                    </div>
                    <h2 className="mb-2 text-xl font-bold text-deep">لوحة الترتيب (اختيارية)</h2>
                    {c.leaderboard.length ? <ol className="mb-6 list-decimal ps-6">{c.leaderboard.map((r: any) => <li key={r.rank + r.name}>{r.name} — {r.points}</li>)}</ol> : <Empty>لا ترتيب بعد، أو لا موافقين.</Empty>}
                </>
            )}
            <h2 className="mb-2 text-xl font-bold text-deep">التسليمات والتقييم</h2>
            {!queue.length ? <Empty>لا تسليمات.</Empty> : <div className="mb-6 space-y-3">{queue.map((e: any) => <Grade key={e.id} e={e} />)}</div>}
            <div className="grid gap-5 md:grid-cols-2">
                <Card><h2 className="mb-2 font-bold text-deep">آخر قيود النقاط</h2>{ledger.length ? <ul className="space-y-1 text-sm">{ledger.map((l: any, i: number) => <li key={i}>{l.user}: {l.points} — {l.reason} ({l.at})</li>)}</ul> : <p className="text-stone-600">لا قيود.</p>}</Card>
                <Card><h2 className="mb-2 font-bold text-deep">منح شارة على أساس موثق</h2>
                    <form onSubmit={(e) => { e.preventDefault(); award.post('/admin/badges/award', { preserveScroll: true }); }} className="space-y-2">
                        <Select value={award.data.user_id} onChange={(e: any) => award.setData('user_id', e.target.value)}>{users.map((u: any) => <option key={u.id} value={u.id}>{u.name}</option>)}</Select>
                        <Select value={award.data.badge_id} onChange={(e: any) => award.setData('badge_id', e.target.value)}>{badges.map((b: any) => <option key={b.id} value={b.id}>{b.name}</option>)}</Select>
                        <Input placeholder="الأساس الموثق" value={award.data.basis} onChange={(e: any) => award.setData('basis', e.target.value)} required /><Btn type="submit" variant="soft">منح</Btn></form>
                    <p className="mt-2 text-xs text-stone-600">الشارات على التطبيق والتعاون والخدمة والاستمرار والتحسن الموثق؛ لا شارة «أذكى الأعضاء» ولا ترتيب لأنماط الشخصية.</p></Card>
            </div>
        </>
    );
}
