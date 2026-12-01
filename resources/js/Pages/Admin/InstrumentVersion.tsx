import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Badge, Btn, Card, Field, Input, PageHead, Textarea } from '../../components/ui';

const j = (v: any) => JSON.stringify(v ?? {}, null, 2);
const optsToText = (o: any[] = []) => o.map((x) => `${x.key}|${x.label}`).join('\n');
const textToOpts = (t: string) => t.split('\n').map((l) => l.trim()).filter(Boolean).map((l) => { const [k, ...r] = l.split('|'); return { key: k.trim(), label: (r.join('|') || k).trim() }; });

export default function InstrumentVersion({ instrument, version, can_approve, demo }: any) {
    const [dims, setDims] = useState(j(version.dimensions || []));
    const [key, setKey] = useState(j(version.scoring_key));
    const [rules, setRules] = useState(j(version.rules));
    const [synthetic, setSynthetic] = useState(!!version.is_synthetic);
    const [items, setItems] = useState<any[]>(version.items);
    const upd = (i: number, p: any) => setItems(items.map((x, k) => (k === i ? { ...x, ...p } : x)));
    const save = () => { try { router.post(`/admin/instrument-versions/${version.id}`, { dimensions: JSON.parse(dims), scoring_key: JSON.parse(key), rules: JSON.parse(rules), is_synthetic: synthetic, items }, { preserveScroll: true }); } catch { alert('أحد حقول JSON غير صالح'); } };
    return (
        <>
            <Head title={instrument.name} />
            <PageHead title={`${instrument.name} — الإصدار ${version.version}`} sub={`الحالة: ${version.status}${version.approved ? ' — معتمد من مسؤول المنهجية' : ''}`} actions={<><Btn onClick={save}>حفظ</Btn>{can_approve && <Btn variant="soft" onClick={() => router.post(`/admin/instrument-versions/${version.id}/approve`)}>اعتماد منهجي</Btn>}<Btn variant="deep" onClick={() => router.post(`/admin/instrument-versions/${version.id}/publish`)}>نشر</Btn><Btn variant="soft" href="/admin/instruments">الأدوات</Btn></>} />
            {version.is_synthetic && <Alert tone="warn" className="mb-4">نموذج تصحيح مصطنع لاختبار النظام في بيئة العرض فقط {demo ? '(بيئة العرض مفعّلة)' : '(لن يُنشر: ليست بيئة عرض)'}.</Alert>}
            <Alert tone="gold" className="mb-4">مفتاح التصحيح يُحفظ على الخادم ولا يُرسل للمتصفح عند تشغيل المحاولات، وتحفظ نسخة منه مع كل محاولة. تعديل النسخة يلغي اعتمادها السابق.</Alert>
            <div className="grid gap-4 lg:grid-cols-3">
                <Field label="الأبعاد JSON [{key,label}]"><Textarea rows={8} dir="ltr" className="font-mono text-sm" value={dims} onChange={(e: any) => setDims(e.target.value)} /></Field>
                <Field label="مفتاح التصحيح JSON (mode: choice | likert، الأوزان، السلم)"><Textarea rows={8} dir="ltr" className="font-mono text-sm" value={key} onChange={(e: any) => setKey(e.target.value)} /></Field>
                <Field label="القواعد JSON (النقص، التعادل، الإعادة، التفسير)"><Textarea rows={8} dir="ltr" className="font-mono text-sm" value={rules} onChange={(e: any) => setRules(e.target.value)} /></Field>
            </div>
            <label className="my-4 flex items-center gap-2"><input type="checkbox" className="size-4 accent-[#0C8B72]" checked={synthetic} onChange={(e) => setSynthetic(e.target.checked)} />تصحيح مصطنع (للعرض فقط)</label>
            <h2 className="mb-2 text-lg font-bold text-deep">البنود ({items.length})</h2>
            <div className="space-y-3">{items.map((it, i) => (
                <Card key={i}><div className="grid gap-2 md:grid-cols-[80px_3fr_1fr_auto]">
                    <Input type="number" value={it.position} onChange={(e: any) => upd(i, { position: +e.target.value })} aria-label="الترتيب" />
                    <Input value={it.text} onChange={(e: any) => upd(i, { text: e.target.value })} aria-label="نص البند" />
                    <Input dir="ltr" placeholder="البعد (likert)" value={it.dimension || ''} onChange={(e: any) => upd(i, { dimension: e.target.value || null })} />
                    <label className="flex items-center gap-1 text-sm"><input type="checkbox" className="size-4 accent-[#0C8B72]" checked={!!it.reverse} onChange={(e) => upd(i, { reverse: e.target.checked })} />معكوس</label>
                    <div className="md:col-span-3"><Textarea rows={3} dir="ltr" placeholder="خيارات (سطر: مفتاح|نص)" value={optsToText(it.options)} onChange={(e: any) => upd(i, { options: textToOpts(e.target.value) })} /></div>
                    <button className="text-danger underline" onClick={() => setItems(items.filter((_, k) => k !== i))}>حذف</button></div></Card>
            ))}</div>
            <Btn className="mt-3" variant="soft" onClick={() => setItems([...items, { position: items.length + 1, text: '', dimension: null, reverse: false, options: [{ key: 'o1', label: '' }, { key: 'o2', label: '' }] }])}>+ بند</Btn>
        </>
    );
}
