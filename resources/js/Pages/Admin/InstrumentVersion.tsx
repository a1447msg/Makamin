import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Btn, Card, Field, Input, PageHead, Select, Textarea } from '../../components/ui';

const cats: any = { interest: 'استكشاف اهتمامات', club_needs: 'احتياج النادي', performance: 'ملاحظة أداء', local: 'محلية أخرى', external: 'نتيجة خارجية' };

export default function InstrumentVersion({ instrument, version, editable, locked_reason, can_approve, demo }: any) {
    const meta = useForm<any>({ name: instrument.name, description: instrument.description || '', audience: instrument.audience || '', source_note: instrument.source_note || '', rights_note: instrument.rights_note || '', category: instrument.category });
    const [dims, setDims] = useState<any[]>(version.dimensions);
    const [mode, setMode] = useState(version.scoring_key.mode || 'likert');
    const [scaleMax, setScaleMax] = useState<number>(version.scoring_key.scale_max || 5);
    const [rules, setRules] = useState<any>({ result_mode: 'mean', require_complete: true, shuffle: false, retake: { allowed: false }, ...version.rules });
    const [config, setConfig] = useState<any>({ instructions: '', result_note: '', calc_note: '', reflections: [], ...version.config });
    const [scale, setScale] = useState<any[]>(version.items[0]?.options || [1, 2, 3, 4, 5].map((n) => ({ key: String(n), label: '' })));
    const [items, setItems] = useState<any[]>(version.items.map((i: any) => ({ code: i.code || '', text: i.text, dimension: i.dimension || '', reverse: !!i.reverse })));
    const [busy, setBusy] = useState(false);
    const ro = !editable;
    const move = (i: number, d: number) => { const a = [...items]; const j = i + d; if (j < 0 || j >= a.length) return; [a[i], a[j]] = [a[j], a[i]]; setItems(a); };
    const save = () => {
        setBusy(true);
        router.post(`/admin/instrument-versions/${version.id}`, {
            dimensions: dims, scoring_key: { mode, scale_max: mode === 'likert' ? scaleMax : null }, rules, config,
            items: items.map((it, n) => ({ position: n + 1, code: it.code || null, text: it.text, dimension: it.dimension || null, reverse: it.reverse, options: scale })),
        }, { preserveScroll: true, onFinish: () => setBusy(false) });
    };
    const d = (k: string) => (e: any) => setConfig({ ...config, [k]: e.target.value });
    return (
        <>
            <Head title={instrument.name} />
            <PageHead title={`${instrument.name} — الإصدار ${version.version}`} sub={`الحالة: ${version.status}${version.approved ? ' — معتمد من مسؤول المنهجية' : ''}`}
                actions={<><Btn href={`/admin/instrument-versions/${version.id}/preview`} variant="soft">معاينة</Btn>{editable && <Btn onClick={save} disabled={busy}>حفظ النسخة</Btn>}{can_approve && <Btn variant="soft" onClick={() => router.post(`/admin/instrument-versions/${version.id}/approve`)}>اعتماد منهجي</Btn>}<Btn variant="deep" onClick={() => confirm('نشر هذه النسخة وجعلها الحالية؟') && router.post(`/admin/instrument-versions/${version.id}/publish`)}>نشر</Btn><Btn href="/admin/instruments" variant="soft">الأدوات</Btn></>} />
            {!editable && <Alert tone="warn" className="mb-4">{locked_reason || 'هذه النسخة غير قابلة للتعديل (منشورة).'} <button className="font-bold underline" onClick={() => router.post(`/admin/instruments/${instrument.id}/new-version`)}>أنشئ نسخة جديدة للتعديل</button></Alert>}
            {version.is_synthetic && <Alert tone="warn" className="mb-4">نموذج تصحيح مصطنع للعرض فقط {demo ? '' : '(لن يُنشر خارج بيئة العرض)'}.</Alert>}

            <Card className="mb-5"><h2 className="mb-3 font-bold text-deep">1) بيانات الأداة</h2>
                <form onSubmit={(e) => { e.preventDefault(); meta.post(`/admin/instruments/${instrument.id}/update`, { preserveScroll: true }); }} className="grid gap-3 md:grid-cols-2">
                    <Field label="الاسم الظاهر"><Input value={meta.data.name} onChange={(e: any) => meta.setData('name', e.target.value)} /></Field>
                    <Field label="الفئة"><Select value={meta.data.category} onChange={(e: any) => meta.setData('category', e.target.value)}>{Object.entries(cats).map(([k, l]: any) => <option key={k} value={k}>{l}</option>)}</Select></Field>
                    <div className="md:col-span-2"><Field label="الوصف الظاهر للمستخدم"><Textarea rows={2} value={meta.data.description} onChange={(e: any) => meta.setData('description', e.target.value)} /></Field></div>
                    <Field label="الجمهور"><Input value={meta.data.audience} onChange={(e: any) => meta.setData('audience', e.target.value)} /></Field>
                    <Field label="المصدر وحدود الاستخدام"><Input value={meta.data.source_note} onChange={(e: any) => meta.setData('source_note', e.target.value)} /></Field>
                    <div className="md:col-span-2"><Btn type="submit" variant="soft" disabled={meta.processing}>حفظ البيانات</Btn></div>
                </form></Card>

            <fieldset disabled={ro} className={ro ? 'opacity-90' : ''}>
                <Card className="mb-5"><h2 className="mb-3 font-bold text-deep">2) التعليمات والنتيجة</h2>
                    <div className="grid gap-3">
                        <Field label="تعليمات الإجابة"><Textarea rows={2} value={config.instructions} onChange={d('instructions')} /></Field>
                        <Field label="عبارة النتيجة (تظهر مع القراءة)"><Textarea rows={2} value={config.result_note} onChange={d('result_note')} /></Field>
                        <Field label="شرح طريقة الحساب للمستخدم"><Textarea rows={2} value={config.calc_note} onChange={d('calc_note')} /></Field>
                        <div><p className="mb-1 text-sm font-semibold">أسئلة التأمل بعد النتيجة</p>
                            {(config.reflections || []).map((r: any, i: number) => <div key={i} className="mb-1 grid grid-cols-[120px_1fr_auto] gap-2"><Input dir="ltr" value={r.key} onChange={(e: any) => setConfig({ ...config, reflections: config.reflections.map((x: any, k: number) => (k === i ? { ...x, key: e.target.value } : x)) })} /><Input value={r.text} onChange={(e: any) => setConfig({ ...config, reflections: config.reflections.map((x: any, k: number) => (k === i ? { ...x, text: e.target.value } : x)) })} /><button type="button" className="text-danger underline" onClick={() => setConfig({ ...config, reflections: config.reflections.filter((_: any, k: number) => k !== i) })}>حذف</button></div>)}
                            <Btn variant="soft" className="!py-1" onClick={() => setConfig({ ...config, reflections: [...(config.reflections || []), { key: 'q' + ((config.reflections || []).length + 1), text: '' }] })}>+ سؤال تأمل</Btn></div>
                    </div></Card>

                <Card className="mb-5"><h2 className="mb-3 font-bold text-deep">3) طريقة الحساب</h2>
                    <div className="grid gap-3 md:grid-cols-3">
                        <Field label="نوع الحساب"><Select value={mode} onChange={(e: any) => setMode(e.target.value)}><option value="likert">سلّم درجات (مجموع/متوسط لكل مجال)</option><option value="choice">اختيار مفاضلة (متقدم: عبر JSON)</option></Select></Field>
                        <Field label="أعلى درجة في السلّم"><Input type="number" min={1} max={10} value={scaleMax} onChange={(e: any) => setScaleMax(+e.target.value)} /></Field>
                        <Field label="طريقة عرض النتيجة"><Select value={rules.result_mode} onChange={(e: any) => setRules({ ...rules, result_mode: e.target.value })}><option value="mean">متوسط لكل مجال</option><option value="sum">مجموع لكل مجال</option><option value="rank">ترتيب وأبرز ميل</option><option value="none">بلا رقم (بطاقة ملاحظة)</option></Select></Field>
                        <label className="flex items-center gap-2"><input type="checkbox" className="size-4 accent-[#0C8B72]" checked={!!rules.require_complete} onChange={(e) => setRules({ ...rules, require_complete: e.target.checked })} />يُطلب إكمال كل البنود (لا يُحتسب الناقص صفرًا)</label>
                        <label className="flex items-center gap-2"><input type="checkbox" className="size-4 accent-[#0C8B72]" checked={!!rules.shuffle} onChange={(e) => setRules({ ...rules, shuffle: e.target.checked })} />عرض البنود بترتيب مخلوط محفوظ مع المحاولة</label>
                        <label className="flex items-center gap-2"><input type="checkbox" className="size-4 accent-[#0C8B72]" checked={!!rules.retake?.allowed} onChange={(e) => setRules({ ...rules, retake: { ...rules.retake, allowed: e.target.checked } })} />السماح بالإعادة</label>
                        {rules.retake?.allowed && <><Field label="مهلة الانتظار (أيام)"><Input type="number" min={0} value={rules.retake.cooldown_days ?? ''} onChange={(e: any) => setRules({ ...rules, retake: { ...rules.retake, cooldown_days: +e.target.value } })} /></Field><Field label="أقصى محاولات"><Input type="number" min={1} value={rules.retake.max_attempts ?? ''} onChange={(e: any) => setRules({ ...rules, retake: { ...rules.retake, max_attempts: +e.target.value } })} /></Field></>}
                    </div>
                    <div className="mt-4"><p className="mb-1 text-sm font-semibold">المجالات/المحاور</p>
                        {dims.map((x, i) => <div key={i} className="mb-1 grid grid-cols-[140px_1fr_auto] gap-2"><Input dir="ltr" value={x.key} onChange={(e: any) => setDims(dims.map((y, k) => (k === i ? { ...y, key: e.target.value } : y)))} /><Input value={x.label} onChange={(e: any) => setDims(dims.map((y, k) => (k === i ? { ...y, label: e.target.value } : y)))} /><button type="button" className="text-danger underline" onClick={() => setDims(dims.filter((_, k) => k !== i))}>حذف</button></div>)}
                        <Btn variant="soft" className="!py-1" onClick={() => setDims([...dims, { key: 'dim' + (dims.length + 1), label: '' }])}>+ مجال</Btn></div>
                    <div className="mt-4"><p className="mb-1 text-sm font-semibold">تسميات سلّم الإجابة (تُطبّق على كل البنود)</p>
                        {scale.map((x, i) => <div key={i} className="mb-1 grid grid-cols-[80px_1fr_auto] gap-2"><Input dir="ltr" value={x.key} onChange={(e: any) => setScale(scale.map((y, k) => (k === i ? { ...y, key: e.target.value } : y)))} /><Input value={x.label} onChange={(e: any) => setScale(scale.map((y, k) => (k === i ? { ...y, label: e.target.value } : y)))} /><button type="button" className="text-danger underline" onClick={() => setScale(scale.filter((_, k) => k !== i))}>حذف</button></div>)}
                        <Btn variant="soft" className="!py-1" onClick={() => setScale([...scale, { key: String(scale.length + 1), label: '' }])}>+ خيار</Btn></div>
                </Card>

                <Card className="mb-5"><h2 className="mb-3 font-bold text-deep">4) البنود ({items.length})</h2>
                    <div className="space-y-2">{items.map((it, i) => (
                        <div key={i} className="grid items-center gap-2 rounded-xl bg-ivory p-2 md:grid-cols-[28px_70px_1fr_190px_80px_auto]">
                            <span className="text-center font-bold text-stone-500">{i + 1}</span>
                            <Input dir="ltr" placeholder="رمز" value={it.code} onChange={(e: any) => setItems(items.map((y, k) => (k === i ? { ...y, code: e.target.value } : y)))} aria-label="رمز البند" />
                            <Input placeholder="نص البند" value={it.text} onChange={(e: any) => setItems(items.map((y, k) => (k === i ? { ...y, text: e.target.value } : y)))} aria-label="نص البند" />
                            <Select value={it.dimension} onChange={(e: any) => setItems(items.map((y, k) => (k === i ? { ...y, dimension: e.target.value } : y)))}><option value="">— مجال —</option>{dims.map((x) => <option key={x.key} value={x.key}>{x.label || x.key}</option>)}</Select>
                            <label className="flex items-center gap-1 text-sm"><input type="checkbox" className="size-4 accent-[#0C8B72]" checked={it.reverse} onChange={(e) => setItems(items.map((y, k) => (k === i ? { ...y, reverse: e.target.checked } : y)))} />معكوس</label>
                            <span className="whitespace-nowrap"><button type="button" className="px-1 underline" onClick={() => move(i, -1)}>↑</button><button type="button" className="px-1 underline" onClick={() => move(i, 1)}>↓</button><button type="button" className="px-1 text-danger underline" onClick={() => setItems(items.filter((_, k) => k !== i))}>حذف</button></span>
                        </div>
                    ))}</div>
                    <Btn className="mt-3" variant="soft" onClick={() => setItems([...items, { code: '', text: '', dimension: dims[0]?.key || '', reverse: false }])}>+ بند</Btn>
                    <p className="mt-2 text-xs text-stone-600">الرمز والمجال لا يظهران للمستفيد، ومفتاح التصحيح يبقى على الخادم ويُحفظ نسخة منه مع كل محاولة.</p>
                </Card>
            </fieldset>
        </>
    );
}
