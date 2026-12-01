import { Head, Link } from '@inertiajs/react';
import { Card, Empty, PageHead } from '../../components/ui';

export default function Notifications({ items }: any) {
    return (
        <>
            <Head title="الإشعارات" />
            <PageHead title="الإشعارات" />
            {!items.length ? <Empty>لا إشعارات.</Empty> : <div className="space-y-2">{items.map((n: any) => <Card key={n.id}><b>{n.title}</b>{n.body && <p>{n.body}</p>}{n.url && <Link href={n.url} className="text-primary underline">فتح</Link>}</Card>)}</div>}
        </>
    );
}
