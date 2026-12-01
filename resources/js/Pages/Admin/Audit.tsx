import { Head, Link } from '@inertiajs/react';
import { PageHead, Table, Td, cx } from '../../components/ui';

export default function Audit({ logs }: any) {
    return (
        <>
            <Head title="سجل التدقيق" />
            <PageHead title="سجل التدقيق" sub="من عدّل الصلاحيات أو الأدوات أو المراجعات أو التكليفات أو الشهادات أو صدّر تقريرًا خاصًا. لا يُسجل فيه أسرار ولا إجابات." />
            <Table head={['الوقت', 'المنفذ', 'الإجراء', 'الهدف', 'تفاصيل']}>{logs.data.map((l: any) => <tr key={l.id}><Td className="whitespace-nowrap text-sm">{String(l.at).slice(0, 19).replace('T', ' ')}</Td><Td>{l.actor || '—'}</Td><Td dir="ltr" className="text-start text-sm">{l.action}</Td><Td dir="ltr" className="text-start text-sm">{l.subject}</Td><Td className="text-xs">{l.meta ? JSON.stringify(l.meta) : ''}</Td></tr>)}</Table>
            <div className="mt-3 flex flex-wrap gap-2">{logs.links.map((l: any, i: number) => l.url && <Link key={i} href={l.url} className={cx('rounded-lg border px-3 py-1', l.active ? 'bg-deep text-white' : 'bg-white')} dangerouslySetInnerHTML={{ __html: l.label }} />)}</div>
        </>
    );
}
