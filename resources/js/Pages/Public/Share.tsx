import { Head } from '@inertiajs/react';
import { Alert, Card } from '../../components/ui';

export default function Share({ fields, limits, expires_at }: any) {
    return (
        <div className="mx-auto max-w-2xl px-4 py-10">
            <Head title="بطاقة مكامن مشاركة" />
            <h1 className="mb-4 text-3xl font-bold text-deep">بطاقة مكامن (مشاركة اختيارية)</h1>
            <Card>
                {Object.entries(fields).map(([k, v]: any) => (
                    <div key={k} className="mb-3"><h2 className="font-bold text-deep">{k}</h2><p>{Array.isArray(v) ? (v.length ? v.join('، ') : 'غير متوفر') : v}</p></div>
                ))}
                <p className="text-sm text-stone-600">الرابط صالح حتى {expires_at}، وصاحبه يستطيع إلغاءه.</p>
            </Card>
            <Alert tone="gold" className="mt-4">{limits}</Alert>
        </div>
    );
}
