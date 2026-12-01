import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Btn, Card, Field, Input, PageHead, Select, Textarea } from '../../components/ui';

export default function TrackEditor({ track, draft, errors_now, types, impact }: any) {
    const page: any = usePage().props;
    const keyOf = (id: number) => draft.stages.find((s: any) => s.id === id)?.key;
    const [stages, setStages] = useState<any[]>(draft.stages.map((s: any) => ({ ...s, prerequisite_keys: s.prerequisites.map(keyOf).filter(Boolean) })));
    const [config, setConfig] = useState(JSON.stringify(draft.config || {}, null, 2));
    const errs = page.flash?.schema_errors || page.schema_errors || errors_now;
    const upd = (i: number, patch: any) => setStages(stages.map((s, j) => (j === i ? { ...s, ...patch } : s)));
    const updReq = (i: number, k: number, patch: any) => upd(i, { requirements: stages[i].requirements.map((r: any, m: number) => (m === k ? { ...r, ...patch } : r)) });
    const payload = () => { let c = {}; try { c = JSON.parse(config || '{}'); } catch { /* يُرفض لاحقًا */ } return { config: c, stages: stages.map((s) => ({ key: s.key, name: s.name, description: s.description, due_days: s.due_days || null, prerequisite_keys: s.prerequisite_keys, requirements: s.requirements.map((r: any) => ({ type: r.type, ref_key: r.ref_key || null, title: r.title, required: !!r.required, params: r.params || null })) })) }; };
    return (
        <>
            <Head title={track.name} />
            <PageHead title={`محرر المسار: ${track.name}`} sub={`المسودة رقم ${draft.version} — المنشور: ${track.current_version ?? '—'}`} actions={<><Btn onClick={() => router.post(`/admin/track-versions/${draft.id}/stages`, payload(), { preserveScroll: true })}>حفظ المسودة</Btn><Btn variant="deep" onClick={() => confirm('نشر هذه النسخة؟') && router.post(`/admin/track-versions/${draft.id}/publish`, {}, { preserveScroll: true })}>نشر</Btn><Btn variant="soft" href="/admin/tracks">المسارات</Btn></>} />
            {errs?.length > 0 && <Alert tone="danger" className="mb-4"><b>تعارضات:</b><ul className="list-disc ps-6">{errs.map((e: string) => <li key={e}>{e}</li>)}</ul></Alert>}
            {impact && <Alert tone="info" className="mb-4">أثر الترحيل بعد النشر: {impact.registrations} تسجيلًا قائمًا على نسخ أقدم؛ يُحفظ {impact.completions_kept} إنجازًا ولا يُنقل {impact.completions_not_carried}. <button className="font-bold underline" onClick={() => confirm('ترحيل التسجيلات القائمة إلى النسخة المنشورة؟ راجع الأثر أولًا.') && router.post(`/admin/track-versions/${track.current_version_id ?? draft.id}/migrate`, { confirm: true })}>ترحيل إلى المنشورة</button></Alert>}
            <Card className="mb-4"><Field label="إعدادات تشغيلية (JSON) — المدد أولية قابلة للتعديل وليست قواعد علمية"><Textarea rows={3} dir="ltr" className="font-mono text-sm" value={config} onChange={(e: any) => setConfig(e.target.value)} /></Field></Card>
            <div className="space-y-4">{stages.map((s, i) => (
                <Card key={i}>
                    <div className="grid gap-3 md:grid-cols-4">
                        <label className="text-sm font-semibold">المفتاح<Input dir="ltr" value={s.key} onChange={(e: any) => upd(i, { key: e.target.value })} /></label>
                        <label className="text-sm font-semibold md:col-span-2">اسم المرحلة<Input value={s.name} onChange={(e: any) => upd(i, { name: e.target.value })} /></label>
                        <label className="text-sm font-semibold">الموعد المقترح (أيام من البداية)<Input type="number" value={s.due_days ?? ''} onChange={(e: any) => upd(i, { due_days: e.target.value })} /></label>
                        <div className="md:col-span-4"><span className="text-sm font-semibold">تُفتح بعد إكمال:</span> <span className="inline-flex flex-wrap gap-3">{stages.filter((_, j) => j !== i).map((o) => <label key={o.key} className="flex items-center gap-1 text-sm"><input type="checkbox" className="size-4 accent-[#0C8B72]" checked={s.prerequisite_keys.includes(o.key)} onChange={(e) => upd(i, { prerequisite_keys: e.target.checked ? [...s.prerequisite_keys, o.key] : s.prerequisite_keys.filter((x: string) => x !== o.key) })} />{o.name}</label>)}</span></div>
                    </div>
                    <ul className="mt-3 space-y-2">{s.requirements.map((r: any, k: number) => (
                        <li key={k} className="grid gap-2 rounded-xl bg-ivory p-2 md:grid-cols-[1fr_1fr_2fr_auto_auto]">
                            <Select value={r.type} onChange={(e: any) => updReq(i, k, { type: e.target.value })}>{types.map((t: string) => <option key={t}>{t}</option>)}</Select>
                            <Input dir="ltr" placeholder="المفتاح المرجعي (وحدة/اختبار/مهمة/أداة)" value={r.ref_key || ''} onChange={(e: any) => updReq(i, k, { ref_key: e.target.value })} />
                            <Input placeholder="عنوان المتطلب" value={r.title} onChange={(e: any) => updReq(i, k, { title: e.target.value })} />
                            <label className="flex items-center gap-1 text-sm"><input type="checkbox" className="size-4 accent-[#0C8B72]" checked={!!r.required} onChange={(e) => updReq(i, k, { required: e.target.checked })} />إلزامي</label>
                            <button className="text-danger underline" onClick={() => upd(i, { requirements: s.requirements.filter((_: any, m: number) => m !== k) })}>حذف</button>
                        </li>
                    ))}</ul>
                    <div className="mt-2 flex gap-2"><Btn variant="soft" className="!py-1" onClick={() => upd(i, { requirements: [...s.requirements, { type: 'lesson', ref_key: '', title: 'متطلب جديد', required: true }] })}>+ متطلب</Btn><Btn variant="ghost" className="!py-1" onClick={() => setStages(stages.filter((_, j) => j !== i))}>حذف المرحلة</Btn></div>
                </Card>
            ))}</div>
            <Btn className="mt-4" variant="soft" onClick={() => setStages([...stages, { key: 'stage' + (stages.length + 1), name: 'مرحلة جديدة', description: '', due_days: '', prerequisite_keys: [], requirements: [{ type: 'lesson', ref_key: '', title: 'متطلب جديد', required: true }] }])}>+ مرحلة</Btn>
        </>
    );
}
