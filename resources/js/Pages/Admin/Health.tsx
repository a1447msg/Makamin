import { Head } from '@inertiajs/react';
import { Alert, Badge, PageHead, Table, Td } from '../../components/ui';

const tone: any = { ok: 'ok', warn: 'warn', fail: 'danger', info: 'info' };
export default function Health({ checks, note }: any) {
    return (
        <>
            <Head title="صحة النظام" />
            <PageHead title="صحة النظام" />
            <Alert tone="gold" className="mb-4">{note}</Alert>
            <Table head={['الفحص', 'الحالة', 'القيمة']}>{checks.map((c: any) => <tr key={c.name}><Td>{c.name}</Td><Td><Badge tone={tone[c.status]}>{{ ok: 'سليم', warn: 'تنبيه', fail: 'خلل', info: 'معلومة' }[c.status as string]}</Badge></Td><Td>{c.value}</Td></tr>)}</Table>
        </>
    );
}
