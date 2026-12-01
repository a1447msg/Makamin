import { Head, router, useForm } from '@inertiajs/react';
import { Alert, Badge, Btn, Card, Empty, PageHead } from '../../components/ui';

const srcTone: any = { beneficiary: 'info', practitioner: 'ok', performance: 'gold', ai_draft: 'warn' };
export default function Report({ report, labels, shareable }: any) {
    const f = useForm<any>({ fields: ['name'], days: 14 });
    const d = report?.data;
    const na = <span className="text-stone-500">غير متوفر</span>;
    return (
        <>
            <Head title="تقريري" />
            <PageHead title="بطاقة مكامن والتقرير" sub="تقرير عربي قابل للطباعة. الناقص يظهر «غير متوفر» ولا يُستكمل بالتخمين." actions={<><Btn onClick={() => router.post('/report/build')}>تحديث التقرير</Btn>{report && <Btn variant="soft" href="/report/pdf" as="a" target="_blank">PDF</Btn>}</>} />
            {!d ? <Empty>لم يُنشأ تقرير بعد. اضغط «تحديث التقرير».</Empty> : (
                <div className="space-y-4">
                    <Alert tone={report.status === 'reviewed' ? 'ok' : 'warn'}>{report.status === 'reviewed' ? `تمت المراجعة بواسطة ${report.reviewer} بتاريخ ${report.reviewed_at}` : 'مسودة بانتظار مراجعة المرشد.'}</Alert>
                    <Card><h2 className="mb-2 font-bold text-deep">الأدوات والنتائج ومصادرها</h2>{d.instruments.length ? d.instruments.map((i: any, k: number) => (
                        <p key={k} className="mb-2"><b>{i.name}</b> — {i.kind} — الإصدار: {i.version ?? 'غير معروف'} — {i.review_status}<br />{i.tendencies?.length ? <>الميول كما تصفها الأداة: {i.tendencies.join('، ')}</> : i.result_text ? <>النتيجة كما وردت: {i.result_text}</> : na}</p>
                    )) : na}<p className="text-sm text-stone-600">{d.tendency_note}</p></Card>
                    <Card><h2 className="mb-2 font-bold text-deep">شواهد مؤيدة</h2>{d.evidence_supporting.length ? d.evidence_supporting.map((e: any, k: number) => <p key={k}>• {e.title}: {e.body} <Badge tone={srcTone[e.source]}>{labels[e.source]}</Badge></p>) : na}</Card>
                    <Card><h2 className="mb-2 font-bold text-deep">شواهد مخالفة</h2>{d.evidence_contradicting.length ? d.evidence_contradicting.map((e: any, k: number) => <p key={k}>• {e.title}: {e.body} <Badge tone={srcTone[e.source]}>{labels[e.source]}</Badge></p>) : <span className="text-stone-500">لا توجد شواهد مخالفة مسجلة</span>}</Card>
                    <Card><h2 className="mb-2 font-bold text-deep">مهارات مثبتة / تحتاج تنمية</h2><p>مثبتة: {d.proven_skills.length ? d.proven_skills.join('، ') : na}</p><p>تحتاج تنمية: {d.skills_to_develop?.length ? d.skills_to_develop.join('، ') : na}</p></Card>
                    <Card><h2 className="mb-2 font-bold text-deep">أدوار للتجربة وأسبابها</h2>{d.role_suggestions.length ? d.role_suggestions.map((t: any, k: number) => <p key={k}>• {t.role} — {t.readiness || 'قيد المراجعة'} {t.reason && `— ${t.reason}`}</p>) : na}</Card>
                    <Card><h2 className="mb-2 font-bold text-deep">خطة 30 يومًا</h2>{d.plan_30_days ? <p>الهدف: {d.plan_30_days.goal}<br />الممارسة: {d.plan_30_days.practice || 'غير متوفر'}<br />الموعد: {d.plan_30_days.due_on || 'غير متوفر'}</p> : na}</Card>
                    <Alert tone="gold"><b>حدود الاستنتاج:</b> {d.limits}</Alert>
                    <Card>
                        <h2 className="mb-2 font-bold text-deep">مشاركة اختيارية</h2>
                        {report.share ? <><p>رابط مشاركة نشط حتى {report.share.expires_at}.</p><Btn className="mt-2" variant="danger" onClick={() => router.delete('/report/share')}>إلغاء الرابط</Btn></> : (
                            <form onSubmit={(e) => { e.preventDefault(); f.post('/report/share'); }} className="space-y-2">
                                <p className="text-sm">اختر الحقول التي تشاركها فقط، ولا يُنشر التقرير كاملًا:</p>
                                <div className="flex flex-wrap gap-3">{Object.entries(shareable).map(([k, l]: any) => <label key={k} className="flex items-center gap-2"><input type="checkbox" className="size-4 accent-[#0C8B72]" checked={f.data.fields.includes(k)} onChange={(e) => f.setData('fields', e.target.checked ? [...f.data.fields, k] : f.data.fields.filter((x: string) => x !== k))} />{l}</label>)}</div>
                                <label className="block text-sm">مدة الصلاحية (أيام): <input type="number" min={1} max={90} value={f.data.days} onChange={(e) => f.setData('days', +e.target.value)} className="w-20 rounded-lg border border-line px-2 py-1" /></label>
                                <Btn type="submit" variant="soft" disabled={!f.data.fields.length}>إنشاء رابط مشاركة</Btn>
                            </form>
                        )}
                    </Card>
                </div>
            )}
        </>
    );
}
