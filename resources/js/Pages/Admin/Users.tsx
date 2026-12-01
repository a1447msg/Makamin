import { Head, router, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Field, Input, PageHead, Select, Table, Td } from '../../components/ui';

export default function Users({ users, q, roles, clubs, global }: any) {
    const inv = useForm<any>({ role: 'club_manager', club_id: clubs[0]?.id || '', email: '', days: 7 });
    const g = useForm({ guardian_email: '', minor_email: '' });
    const s = useForm({ q });
    const isGlobal = global.includes(inv.data.role);
    return (
        <>
            <Head title="المستخدمون" />
            <PageHead title="المستخدمون والأدوار" sub="الأدوار الإدارية تصدر بدعوة فقط، وكل تعديل يُسجَّل في سجل التدقيق." />
            <div className="mb-6 grid gap-5 lg:grid-cols-2">
                <Card><h2 className="mb-3 font-bold text-deep">دعوة بدور</h2>
                    <form onSubmit={(e) => { e.preventDefault(); inv.post('/admin/users/invite', { preserveScroll: true }); }} className="space-y-3">
                        <Field label="الدور"><Select value={inv.data.role} onChange={(e: any) => inv.setData('role', e.target.value)}>{roles.map((r: any) => <option key={r.value} value={r.value}>{r.label}</option>)}</Select></Field>
                        {!isGlobal && <Field label="النادي" error={inv.errors.club_id}><Select value={inv.data.club_id} onChange={(e: any) => inv.setData('club_id', e.target.value)}>{clubs.map((c: any) => <option key={c.id} value={c.id}>{c.name}</option>)}</Select></Field>}
                        <Field label="البريد" error={inv.errors.email}><Input type="email" dir="ltr" value={inv.data.email} onChange={(e: any) => inv.setData('email', e.target.value)} required /></Field>
                        <Btn type="submit">إنشاء رابط الدعوة</Btn></form></Card>
                <Card><h2 className="mb-3 font-bold text-deep">ربط ولي أمر بقاصر (موثق)</h2>
                    <form onSubmit={(e) => { e.preventDefault(); g.post('/admin/guardians', { preserveScroll: true }); }} className="space-y-3">
                        <Field label="بريد ولي الأمر" error={g.errors.guardian_email}><Input type="email" dir="ltr" value={g.data.guardian_email} onChange={(e: any) => g.setData('guardian_email', e.target.value)} required /></Field>
                        <Field label="بريد القاصر" error={g.errors.minor_email}><Input type="email" dir="ltr" value={g.data.minor_email} onChange={(e: any) => g.setData('minor_email', e.target.value)} required /></Field>
                        <Btn type="submit" variant="soft">ربط</Btn></form></Card>
            </div>
            <form onSubmit={(e) => { e.preventDefault(); router.get('/admin/users', { q: s.data.q }); }} className="mb-3 flex max-w-md gap-2"><Input placeholder="بحث بالاسم أو البريد" value={s.data.q} onChange={(e: any) => s.setData('q', e.target.value)} /><Btn type="submit" variant="soft">بحث</Btn></form>
            <Table head={['المستخدم', 'الأدوار', 'الحالة', '']}>{users.data.map((u: any) => (
                <tr key={u.id}><Td>{u.name}<div className="text-xs text-stone-500" dir="ltr">{u.email}</div></Td>
                    <Td>{u.memberships.map((m: any) => <div key={m.id} className="mb-1"><Badge>{m.role}{m.club && ` — ${m.club}`}</Badge> <button className="text-xs text-danger underline" onClick={() => confirm('سحب هذا الدور؟') && router.delete(`/admin/memberships/${m.id}`, { preserveScroll: true })}>سحب</button></div>)}</Td>
                    <Td>{u.active ? <Badge tone="ok">نشط</Badge> : <Badge tone="danger">معطّل</Badge>} {u.demo && <Badge tone="gold">توضيحي</Badge>} {u.mfa && <Badge tone="info">MFA</Badge>}</Td>
                    <Td><button className="text-sm underline" onClick={() => router.post(`/admin/users/${u.id}/toggle`, {}, { preserveScroll: true })}>{u.active ? 'تعطيل' : 'تفعيل'}</button></Td></tr>
            ))}</Table>
        </>
    );
}
