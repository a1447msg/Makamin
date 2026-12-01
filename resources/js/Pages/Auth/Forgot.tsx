import { Head, useForm } from '@inertiajs/react';
import { Btn, Card, Field, Input } from '../../components/ui';

export default function Forgot() {
    const { data, setData, post, processing, errors } = useForm({ email: '' });
    return (
        <div className="mx-auto max-w-md px-4 py-12"><Head title="استعادة كلمة المرور" />
            <Card><h1 className="mb-4 text-2xl font-bold text-deep">استعادة كلمة المرور</h1>
                <form onSubmit={(e) => { e.preventDefault(); post('/forgot-password'); }} className="space-y-4">
                    <Field label="البريد الإلكتروني" error={errors.email}><Input type="email" dir="ltr" value={data.email} onChange={(e: any) => setData('email', e.target.value)} required /></Field>
                    <Btn type="submit" disabled={processing}>أرسل رابط الاستعادة</Btn>
                </form></Card></div>
    );
}
