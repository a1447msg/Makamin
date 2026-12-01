import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Badge, Btn, Input, PageHead, Table, Td } from '../../components/ui';

function Row({ c }: any) {
    const [mode, setMode] = useState<string | null>(null);
    const f = useForm({ reason: '', name: '' });
    return (
        <tr><Td dir="ltr" className="text-start font-mono text-sm">{c.code}</Td><Td>{c.name}</Td><Td>{c.title}</Td><Td>{c.issued_at}</Td><Td><Badge tone={c.status === 'valid' ? 'ok' : 'danger'}>{c.status === 'valid' ? 'صالحة' : `ملغاة: ${c.revoke_reason ?? ''}`}</Badge></Td>
            <Td>{c.status === 'valid' && (mode === null ? <><button className="me-3 underline" onClick={() => setMode('revoke')}>سحب</button><button className="underline" onClick={() => setMode('reissue')}>تصحيح الاسم</button></> : mode === 'revoke'
                ? <form className="flex gap-1" onSubmit={(e) => { e.preventDefault(); f.post(`/admin/certificates/${c.id}/revoke`, { onSuccess: () => setMode(null) }); }}><Input placeholder="السبب" value={f.data.reason} onChange={(e: any) => f.setData('reason', e.target.value)} required /><Btn type="submit" className="!py-1">تأكيد</Btn></form>
                : <form className="flex gap-1" onSubmit={(e) => { e.preventDefault(); f.post(`/admin/certificates/${c.id}/reissue`, { onSuccess: () => setMode(null) }); }}><Input placeholder="الاسم الصحيح" value={f.data.name} onChange={(e: any) => f.setData('name', e.target.value)} required /><Btn type="submit" className="!py-1">إعادة إصدار</Btn></form>)}</Td></tr>
    );
}
export default function Certificates({ certificates }: any) {
    return (
        <>
            <Head title="الشهادات" />
            <PageHead title="الشهادات الصادرة" sub="السحب بسبب مسجل، وتصحيح الاسم بإعادة إصدار موثقة تشير إلى الأصلية." actions={<Btn href="/admin/r/cert_templates" variant="soft">قوالب الشهادات</Btn>} />
            <Table head={['الرقم', 'الاسم', 'الشهادة', 'التاريخ', 'الحالة', '']}>{certificates.data.map((c: any) => <Row key={c.id} c={c} />)}</Table>
        </>
    );
}
