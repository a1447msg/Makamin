import { Head, router, useForm } from '@inertiajs/react';
import { Btn, Card, Empty, Field, Input, PageHead, Select, Table, Td } from '../../components/ui';

export default function Entries({ entries, badges, users }: any) {
    const f = useForm<any>({ user_id: users[0]?.id || '', badge_id: badges[0]?.id || '', basis: '' });
    return (
        <>
            <Head title="مراجعة المشاركات" />
            <PageHead title="مراجعة مشاركات المسابقات" sub="تُمنح النقاط على المشاركات المعتمدة فقط، وسجلها مستقل عن المقياس." />
            {!entries.length ? <Empty>لا مشاركات بانتظار المراجعة.</Empty> : <Table head={['المشارك', 'المسابقة', 'التحدي', 'الدليل', 'النقاط', '']}>{entries.map((e: any) => (
                <tr key={e.id}><Td>{e.user}</Td><Td>{e.competition}</Td><Td>{e.challenge}</Td><Td>{e.evidence}</Td><Td>{e.points}</Td><Td className="whitespace-nowrap"><Btn className="!py-1 me-2" onClick={() => router.post(`/admin/entries/${e.id}`, { status: 'approved' }, { preserveScroll: true })}>اعتماد</Btn><Btn variant="ghost" className="!py-1" onClick={() => router.post(`/admin/entries/${e.id}`, { status: 'rejected' }, { preserveScroll: true })}>رفض</Btn></Td></tr>
            ))}</Table>}
            <Card className="mt-8"><h2 className="mb-3 font-bold text-deep">منح شارة (على أساس موثق)</h2>
                <form onSubmit={(e) => { e.preventDefault(); f.post('/admin/badges/award', { preserveScroll: true }); }} className="grid gap-3 md:grid-cols-4">
                    <Field label="المستخدم"><Select value={f.data.user_id} onChange={(e: any) => f.setData('user_id', e.target.value)}>{users.map((u: any) => <option key={u.id} value={u.id}>{u.name}</option>)}</Select></Field>
                    <Field label="الشارة"><Select value={f.data.badge_id} onChange={(e: any) => f.setData('badge_id', e.target.value)}>{badges.map((b: any) => <option key={b.id} value={b.id}>{b.name}</option>)}</Select></Field>
                    <Field label="الأساس الموثق" error={f.errors.basis}><Input value={f.data.basis} onChange={(e: any) => f.setData('basis', e.target.value)} required /></Field>
                    <div className="flex items-end"><Btn type="submit" variant="soft">منح</Btn></div></form></Card>
        </>
    );
}
