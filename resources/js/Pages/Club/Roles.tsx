import axios from 'axios';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Btn, Card, Field, Input, PageHead, Select, Textarea } from '../../components/ui';

export default function Roles({ club, cards, trials, people, club_states, club_state }: any) {
    const [ev, setEv] = useState<any>(null);
    const f = useForm<any>({ registration_id: people[0]?.registration_id || '', role_card_id: cards[0]?.id || '', supervisor_id: '', starts_on: '', ends_on: '', success_criteria: '', decision_reason: '' });
    const st = useForm<any>({ states: club_state });
    const evaluate = async () => { const r = await axios.post('/club/roles/readiness', { registration_id: f.data.registration_id, role_card_id: f.data.role_card_id }); setEv(r.data); };
    const tone = (l: string) => (l === 'مناسب للتجربة' ? 'ok' : l === 'يحتاج دليلًا إضافيًا' ? 'warn' : 'danger');
    return (
        <>
            <Head title="مختبر الأدوار" />
            <PageHead title="مختبر الأدوار" sub="تُبنى بطاقة المهمة قبل ترشيح الشخص. حالة الجاهزية وصفية وليست نسبة توافق، والقرار النهائي بشري." />
            <Alert tone="gold" className="mb-5">لا يعيّن الذكاء الاصطناعي قائدًا ولا يصدر رفضًا نهائيًا. إتمام الرحلة لا يساوي تعيينًا.</Alert>
            <Card className="mb-6"><h2 className="mb-2 font-bold text-deep">تحليل حالة النادي (قد تجتمع الحالات)</h2>
                <form onSubmit={(e) => { e.preventDefault(); st.post('/club/state'); }} className="flex flex-wrap items-center gap-4">{club_states.map((s: string) => <label key={s} className="flex items-center gap-2"><input type="checkbox" className="size-4 accent-[#0C8B72]" checked={st.data.states.includes(s)} onChange={(e) => st.setData('states', e.target.checked ? [...st.data.states, s] : st.data.states.filter((x: string) => x !== s))} />{s}</label>)}<Btn type="submit" variant="soft">حفظ</Btn></form>
                <p className="mt-2 text-sm text-stone-600">قد يكون الحل توزيع المسؤوليات على فريق بدل البحث عن شخص يؤدي كل شيء.</p></Card>
            <h2 className="mb-3 text-xl font-bold text-deep">بطاقات الأدوار (18)</h2>
            <div className="mb-8 grid gap-3 md:grid-cols-2 lg:grid-cols-3">{cards.map((c: any) => (
                <Card key={c.id}><div className="flex justify-between gap-2"><h3 className="font-bold text-deep">{c.position}. {c.name}</h3><Badge tone={c.covered ? 'ok' : 'mute'}>{c.covered ? 'مغطّى' : 'غير مغطّى'}</Badge></div><p className="mt-1 text-sm text-stone-700">{c.guidance}</p></Card>
            ))}</div>
            <Card className="mb-8"><h2 className="mb-3 text-lg font-bold text-deep">ترشيح وتجربة دور</h2>
                <div className="grid gap-4 md:grid-cols-2">
                    <Field label="الشخص"><Select value={f.data.registration_id} onChange={(e: any) => { f.setData('registration_id', e.target.value); setEv(null); }}>{people.map((p: any) => <option key={p.registration_id} value={p.registration_id}>{p.name}</option>)}</Select></Field>
                    <Field label="الدور"><Select value={f.data.role_card_id} onChange={(e: any) => { f.setData('role_card_id', e.target.value); setEv(null); }}>{cards.map((c: any) => <option key={c.id} value={c.id}>{c.name}</option>)}</Select></Field>
                </div>
                <Btn variant="soft" className="mt-3" onClick={evaluate}>عرض ملف الترشيح</Btn>
                {ev && (
                    <div className="mt-4 rounded-xl bg-ivory p-4">
                        <p className="mb-2"><Badge tone={tone(ev.label)}>{ev.label}</Badge></p>
                        <ul className="list-disc ps-6">{ev.reasons.map((r: string) => <li key={r}>{r}</li>)}</ul>
                        <dl className="mt-3 grid gap-2 text-sm md:grid-cols-2">
                            <div><dt className="font-semibold">نتيجة معروفة المصدر</dt><dd>{ev.factors.result_source_known ? 'نعم' : 'لا'}</dd></div>
                            <div><dt className="font-semibold">شواهد مؤيدة</dt><dd>{ev.factors.supporting_evidence} (من {ev.factors.evidence_kinds.length} أنواع) · ملاحظات: {ev.factors.observations}</dd></div>
                            <div><dt className="font-semibold">مهام مثبتة</dt><dd>{ev.factors.proven_tasks.join('، ') || '—'}</dd></div>
                            <div><dt className="font-semibold">التفرغ</dt><dd>{ev.factors.availability || 'غير مسجل'}</dd></div>
                            <div className="md:col-span-2"><dt className="font-semibold">أدلة مخالفة</dt><dd>{ev.factors.contradicting_evidence.length ? ev.factors.contradicting_evidence.map((x: any) => x.title).join('، ') : 'لا توجد'}</dd></div>
                            <div className="md:col-span-2"><dt className="font-semibold">متطلبات غير مكتملة</dt><dd>{ev.factors.incomplete_requirements.join('، ') || 'لا توجد'}</dd></div>
                        </dl>
                        <p className="mt-2 text-xs text-stone-600">{ev.note}</p>
                    </div>
                )}
                <form onSubmit={(e) => { e.preventDefault(); f.post('/club/roles/trials', { preserveScroll: true }); }} className="mt-4 grid gap-4 md:grid-cols-2">
                    <Field label="بداية التجربة" error={f.errors.starts_on}><Input type="date" value={f.data.starts_on} onChange={(e: any) => f.setData('starts_on', e.target.value)} required /></Field>
                    <Field label="نهاية التجربة" error={f.errors.ends_on}><Input type="date" value={f.data.ends_on} onChange={(e: any) => f.setData('ends_on', e.target.value)} required /></Field>
                    <div className="md:col-span-2"><Field label="معيار النجاح" error={f.errors.success_criteria}><Input value={f.data.success_criteria} onChange={(e: any) => f.setData('success_criteria', e.target.value)} required /></Field></div>
                    <div className="md:col-span-2"><Field label="قرار المخول وسببه (يُسجل)" error={f.errors.decision_reason}><Textarea rows={3} value={f.data.decision_reason} onChange={(e: any) => f.setData('decision_reason', e.target.value)} required /></Field></div>
                    <div className="md:col-span-2"><Btn type="submit" disabled={f.processing}>اقتراح التجربة (تبدأ بموافقة صاحبها)</Btn></div>
                </form>
            </Card>
            <h2 className="mb-3 text-xl font-bold text-deep">التجارب</h2>
            <div className="space-y-3">{trials.map((t: any) => <TrialRow key={t.id} t={t} />)}</div>
        </>
    );
}
function TrialRow({ t }: any) {
    return (
        <Card><div className="flex flex-wrap items-center justify-between gap-2"><b>{t.person} — {t.role}</b><Badge>{t.status}</Badge></div><p className="text-sm text-stone-600">{t.starts_on} → {t.ends_on} · {t.label}</p>
            <ul className="mt-2 space-y-2">{t.followups.map((f: any) => <FollowupRow key={f.id} f={f} />)}</ul>
            {t.status === 'in_progress' && <div className="mt-3 flex flex-wrap gap-2">{[['confirmed', 'تثبيت الدور'], ['adjusted', 'تعديل الدور'], ['try_alternative', 'تجربة بديل']].map(([v, l]) => <Btn key={v} variant="ghost" className="!py-1" onClick={() => router.post(`/club/roles/trials/${t.id}/close`, { outcome: v })}>{l}</Btn>)}</div>}
        </Card>
    );
}
function FollowupRow({ f }: any) {
    const g = useForm<any>({ notes: '', criteria_met: true, satisfaction: 4 });
    if (f.completed_at) return <li className="text-sm">متابعة {f.day} يومًا: مكتملة {f.criteria_met ? '(تحقق المعيار)' : '(لم يتحقق)'}</li>;
    return (
        <li className="rounded-xl bg-ivory p-3"><b>متابعة {f.day} يومًا</b> (الاستحقاق {f.due_on?.slice(0, 10)})
            <form onSubmit={(e) => { e.preventDefault(); g.post(`/club/roles/followups/${f.id}`, { preserveScroll: true }); }} className="mt-2 grid gap-2 md:grid-cols-4">
                <div className="md:col-span-2"><Input placeholder="ملاحظات" value={g.data.notes} onChange={(e: any) => g.setData('notes', e.target.value)} required /></div>
                <Select value={String(g.data.criteria_met)} onChange={(e: any) => g.setData('criteria_met', e.target.value === 'true')}><option value="true">تحقق المعيار</option><option value="false">لم يتحقق</option></Select>
                <Select value={g.data.satisfaction} onChange={(e: any) => g.setData('satisfaction', +e.target.value)}>{[1, 2, 3, 4, 5].map((n) => <option key={n} value={n}>رضا {n}</option>)}</Select>
                <Btn type="submit" variant="soft" className="!py-1">تسجيل</Btn>
            </form></li>
    );
}
