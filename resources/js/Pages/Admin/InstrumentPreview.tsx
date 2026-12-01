import axios from 'axios';
import { Head } from '@inertiajs/react';
import { useState } from 'react';
import { Alert, Btn, Card, PageHead, Progress } from '../../components/ui';

export default function InstrumentPreview({ instrument, version, config, items, rules }: any) {
    const [answers, setAnswers] = useState<any>({});
    const [res, setRes] = useState<any>(null);
    const [err, setErr] = useState<string | null>(null);
    const done = Object.keys(answers).length;
    const run = async () => {
        setErr(null);
        if (rules?.require_complete && done < items.length) { setErr(`أكمل كل البنود (تبقى ${items.length - done}).`); return; }
        try { const r = await axios.post(`/admin/instrument-versions/${window.location.pathname.split('/')[3]}/preview`, { answers }); setRes(r.data); } catch (e: any) { setErr('إجابات غير صالحة'); }
    };
    return (
        <>
            <Head title={`معاينة: ${instrument.name}`} />
            <PageHead title={`معاينة: ${instrument.name} (v${version})`} sub="تجربة كاملة كما سيراها المستفيد. لا يُحفظ شيء." actions={<Btn href="/admin/instruments" variant="soft">الأدوات</Btn>} />
            <Alert tone="info" className="mb-4">{config?.instructions}</Alert>
            <div className="mb-3"><Progress value={Math.round((done / items.length) * 100)} /><p className="mt-1 text-sm">أجبت عن {done} من {items.length}</p></div>
            <div className="space-y-3">{items.map((it: any) => (
                <Card as="fieldset" key={it.id}><legend className="mb-2 font-bold">{it.n}. {it.text}</legend>
                    <div className="flex flex-wrap gap-2">{it.options.map((o: any) => <label key={o.key} className={`cursor-pointer rounded-xl border px-3 py-1.5 ${answers[it.id] === o.key ? 'border-primary bg-primary text-white' : 'border-line bg-white'}`}><input type="radio" className="sr-only" name={`i${it.id}`} onChange={() => setAnswers({ ...answers, [it.id]: o.key })} />{o.label}</label>)}</div></Card>
            ))}</div>
            {err && <Alert tone="danger" className="mt-3">{err}</Alert>}
            <Btn className="mt-4" onClick={run}>عرض النتيجة (معاينة)</Btn>
            {res && (
                <Card className="mt-5 border-2 border-primary"><h2 className="mb-2 text-lg font-bold text-deep">نتيجة المعاينة</h2>
                    {Object.keys(res.scores).map((k) => <div key={k} className="mb-2"><div className="flex justify-between"><b>{res.dimensions[k] || k}</b><span>{res.means?.[k] ?? res.scores[k]} {res.means?.[k] != null ? '(متوسط)' : ''} — المجموع {res.scores[k]} من {res.max_possible[k]}</span></div><Progress value={(res.scores[k] / (res.max_possible[k] || 1)) * 100} /></div>)}
                    <p className="text-sm text-stone-600">{config?.result_note}</p></Card>
            )}
        </>
    );
}
