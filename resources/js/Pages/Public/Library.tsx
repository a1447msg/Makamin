import { Head } from '@inertiajs/react';
import { Alert, Card, Empty } from '../../components/ui';

export default function Library({ units }: any) {
    return (
        <div className="mx-auto max-w-5xl px-4 py-10">
            <Head title="المكتبة العامة" />
            <h1 className="mb-2 text-3xl font-bold text-deep">المكتبة العامة</h1>
            <Alert tone="gold" className="mb-6">وحدات تعلم تمهيدية محلية من إعداد فريق المنصة، مستلهمة من الخلاصة المنهجية، وليست نصوصًا مقتبسة أو مواد معتمدة رسميًا من الأكاديمية. التعلم الكامل داخل رحلتك بعد الدخول.</Alert>
            {!units.length ? <Empty>لا توجد وحدات منشورة.</Empty> : (
                <div className="grid gap-4 md:grid-cols-2">{units.map((u: any) => (
                    <Card key={u.key}><h2 className="text-lg font-bold text-deep">{u.title}</h2><p className="mt-1">{u.objective}</p><p className="mt-2 text-sm text-stone-600">≈ {u.minutes} دقيقة</p></Card>
                ))}</div>
            )}
        </div>
    );
}
