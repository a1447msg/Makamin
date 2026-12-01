import { Head } from '@inertiajs/react';
import { Alert, Badge, Card, Empty, PageHead, Progress } from '../../components/ui';

export default function Home({ children, note }: any) {
    return (
        <>
            <Head title="متابعة الأبناء" />
            <PageHead title="متابعة الأبناء" />
            <Alert tone="info" className="mb-4">{note}</Alert>
            {!children.length ? <Empty>لا ارتباط موثقًا بقاصر.</Empty> : <div className="grid gap-4 md:grid-cols-2">{children.map((c: any) => (
                <Card key={c.name}><h2 className="font-bold text-deep">{c.name}</h2><Badge>{c.status}</Badge>{c.percent !== null && <><p className="mt-2 text-sm">أنجز {c.done} من {c.total}</p><Progress value={c.percent} /></>}</Card>
            ))}</div>}
        </>
    );
}
