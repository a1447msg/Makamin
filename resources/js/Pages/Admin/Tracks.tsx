import { Head, Link } from '@inertiajs/react';
import { Badge, PageHead, Table, Td } from '../../components/ui';

export default function Tracks({ tracks }: any) {
    return (
        <>
            <Head title="المسارات" />
            <PageHead title="المسارات والمراحل" sub="تعديل المسار ينشئ مسودة نسخة جديدة؛ المنشورة والسجلات الحالية لا تتغير حتى تقرر الترحيل بعد مراجعة الأثر." />
            <Table head={['المسار', 'الفئة', 'الإصدار المنشور', 'مسودة', '']}>{tracks.map((t: any) => <tr key={t.id}><Td>{t.name}</Td><Td>{t.audience}</Td><Td>{t.version ?? '—'}</Td><Td>{t.has_draft && <Badge tone="warn">لديه مسودة</Badge>}</Td><Td><Link href={`/admin/tracks/${t.id}`} className="font-bold text-primary underline">فتح المحرر</Link></Td></tr>)}</Table>
        </>
    );
}
