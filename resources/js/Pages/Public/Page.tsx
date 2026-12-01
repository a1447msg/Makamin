import { Head } from '@inertiajs/react';
import { Card, Mark } from '../../components/ui';

export default function Page({ title, blocks }: any) {
    return (
        <div className="mx-auto max-w-4xl px-4 py-10">
            <Head title={title} />
            <h1 className="mb-6 text-3xl font-bold text-deep">{title}</h1>
            <div className="space-y-5">
                {(blocks || []).filter((b: any) => b.visible !== false).map((b: any, i: number) => (
                    <Card key={i}>
                        <h2 className="mb-2 text-xl font-bold text-deep">{b.title}</h2>
                        {b.type === 'owner' ? <div className="flex items-center gap-4"><Mark size={52} /><div><p className="font-bold">{b.text}</p><p>{b.org}</p></div></div>
                            : b.type === 'links' ? <ul className="list-disc ps-6">{b.items.map((l: any) => <li key={l.href}><a className="text-primary underline" href={l.href} target="_blank" rel="noopener noreferrer">{l.label}</a></li>)}</ul>
                                : <p className="whitespace-pre-line leading-8">{b.text}</p>}
                    </Card>
                ))}
            </div>
        </div>
    );
}
