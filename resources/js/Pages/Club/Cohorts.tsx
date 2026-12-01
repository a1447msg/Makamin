import { Head, router, useForm } from '@inertiajs/react';
import { Alert, Btn, Card, Field, Input, PageHead, Select, Table, Td } from '../../components/ui';

export default function Cohorts({ club, cohorts, tracks, forms, invitations }: any) {
    const c = useForm<any>({ name: '', track_id: tracks[0]?.id || '', form_id: forms[0]?.id || '', starts_on: '', ends_on: '' });
    const i = useForm<any>({ cohort_id: cohorts[0]?.id || '', role: 'beneficiary', email: '', max_uses: 30, days: 14 });
    return (
        <>
            <Head title="الدفعات والدعوات" />
            <PageHead title="الدفعات والدعوات" sub={club.name} />
            <div className="grid gap-5 lg:grid-cols-2">
                <Card><h2 className="mb-3 font-bold text-deep">دفعة جديدة</h2>
                    <form onSubmit={(e) => { e.preventDefault(); c.post('/club/cohorts', { onSuccess: () => c.reset('name') }); }} className="space-y-3">
                        <Field label="الاسم" error={c.errors.name}><Input value={c.data.name} onChange={(e: any) => c.setData('name', e.target.value)} required /></Field>
                        <Field label="المسار"><Select value={c.data.track_id} onChange={(e: any) => c.setData('track_id', e.target.value)}>{tracks.map((t: any) => <option key={t.id} value={t.id}>{t.name}</option>)}</Select></Field>
                        <Field label="نموذج التسجيل"><Select value={c.data.form_id} onChange={(e: any) => c.setData('form_id', e.target.value)}>{forms.map((t: any) => <option key={t.id} value={t.id}>{t.name}</option>)}</Select></Field>
                        <div className="grid grid-cols-2 gap-3"><Field label="البداية"><Input type="date" value={c.data.starts_on} onChange={(e: any) => c.setData('starts_on', e.target.value)} /></Field><Field label="النهاية" error={c.errors.ends_on}><Input type="date" value={c.data.ends_on} onChange={(e: any) => c.setData('ends_on', e.target.value)} /></Field></div>
                        <Btn type="submit">إنشاء</Btn>
                    </form></Card>
                <Card><h2 className="mb-3 font-bold text-deep">رابط دعوة</h2>
                    <form onSubmit={(e) => { e.preventDefault(); i.post('/club/invitations', { preserveScroll: true }); }} className="space-y-3">
                        <Field label="الدفعة (تحدد المسار)"><Select value={i.data.cohort_id} onChange={(e: any) => i.setData('cohort_id', e.target.value)}>{cohorts.map((t: any) => <option key={t.id} value={t.id}>{t.name}</option>)}</Select></Field>
                        <Field label="الدور"><Select value={i.data.role} onChange={(e: any) => i.setData('role', e.target.value)}><option value="beneficiary">مستفيد</option><option value="practitioner">ممارس/مرشد</option><option value="task_evaluator">مقيّم مهمة</option></Select></Field>
                        <Field label="بريد محدد (اختياري)" error={i.errors.email}><Input type="email" dir="ltr" value={i.data.email} onChange={(e: any) => i.setData('email', e.target.value)} /></Field>
                        <div className="grid grid-cols-2 gap-3"><Field label="أقصى استخدامات"><Input type="number" value={i.data.max_uses} onChange={(e: any) => i.setData('max_uses', e.target.value)} /></Field><Field label="الصلاحية (أيام)"><Input type="number" value={i.data.days} onChange={(e: any) => i.setData('days', e.target.value)} /></Field></div>
                        <Btn type="submit">إنشاء الرابط</Btn><p className="text-sm text-stone-600">يظهر الرابط مرة واحدة فقط عند الإنشاء.</p>
                    </form></Card>
            </div>
            <h2 className="mb-3 mt-8 text-xl font-bold text-deep">الدفعات</h2>
            <Table head={['الاسم', 'المسار', 'البداية', 'النهاية']}>{cohorts.map((x: any) => <tr key={x.id}><Td>{x.name}</Td><Td>{x.track?.name}</Td><Td>{x.starts_on?.slice(0, 10)}</Td><Td>{x.ends_on?.slice(0, 10)}</Td></tr>)}</Table>
            <h2 className="mb-3 mt-8 text-xl font-bold text-deep">الدعوات</h2>
            <Table head={['الدور', 'الاستخدام', 'تنتهي', '']}>{invitations.map((x: any) => <tr key={x.id}><Td>{x.role}</Td><Td>{x.uses}/{x.max_uses}</Td><Td>{x.revoked_at ? 'مُلغاة' : x.expires_at?.slice(0, 10)}</Td><Td>{!x.revoked_at && <Btn variant="ghost" className="!py-1" onClick={() => router.delete(`/club/invitations/${x.id}`)}>إلغاء</Btn>}</Td></tr>)}</Table>
        </>
    );
}
