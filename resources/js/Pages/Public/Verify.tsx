import { Head, useForm } from '@inertiajs/react';
import { Alert, Btn, Card, Field, Input } from '../../components/ui';

export default function Verify({ result, code }: any) {
    const { data, setData, get } = useForm({ code: code || '' });
    return (
        <div className="mx-auto max-w-2xl px-4 py-10">
            <Head title="التحقق من الشهادة" />
            <h1 className="mb-4 text-3xl font-bold text-deep">التحقق من الشهادة</h1>
            <form onSubmit={(e) => { e.preventDefault(); get('/verify'); }} className="mb-6 flex items-end gap-3">
                <div className="flex-1"><Field label="رقم الشهادة"><Input dir="ltr" value={data.code} onChange={(e: any) => setData('code', e.target.value)} placeholder="MK-XXXX-XXXX-XXXX-XXXX" /></Field></div>
                <Btn type="submit">تحقق</Btn>
            </form>
            {code && !result && <Alert tone="danger">لا توجد شهادة بهذا الرقم.</Alert>}
            {result && (
                <Card className={result.valid ? 'border-2 border-primary' : 'border-2 border-danger'}>
                    <p className={`text-xl font-bold ${result.valid ? 'text-primary' : 'text-danger'}`}>الحالة: {result.status_label}</p>
                    <dl className="mt-3 space-y-1">
                        <div><dt className="inline font-semibold">الاسم: </dt><dd className="inline">{result.name}</dd></div>
                        <div><dt className="inline font-semibold">الشهادة: </dt><dd className="inline">{result.title}</dd></div>
                        <div><dt className="inline font-semibold">الجهة المصدرة: </dt><dd className="inline">{result.issuer}</dd></div>
                        <div><dt className="inline font-semibold">تاريخ الإصدار: </dt><dd className="inline">{result.issued_at}</dd></div>
                    </dl>
                    <p className="mt-4 text-sm text-stone-600">{result.disclaimer}</p>
                    <p className="mt-1 text-xs text-stone-500">صفحة التحقق العامة لا تعرض الإجابات ولا نمط القوة ولا التقرير الخاص.</p>
                </Card>
            )}
        </div>
    );
}
