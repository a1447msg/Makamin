import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { Btn, Card, Empty, Input, PageHead, Select, Table, Td, cx } from '../../components/ui';

function Pager({ links }: any) {
    if (!links) return null;
    return <div className="mt-3 flex flex-wrap gap-2">{links.map((l: any, i: number) => l.url && <Link key={i} href={l.url} className={cx('rounded-lg border px-3 py-1', l.active ? 'bg-deep text-white' : 'bg-white')} dangerouslySetInnerHTML={{ __html: l.label }} />)}</div>;
}
function Rows({ columns, rows, action }: any) {
    const [note, setNote] = useState<any>({});
    const data = rows.data ?? rows;
    if (!data.length) return <Empty>لا بيانات.</Empty>;
    return (
        <Table head={[...columns.map((c: any) => c.label), action ? '' : null].filter((x: any) => x !== null)}>
            {data.map((r: any, i: number) => (
                <tr key={i}>{columns.map((c: any) => <Td key={c.key}>{r[c.key] ?? '—'}</Td>)}
                    {action && (
                        <Td className="whitespace-nowrap">
                            {action.note && <input aria-label="ملاحظة" placeholder="ملاحظة" className="me-2 w-40 rounded-lg border border-line px-2 py-1 text-sm" value={note[r.id] || ''} onChange={(e) => setNote({ ...note, [r.id]: e.target.value })} />}
                            <Btn variant="soft" className="!py-1" onClick={() => router.post(action.url.replace('{id}', r.id), { note: note[r.id] || '' }, { preserveScroll: true })}>{action.label}</Btn>
                        </Td>
                    )}
                </tr>
            ))}
        </Table>
    );
}

/** جدول إداري عام: عنوان، مرشحات (GET)، أعمدة، صفوف مرقّمة، إجراء للصف، جدول ثانٍ اختياري. */
export default function TablePage({ title, sub, columns, rows, filters, back, links, row_action, second }: any) {
    const url = typeof window !== 'undefined' ? window.location.pathname : '';
    const qs = typeof window !== 'undefined' ? Object.fromEntries(new URLSearchParams(window.location.search)) : {};
    const [f, setF] = useState<any>(qs);
    return (
        <>
            <Head title={title} />
            <PageHead title={title} sub={sub} actions={<>{back && <Btn href={back} variant="soft">عودة</Btn>}{(links || []).map((l: any) => <Btn key={l.url} href={l.url} variant="soft">{l.label}</Btn>)}</>} />
            {filters?.length > 0 && (
                <form onSubmit={(e) => { e.preventDefault(); router.get(url, f); }} className="mb-4 flex flex-wrap items-end gap-3 rounded-2xl border border-line bg-white p-3">
                    {filters.map((x: any) => (
                        <label key={x.name} className="text-sm font-semibold">{x.label}
                            {x.type === 'select' ? <Select value={f[x.name] || ''} onChange={(e: any) => setF({ ...f, [x.name]: e.target.value })}><option value="">الكل</option>{x.options.map((o: any) => <option key={o.value} value={o.value}>{o.label}</option>)}</Select>
                                : <Input value={f[x.name] || ''} onChange={(e: any) => setF({ ...f, [x.name]: e.target.value })} />}
                        </label>
                    ))}
                    <Btn type="submit" variant="soft">تصفية</Btn>
                </form>
            )}
            <Rows columns={columns} rows={rows} action={row_action} />
            <Pager links={rows.links} />
            {second && <><h2 className="mb-2 mt-8 text-xl font-bold text-deep">{second.title}</h2><Rows columns={second.columns} rows={second.rows} /></>}
        </>
    );
}
