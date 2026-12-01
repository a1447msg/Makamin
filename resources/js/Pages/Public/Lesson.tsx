import { Head, Link } from '@inertiajs/react';
import { Alert, Btn, Card } from '../../components/ui';

export default function Lesson({ unit, prev, next }: any) {
    return (
        <div className="mx-auto max-w-3xl px-4 py-10">
            <Head title={unit.title} />
            <Link href="/library" className="text-sm text-primary underline">← المكتبة</Link>
            <h1 className="mb-1 mt-2 text-3xl font-bold text-deep">{unit.no !== null ? `الدرس ${unit.no}: ` : ''}{unit.title}</h1>
            <p className="mb-4 text-stone-700">{unit.objective} <span className="text-sm text-stone-500">· ≈ {unit.minutes} دقيقة</span></p>
            <Card className="mb-4"><div className="prose-ar text-lg leading-9" dangerouslySetInnerHTML={{ __html: unit.body }} /></Card>
            {unit.example && <Card className="mb-4 border-s-4 border-s-primary bg-[#F2FAF7]"><h2 className="mb-1 font-bold text-deep">مثال</h2><p>{unit.example}</p></Card>}
            {unit.activity_prompt && <Card className="mb-4 border-s-4 border-s-gold bg-[#FFFBF2]"><h2 className="mb-1 font-bold text-deep">تطبيق</h2><p>{unit.activity_prompt}</p></Card>}
            <Alert tone="info" className="mb-4">لتسجيل إكمالك وحفظ تطبيقك وإثبات فهمك بسؤال الاستيعاب، افتح هذا الدرس داخل <Link href="/login" className="font-bold underline">رحلتك</Link>.</Alert>
            <p className="text-xs text-stone-500">المصدر: {unit.source} · الحقوق: {unit.rights} · الإصدار {unit.version}</p>
            <nav className="mt-6 flex justify-between">{prev ? <Link className="text-primary underline" href={`/library/${prev.key}`}>→ {prev.title}</Link> : <span />}{next ? <Link className="text-primary underline" href={`/library/${next.key}`}>{next.title} ←</Link> : <span />}</nav>
        </div>
    );
}
