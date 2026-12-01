import { Head, useForm } from '@inertiajs/react';
import { Alert, Btn, Card as UCard, Field, PageHead, Textarea, Input } from '../../components/ui';

const fields: any[] = [
    ['strengths', 'أبرز استعداداتي', 'textarea'], ['evidence', 'شواهدها (مواقف وأدلة)', 'textarea'], ['asked_of_me', 'ما يطلبه الآخرون مني عادة', 'textarea'],
    ['proven_skills', 'المهارات التي أثبتها', 'textarea'], ['environment', 'البيئة التي أحسن فيها الأداء', 'textarea'], ['role_to_try', 'الدور الذي أريد تجربته', 'text'],
    ['purpose', 'رسالة أو غاية أسعى لخدمتها', 'textarea'], ['first_step', 'أول خطوة قابلة للقياس', 'text'],
];
export default function Card({ card }: any) {
    const f = useForm<any>({ ...card });
    return (
        <>
            <Head title="بطاقتي" />
            <PageHead title="بطاقتي الشخصية" sub="ورقة تأمل خاصة بك. لا تُكمل بالتخمين: اكتب ما تستطيع دعمه بموقف أو دليل." />
            <form onSubmit={(e) => { e.preventDefault(); f.post('/card'); }} className="grid gap-4 md:grid-cols-2">
                {fields.map(([k, l, t]) => (
                    <div key={k} className={t === 'textarea' ? 'md:col-span-2' : ''}>
                        <Field label={l} error={(f.errors as any)[k]}>{t === 'textarea' ? <Textarea value={f.data[k] || ''} onChange={(e: any) => f.setData(k, e.target.value)} /> : <Input value={f.data[k] || ''} onChange={(e: any) => f.setData(k, e.target.value)} />}</Field>
                    </div>
                ))}
                <div className="md:col-span-2"><Btn type="submit" disabled={f.processing}>حفظ</Btn></div>
            </form>
        </>
    );
}
