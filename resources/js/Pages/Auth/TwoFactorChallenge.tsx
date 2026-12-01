import { Head, useForm } from '@inertiajs/react';
import { Btn, Card, Field, Input } from '../../components/ui';

export default function TwoFactorChallenge() {
    const f = useForm({ code: '' });
    return (
        <div className="mx-auto max-w-md px-4 py-12"><Head title="رمز المصادقة" />
            <Card><h1 className="mb-3 text-2xl font-bold text-deep">رمز المصادقة الثنائية</h1>
                <form onSubmit={(e) => { e.preventDefault(); f.post('/two-factor/challenge'); }} className="space-y-3">
                    <Field label="الرمز المكوّن من 6 أرقام" error={f.errors.code}><Input dir="ltr" inputMode="numeric" maxLength={6} autoFocus value={f.data.code} onChange={(e: any) => f.setData('code', e.target.value)} /></Field>
                    <Btn type="submit">متابعة</Btn>
                </form></Card></div>
    );
}
