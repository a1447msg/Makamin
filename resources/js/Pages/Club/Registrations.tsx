import { Head, Link, router } from '@inertiajs/react';
import { Badge, Btn, PageHead, Select, Table, Td } from '../../components/ui';

export default function Registrations({ club, rows, labels, filter }: any) {
    return (
        <>
            <Head title="التسجيلات" />
            <PageHead title="التسجيلات" sub={club.name} actions={<Btn href="/club" variant="soft">عودة</Btn>} />
            <div className="mb-4 max-w-xs"><Select value={filter || ''} onChange={(e: any) => router.get('/club/registrations', e.target.value ? { status: e.target.value } : {})}><option value="">كل الحالات</option>{Object.entries(labels).map(([k, l]: any) => <option key={k} value={k}>{l}</option>)}</Select></div>
            <Table head={['الاسم', 'المسار', 'الدفعة', 'الحالة', 'المرشد', 'أُرسل في', '']}>
                {rows.data.map((r: any) => (
                    <tr key={r.id}><Td>{r.name}<div className="text-xs text-stone-500" dir="ltr">{r.email}</div></Td><Td>{r.track}</Td><Td>{r.cohort}</Td><Td><Badge>{r.status_label}</Badge></Td><Td>{r.mentor || '—'}</Td><Td>{r.submitted_at}</Td><Td><Link href={`/club/registrations/${r.id}`} className="font-bold text-primary underline">فتح</Link></Td></tr>
                ))}
            </Table>
            <div className="mt-3 flex gap-2">{rows.links.map((l: any, i: number) => l.url && <Link key={i} href={l.url} className={`rounded-lg border px-3 py-1 ${l.active ? 'bg-deep text-white' : 'bg-white'}`} dangerouslySetInnerHTML={{ __html: l.label }} />)}</div>
        </>
    );
}
