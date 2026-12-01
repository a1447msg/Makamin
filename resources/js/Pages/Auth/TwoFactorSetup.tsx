import { Head, useForm } from '@inertiajs/react';
import { Alert, Btn, Card, Field, Input } from '../../components/ui';

export default function TwoFactorSetup({ enabled, secret, qr }: any) {
    const f = useForm({ code: '' });
    const off = useForm({ password: '' });
    return (
        <div className="mx-auto max-w-lg px-4 py-12"><Head title="المصادقة الثنائية" />
            <Card><h1 className="mb-3 text-2xl font-bold text-deep">المصادقة الثنائية</h1>
                {enabled ? (
                    <form onSubmit={(e) => { e.preventDefault(); off.post('/two-factor/disable'); }} className="space-y-3">
                        <Alert tone="ok">المصادقة الثنائية مفعّلة.</Alert>
                        <Field label="كلمة المرور لتعطيلها" error={off.errors.password}><Input type="password" dir="ltr" value={off.data.password} onChange={(e: any) => off.setData('password', e.target.value)} /></Field>
                        <Btn type="submit" variant="danger">تعطيل</Btn>
                    </form>
                ) : (
                    <div className="space-y-4">
                        <p>امسح الرمز بتطبيق مصادقة (Google Authenticator أو ما يماثله) ثم أدخل الرمز المكوّن من 6 أرقام.</p>
                        <div className="mx-auto w-48 rounded-xl border border-line bg-white p-2" dangerouslySetInnerHTML={{ __html: qr }} aria-label="رمز QR" />
                        <p className="text-sm">أو أدخل المفتاح يدويًا: <code dir="ltr" className="rounded bg-ivory px-2 py-1">{secret}</code></p>
                        <form onSubmit={(e) => { e.preventDefault(); f.post('/two-factor/confirm'); }} className="space-y-3">
                            <Field label="الرمز" error={f.errors.code}><Input dir="ltr" inputMode="numeric" maxLength={6} value={f.data.code} onChange={(e: any) => f.setData('code', e.target.value)} /></Field>
                            <Btn type="submit">تفعيل</Btn>
                        </form>
                    </div>
                )}
            </Card></div>
    );
}
