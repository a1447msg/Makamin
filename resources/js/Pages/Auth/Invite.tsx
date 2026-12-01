import { Head, Link, useForm } from '@inertiajs/react';
import { Alert, Btn, Card, Field, Input } from '../../components/ui';

export default function Invite({ token, invite, logged_in }: any) {
    const { data, setData, post, processing, errors } = useForm({ name: '', email: invite.email || '', phone: '', password: '', password_confirmation: '', accept_terms: false });
    return (
        <div className="mx-auto max-w-lg px-4 py-12">
            <Head title="دعوة الانضمام" />
            <Card>
                <h1 className="mb-2 text-2xl font-bold text-deep">دعوة الانضمام إلى مكامن</h1>
                <ul className="mb-4 space-y-1 rounded-xl bg-ivory p-3 text-sm">
                    {invite.club && <li>النادي: <b>{invite.club}</b></li>}
                    {invite.cohort && <li>الدفعة: <b>{invite.cohort}</b></li>}
                    {invite.track && <li>المسار: <b>{invite.track}</b></li>}
                    <li>الدور: <b>{invite.role}</b></li>
                </ul>
                {logged_in ? (
                    <form onSubmit={(e) => { e.preventDefault(); post(`/invite/${token}`); }}><Btn type="submit" disabled={processing}>قبول الدعوة بحسابي الحالي</Btn></form>
                ) : (
                    <form onSubmit={(e) => { e.preventDefault(); post(`/invite/${token}`); }} className="space-y-4">
                        <Field label="الاسم" error={errors.name} required><Input value={data.name} onChange={(e: any) => setData('name', e.target.value)} required /></Field>
                        <Field label="البريد الإلكتروني" error={errors.email} required help="سنرسل رابط تحقق إلى هذا البريد."><Input type="email" dir="ltr" value={data.email} onChange={(e: any) => setData('email', e.target.value)} required /></Field>
                        <Field label="رقم الجوال (اختياري)" error={errors.phone}><Input dir="ltr" value={data.phone} onChange={(e: any) => setData('phone', e.target.value)} /></Field>
                        <Field label="كلمة المرور" error={errors.password} help="10 أحرف على الأقل، بحروف وأرقام." required><Input type="password" dir="ltr" autoComplete="new-password" value={data.password} onChange={(e: any) => setData('password', e.target.value)} required /></Field>
                        <Field label="تأكيد كلمة المرور" required><Input type="password" dir="ltr" autoComplete="new-password" value={data.password_confirmation} onChange={(e: any) => setData('password_confirmation', e.target.value)} required /></Field>
                        <label className="flex items-start gap-2"><input type="checkbox" className="mt-1.5 size-4 accent-[#0C8B72]" checked={data.accept_terms} onChange={(e) => setData('accept_terms', e.target.checked)} /><span>أوافق على <Link href="/terms" className="text-primary underline">الشروط</Link> و<Link href="/privacy" className="text-primary underline">الخصوصية</Link>.</span></label>
                        {errors.accept_terms && <Alert tone="danger">{errors.accept_terms}</Alert>}
                        <Btn type="submit" disabled={processing} className="w-full">إنشاء الحساب والانضمام</Btn>
                    </form>
                )}
            </Card>
        </div>
    );
}
