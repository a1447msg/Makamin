import { Head } from '@inertiajs/react';
import { Alert, Badge, Card } from '../../components/ui';

const acc: any = { read: ['قُرئت', 'ok'], partial: ['قُرئ جزء', 'info'], login_required: ['تتطلب تسجيل دخول لدى المصدر — لم تُقرأ', 'warn'], unavailable: ['غير متاحة', 'danger'] };
const kind: any = { reference: 'مرجع', local_content: 'محتوى محلي', gap: 'فجوة منهجية' };
export default function Sources({ sources }: any) {
    return (
        <div className="mx-auto max-w-4xl px-4 py-10">
            <Head title="المراجع والمصادر" />
            <h1 className="mb-2 text-3xl font-bold text-deep">المراجع والمصادر</h1>
            <p className="mb-5 text-stone-700">مكان مستقل عن المكتبة: نسجّل فيه ما اطلعنا عليه فعلًا من المصادر، وما لم يتح، وحالة الاعتماد. تُقدّم دروس المنصة وأدواتها من محتوى داخلي أصلي، ولا تحل محل المصادر.</p>
            <Alert tone="gold" className="mb-5">لا تعرض المنصة إشرافًا علميًا أو شراكة أو اعتمادًا رسميًا من الدكتور رضا الحديثي أو أكاديمية 4Talents. الأدوات المحلية غير معيارية ومستقلة عن مقياس بوصلة الموهبة 4Ti الأصلي.</Alert>
            <div className="space-y-3">{sources.map((s: any) => (
                <Card key={s.title}><div className="flex flex-wrap items-start justify-between gap-2"><h2 className="font-bold text-deep">{s.title}</h2><div className="flex gap-2"><Badge>{kind[s.kind]}</Badge>{s.access_status && <Badge tone={acc[s.access_status][1]}>{acc[s.access_status][0]}</Badge>}<Badge tone={s.approval_status === 'approved' ? 'ok' : 'warn'}>{s.approval_status === 'approved' ? 'معتمد' : 'بانتظار المراجعة'}</Badge></div></div>
                    {s.owner && <p className="text-sm text-stone-600">الجهة: {s.owner}{s.accessed_on && ` · اطُّلع عليه في ${String(s.accessed_on).slice(0, 10)}`}</p>}
                    {s.url && <a href={s.url} className="text-sm text-primary underline" target="_blank" rel="noopener noreferrer" dir="ltr">{s.url}</a>}
                    <p className="mt-2 whitespace-pre-line text-sm">{s.notes}</p></Card>
            ))}</div>
        </div>
    );
}
