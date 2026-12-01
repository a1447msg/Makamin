import { Head, Link } from '@inertiajs/react';
import { Alert, Card, Empty } from '../../components/ui';

export default function Library({ units }: any) {
    return (
        <div className="mx-auto max-w-5xl px-4 py-10">
            <Head title="المكتبة" />
            <h1 className="mb-2 text-3xl font-bold text-deep">المكتبة: دروس مقروءة كاملة</h1>
            <p className="mb-5 max-w-3xl text-stone-700">دروس مكامن التأسيسية بنصها الكامل ومثالها وتطبيقها، تقرأها هنا دون حساب. لإثبات الفهم وتسجيل التقدم ادخل رحلتك. للمراجع والمصادر وما قُرئ منها وما لم يُتح، انظر صفحة <Link href="/sources" className="font-bold text-primary underline">المراجع والمصادر</Link>.</p>
            <Alert tone="gold" className="mb-6">صياغات تعليمية أصلية من فريق مكامن، ليست نصوصًا مقتبسة ولا معتمدة رسميًا من الدكتور رضا الحديثي أو أكاديمية 4Talents.</Alert>
            {!units.length ? <Empty>لا دروس منشورة.</Empty> : (
                <div className="grid gap-4 md:grid-cols-2">{units.map((u: any) => (
                    <Link key={u.key} href={`/library/${u.key}`}><Card className="card-hover flex h-full items-start gap-3"><span className="grid size-10 shrink-0 place-items-center rounded-full bg-deep font-bold text-white">{u.lesson_no}</span><div><h2 className="text-lg font-bold text-deep">{u.title}</h2><p className="mt-1 text-stone-700">{u.objective}</p><p className="mt-1 text-sm text-stone-500">≈ {u.minutes} دقيقة</p></div></Card></Link>
                ))}</div>
            )}
        </div>
    );
}
