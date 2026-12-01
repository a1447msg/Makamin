import { Head } from '@inertiajs/react';
import { Alert, Btn, Card } from '../../components/ui';

const flow: any = {
    leaders: ['التهيئة والاكتشاف', 'فهم الأدوار وتكامل الفريق', 'تحليل حالة النادي', 'اختبار معرفة', 'حالتان عمليتان على الأقل', 'مقابلة أو مراجعة موسعة', 'خطة تشغيل مختصرة', 'تكليف تجريبي واعتماد بشري', 'خطة متابعة'],
    team: ['الجوهر المشترك', 'تعلم متطلبات الدور', 'اختبار معرفة', 'مهمة تطبيقية', 'مراجعة الأداء', 'تجربة دور وخطة مهارة'],
    beneficiaries: ['تهيئة مناسبة للعمر', 'أداة مناسبة للفئة', 'محتوى مبسط', 'اختبار قصير', 'تجربة نشاط أو خدمة', 'تأمل وخطة قصيرة', 'فرصة ممارسة داخل النادي'],
};
export default function Tracks({ tracks, note }: any) {
    return (
        <div className="mx-auto max-w-6xl px-4 py-10">
            <Head title="المسارات" />
            <h1 className="mb-2 text-3xl font-bold text-deep">المسارات الثلاثة</h1>
            <p className="mb-6 max-w-3xl text-stone-700">يمر الجميع بالجوهر المشترك للرحلة، مع اختلاف المحتوى واللغة والمهمات والمتطلبات بحسب العمر والمسار. نوع المشاركة «مرشح قائد» لا يمنح صلاحية مدير تقني داخل المنصة.</p>
            <div className="grid gap-5 md:grid-cols-3">
                {tracks.map((t: any) => (
                    <Card key={t.key} className="flex flex-col">
                        <h2 className="text-xl font-bold text-deep">{t.name}</h2>
                        <p className="mt-1 text-stone-700">{t.description}</p>
                        <p className="mt-2 text-sm font-semibold text-primary">{t.duration}</p>
                        <ol className="mt-3 list-decimal space-y-1 ps-5 text-sm">{(flow[t.key] || []).map((s: string) => <li key={s}>{s}</li>)}</ol>
                    </Card>
                ))}
            </div>
            <Alert tone="gold" className="mt-6">{note} لا تُفترض صلاحية أداة الكبار للأطفال دون مرجع مناسب.</Alert>
            <div className="mt-6"><Btn href="/login">ابدأ رحلة الاكتشاف</Btn></div>
        </div>
    );
}
