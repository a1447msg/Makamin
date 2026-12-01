import { Head, Link, useForm } from '@inertiajs/react';
import { Btn, Card, Field, Input } from '../../components/ui';

export default function Login() {
    const { data, setData, post, processing, errors } = useForm({ email: '', password: '', remember: false });
    return (
        <div className="mx-auto max-w-md px-4 py-12">
            <Head title="تسجيل الدخول" />
            <Card>
                <h1 className="mb-4 text-2xl font-bold text-deep">تسجيل الدخول</h1>
                <form onSubmit={(e) => { e.preventDefault(); post('/login'); }} className="space-y-4">
                    <Field label="البريد الإلكتروني" error={errors.email}><Input type="email" dir="ltr" autoComplete="username" value={data.email} onChange={(e: any) => setData('email', e.target.value)} required /></Field>
                    <Field label="كلمة المرور" error={errors.password}><Input type="password" dir="ltr" autoComplete="current-password" value={data.password} onChange={(e: any) => setData('password', e.target.value)} required /></Field>
                    <label className="flex items-center gap-2"><input type="checkbox" className="size-4 accent-[#0C8B72]" checked={data.remember} onChange={(e) => setData('remember', e.target.checked)} />تذكرني</label>
                    <Btn type="submit" disabled={processing} className="w-full">دخول</Btn>
                </form>
                <p className="mt-4 text-sm"><Link href="/forgot-password" className="text-primary underline">نسيت كلمة المرور؟</Link></p>
                <p className="mt-2 text-sm text-stone-600">لا يمكن إنشاء حساب إلا عبر رابط دعوة من ناديك. الأدوار الإدارية لا تصدر إلا بدعوة من مدير المنصة.</p>
            </Card>
        </div>
    );
}
