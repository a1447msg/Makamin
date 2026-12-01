import { Head, router } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Empty, PageHead } from '../../components/ui';

export default function Certificates({ issued, available, disclaimer }: any) {
    return (
        <>
            <Head title="شهاداتي" />
            <PageHead title="شهاداتي" sub="تصدر الشهادة على الخادم بعد التحقق من شروطها." />
            <Alert tone="gold" className="mb-5">{disclaimer}</Alert>
            <h2 className="mb-3 text-xl font-bold text-deep">الشهادات المتاحة للإصدار</h2>
            <div className="mb-8 grid gap-4 md:grid-cols-3">{available.map((a: any) => (
                <Card key={a.key}><h3 className="font-bold">{a.title}</h3>
                    {a.eligible ? <Btn className="mt-3" onClick={() => router.post(`/certificates/issue/${a.key}`)}>إصدار</Btn> : <ul className="mt-2 list-disc ps-5 text-sm text-warn">{a.unmet.map((u: string) => <li key={u}>{u}</li>)}</ul>}
                </Card>
            ))}</div>
            <h2 className="mb-3 text-xl font-bold text-deep">شهاداتي الصادرة</h2>
            {!issued.length ? <Empty>لا شهادات صادرة بعد.</Empty> : <div className="space-y-3">{issued.map((c: any) => (
                <Card key={c.code}><div className="flex flex-wrap items-center justify-between gap-2"><div><h3 className="font-bold text-deep">{c.title}</h3><p dir="ltr" className="text-start text-sm text-stone-600">{c.code}</p></div><Badge tone={c.status === 'valid' ? 'ok' : 'danger'}>{c.status === 'valid' ? 'صالحة' : 'ملغاة'}</Badge></div>
                    <div className="mt-3 flex flex-wrap items-center gap-3"><Btn href={`/certificates/${c.code}/pdf`} as="a" variant="soft" target="_blank">عرض PDF</Btn><Btn href={c.verify_url} as="a" variant="ghost">صفحة التحقق</Btn>
                        <label className="flex items-center gap-2 text-sm"><input type="checkbox" className="size-4 accent-[#0C8B72]" checked={c.full_name_public} onChange={(e) => router.post(`/certificates/${c.code}/public`, { full: e.target.checked }, { preserveScroll: true })} />إظهار اسمي الكامل في صفحة التحقق (موافقة اختيارية)</label></div></Card>
            ))}</div>}
        </>
    );
}
