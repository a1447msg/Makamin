import { Head, Link, router, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Field, Input, PageHead } from '../../components/ui';

export default function Settings({ profile, consents }: any) {
    const f = useForm({ name: profile.name, certificate_name: profile.certificate_name || '', phone: profile.phone || '' });
    const p = useForm({ current_password: '', password: '', password_confirmation: '' });
    return (
        <>
            <Head title="الإعدادات" />
            <PageHead title="الإعدادات" />
            <div className="grid gap-5 lg:grid-cols-2">
                <Card><h2 className="mb-3 font-bold text-deep">بياناتي</h2>
                    <form onSubmit={(e) => { e.preventDefault(); f.post('/settings'); }} className="space-y-3">
                        <Field label="الاسم" error={f.errors.name}><Input value={f.data.name} onChange={(e: any) => f.setData('name', e.target.value)} /></Field>
                        <Field label="الاسم على الشهادة" error={f.errors.certificate_name}><Input value={f.data.certificate_name} onChange={(e: any) => f.setData('certificate_name', e.target.value)} /></Field>
                        <Field label="الجوال"><Input dir="ltr" value={f.data.phone} onChange={(e: any) => f.setData('phone', e.target.value)} /></Field>
                        <p className="text-sm">البريد: <span dir="ltr">{profile.email}</span> {profile.verified ? <Badge tone="ok">موثق</Badge> : <Badge tone="warn">غير موثق</Badge>}</p>
                        <Btn type="submit">حفظ</Btn>
                    </form></Card>
                <Card><h2 className="mb-3 font-bold text-deep">الموافقات (منفصلة وقابلة للسحب)</h2>
                    <ul className="space-y-2">{consents.map((c: any) => (
                        <li key={c.type}><label className="flex items-start gap-2"><input type="checkbox" className="mt-1.5 size-4 accent-[#0C8B72]" checked={c.granted} onChange={(e) => router.post('/settings/consent', { type: c.type, granted: e.target.checked }, { preserveScroll: true })} />{c.label}</label></li>
                    ))}</ul></Card>
                <Card><h2 className="mb-3 font-bold text-deep">كلمة المرور</h2>
                    <form onSubmit={(e) => { e.preventDefault(); p.post('/settings/password', { onSuccess: () => p.reset() }); }} className="space-y-3">
                        <Field label="الحالية" error={p.errors.current_password}><Input type="password" dir="ltr" value={p.data.current_password} onChange={(e: any) => p.setData('current_password', e.target.value)} /></Field>
                        <Field label="الجديدة" error={p.errors.password}><Input type="password" dir="ltr" value={p.data.password} onChange={(e: any) => p.setData('password', e.target.value)} /></Field>
                        <Field label="تأكيد الجديدة"><Input type="password" dir="ltr" value={p.data.password_confirmation} onChange={(e: any) => p.setData('password_confirmation', e.target.value)} /></Field>
                        <Btn type="submit">تغيير</Btn>
                    </form></Card>
                <Card><h2 className="mb-3 font-bold text-deep">الحماية</h2><p>المصادقة الثنائية: {profile.mfa ? <Badge tone="ok">مفعّلة</Badge> : <Badge>غير مفعّلة</Badge>}</p><Link href="/two-factor/setup" className="mt-2 inline-block text-primary underline">إدارة المصادقة الثنائية</Link></Card>
            </div>
        </>
    );
}
