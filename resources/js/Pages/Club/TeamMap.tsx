import { Head, useForm } from '@inertiajs/react';
import { Alert, Btn, Card, Input, PageHead } from '../../components/ui';

const cols: any[] = [['member', 'العضو'], ['role', 'دوره'], ['evidence', 'الشواهد'], ['skills', 'المهارات'], ['time', 'الوقت المتاح'], ['task', 'المهمة المسندة'], ['development', 'التطوير اللازم']];
export default function TeamMap({ club, rows, uncovered, members }: any) {
    const f = useForm<any>({ rows: rows.length ? rows : members.map((m: string) => ({ member: m })) });
    const set = (i: number, k: string, v: string) => f.setData('rows', f.data.rows.map((r: any, j: number) => (j === i ? { ...r, [k]: v } : r)));
    return (
        <>
            <Head title="خريطة الفريق" />
            <PageHead title="خريطة فريق النادي" sub={club.name} />
            <form onSubmit={(e) => { e.preventDefault(); f.post('/club/team-map'); }}>
                <div className="space-y-3">{f.data.rows.map((r: any, i: number) => (
                    <Card key={i}><div className="grid gap-2 md:grid-cols-4">{cols.map(([k, l]) => <label key={k} className="block text-sm"><span className="font-semibold">{l}</span><Input value={r[k] || ''} onChange={(e: any) => set(i, k, e.target.value)} /></label>)}</div></Card>
                ))}</div>
                <div className="mt-3 flex gap-2"><Btn variant="soft" onClick={() => f.setData('rows', [...f.data.rows, { member: '' }])}>إضافة صف</Btn><Btn type="submit">حفظ</Btn></div>
            </form>
            <Alert tone={uncovered.length ? 'warn' : 'ok'} className="mt-6"><b>الأدوار غير المغطاة:</b> {uncovered.length ? uncovered.join('، ') : 'كل الأدوار مغطاة.'}</Alert>
        </>
    );
}
