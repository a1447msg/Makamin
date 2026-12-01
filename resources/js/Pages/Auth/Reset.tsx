import { Head, useForm } from '@inertiajs/react';
import { Btn, Card, Field, Input } from '../../components/ui';

export default function Reset({ token, email }: any) {
    const { data, setData, post, processing, errors } = useForm({ token, email: email || '', password: '', password_confirmation: '' });
    return (
        <div className="mx-auto max-w-md px-4 py-12"><Head title="كلمة مرور جديدة" />
            <Card><h1 className="mb-4 text-2xl font-bold text-deep">كلمة مرور جديدة</h1>
                <form onSubmit={(e) => { e.preventDefault(); post('/reset-password'); }} className="space-y-4">
                    <Field label="البريد الإلكتروني" error={errors.email}><Input type="email" dir="ltr" value={data.email} onChange={(e: any) => setData('email', e.target.value)} required /></Field>
                    <Field label="كلمة المرور الجديدة" error={errors.password}><Input type="password" dir="ltr" value={data.password} onChange={(e: any) => setData('password', e.target.value)} required /></Field>
                    <Field label="تأكيد كلمة المرور"><Input type="password" dir="ltr" value={data.password_confirmation} onChange={(e: any) => setData('password_confirmation', e.target.value)} required /></Field>
                    <Btn type="submit" disabled={processing}>حفظ</Btn>
                </form></Card></div>
    );
}
