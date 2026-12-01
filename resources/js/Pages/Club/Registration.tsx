import { Head, router, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Field, Input, PageHead, Progress, Select, Textarea } from '../../components/ui';

export default function Registration({ reg, progress, summary, mentors, assigned, requirements }: any) {
    const d = useForm({ decision: 'accept', reason: '' });
    const m = useForm({ mentor_id: mentors[0]?.id || '' });
    const ex = useForm({ requirement_id: '', reason: '' });
    return (
        <>
            <Head title={reg.name} />
            <PageHead title={reg.name} sub={`${reg.track} — ${reg.cohort || ''}`} actions={<><Badge>{reg.status_label}</Badge><Btn href="/club/registrations" variant="soft">عودة</Btn></>} />
            <Alert tone="info" className="mb-4">{summary.note}</Alert>
            <div className="grid gap-5 lg:grid-cols-2">
                <Card><h2 className="mb-2 font-bold text-deep">بيانات التسجيل</h2>
                    <dl className="space-y-1 text-sm">{Object.entries(reg.data || {}).map(([k, v]: any) => <div key={k}><dt className="inline font-semibold">{k}: </dt><dd className="inline">{Array.isArray(v) ? v.join('، ') : String(v)}</dd></div>)}</dl></Card>
                {['pending_review', 'needs_completion'].includes(reg.status) && (
                    <Card><h2 className="mb-2 font-bold text-deep">البت في الالتحاق (وفق قواعد واضحة)</h2>
                        <form onSubmit={(e) => { e.preventDefault(); d.post(`/club/registrations/${reg.id}/decide`); }} className="space-y-3">
                            <Field label="القرار"><Select value={d.data.decision} onChange={(e: any) => d.setData('decision', e.target.value)}><option value="accept">قبول</option><option value="needs_completion">يحتاج استكمالًا</option><option value="reject">إغلاق التسجيل</option></Select></Field>
                            {d.data.decision !== 'accept' && <Field label="السبب (يظهر للمستفيد)" error={d.errors.reason}><Textarea rows={3} value={d.data.reason} onChange={(e: any) => d.setData('reason', e.target.value)} /></Field>}
                            <Btn type="submit">تسجيل القرار</Btn>
                        </form></Card>
                )}
                <Card><h2 className="mb-2 font-bold text-deep">إسناد مرشد</h2>
                    <form onSubmit={(e) => { e.preventDefault(); m.post(`/club/registrations/${reg.id}/mentor`); }} className="space-y-3">
                        <Select value={m.data.mentor_id} onChange={(e: any) => m.setData('mentor_id', e.target.value)}>{mentors.map((x: any) => <option key={x.id} value={x.id}>{x.name}{assigned.includes(x.id) ? ' ✓' : ''}</option>)}</Select><Btn type="submit">إسناد</Btn>
                    </form></Card>
            </div>
            {progress && (
                <Card className="mt-5"><h2 className="mb-2 font-bold text-deep">التقدم ({progress.percent}%)</h2><Progress value={progress.percent} />
                    <ul className="mt-3 space-y-2">{progress.stages.map((s: any) => <li key={s.id}><b>{s.name}</b> — {s.complete ? 'مكتملة' : s.unlocked ? 'مفتوحة' : 'مقفلة'}<ul className="ms-5 list-disc text-sm">{s.requirements.map((r: any) => <li key={r.id}>{r.title}: {r.done ? '✓' : r.exempt ? 'معفى' : '—'}</li>)}</ul></li>)}</ul>
                    {requirements.length > 0 && (
                        <form onSubmit={(e) => { e.preventDefault(); ex.post(`/club/registrations/${reg.id}/exempt`, { onSuccess: () => ex.reset() }); }} className="mt-4 grid gap-3 border-t border-line pt-4 md:grid-cols-3">
                            <Field label="إعفاء من متطلب"><Select value={ex.data.requirement_id} onChange={(e: any) => ex.setData('requirement_id', e.target.value)} required><option value="">—</option>{requirements.map((r: any) => <option key={r.id} value={r.id}>{r.stage}: {r.title}</option>)}</Select></Field>
                            <Field label="سبب الإعفاء (يُسجل)" error={ex.errors.reason}><Input value={ex.data.reason} onChange={(e: any) => ex.setData('reason', e.target.value)} required /></Field>
                            <div className="flex items-end"><Btn type="submit" variant="soft">تسجيل الإعفاء</Btn></div>
                        </form>
                    )}
                </Card>
            )}
        </>
    );
}
