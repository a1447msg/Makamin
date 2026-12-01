import { Head, router } from '@inertiajs/react';
import { Alert, Btn, Card } from '../../components/ui';

export default function VerifyEmail() {
    return (
        <div className="mx-auto max-w-md px-4 py-12"><Head title="تحقق من بريدك" />
            <Card><h1 className="mb-3 text-2xl font-bold text-deep">تحقق من بريدك الإلكتروني</h1>
                <Alert tone="info">أرسلنا رابط التحقق إلى بريدك. افتحه لتفعيل حسابك ومتابعة الرحلة.</Alert>
                <div className="mt-4 flex gap-2"><Btn onClick={() => router.post('/email/resend')}>أعد إرسال الرابط</Btn><Btn variant="ghost" onClick={() => router.post('/logout')}>خروج</Btn></div>
            </Card></div>
    );
}
