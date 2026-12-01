import { Head, router } from '@inertiajs/react';
import { Alert, Btn, Empty, PageHead, Table, Td } from '../../components/ui';

export default function Backups({ files }: any) {
    return (
        <>
            <Head title="النسخ الاحتياطي" />
            <PageHead title="النسخ الاحتياطي" actions={<Btn onClick={() => router.post('/admin/backups')}>إنشاء نسخة الآن</Btn>} />
            <Alert tone="info" className="mb-4">النسخة محمولة (جداول NDJSON + الملفات الخاصة) ولا تتضمن ملف .env ولا مفاتيح التطبيق. الاستعادة: <code dir="ltr">php artisan makamin:restore ملف.zip</code> على قاعدة فارغة منفذ عليها المهاجرات.</Alert>
            {!files.length ? <Empty>لا نسخ.</Empty> : <Table head={['الملف', 'الحجم (ك.ب)', 'التاريخ']}>{files.map((f: any) => <tr key={f.name}><Td dir="ltr" className="text-start">{f.name}</Td><Td>{f.size_kb}</Td><Td>{f.at}</Td></tr>)}</Table>}
        </>
    );
}
