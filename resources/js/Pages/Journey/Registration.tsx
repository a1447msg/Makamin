import { Head, router, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, PageHead } from '../../components/ui';
import FormFields from '../../components/FormFields';

export default function Registration({ registration, schema, data: initial, context }: any) {
    const f = useForm<{ data: any }>({ data: { ...initial } });
    const setField = (k: string, v: any) => f.setData('data', { ...f.data, [k]: v });
    const locked = registration.locked;
    return (
        <>
            <Head title="نموذج التسجيل" />
            <PageHead title="نموذج التسجيل" sub="تسجيل مختصر يُستكمل ملفك تدريجيًا خلال الرحلة. لا نطلب بيانات خاصة إلا لحاجة تشغيلية." actions={<Badge>{registration.status_label}</Badge>} />
            {registration.reason && <Alert tone="warn" className="mb-4">ملاحظة المراجعة: {registration.reason}</Alert>}
            {locked && <Alert tone="info" className="mb-4">لا يمكن تعديل النموذج في هذه الحالة.</Alert>}
            <form onSubmit={(e) => { e.preventDefault(); f.post('/journey/registration/submit', { preserveScroll: true }); }}>
                <FormFields schema={schema} data={f.data.data} setData={setField} errors={f.errors} ctx={context} disabled={locked} />
                {!locked && (
                    <div className="mt-6 flex flex-wrap gap-3">
                        <Btn type="submit" disabled={f.processing}>إرسال للمراجعة</Btn>
                        <Btn variant="soft" onClick={() => f.post('/journey/registration/draft', { preserveScroll: true })}>حفظ كمسودة</Btn>
                    </div>
                )}
            </form>
        </>
    );
}
