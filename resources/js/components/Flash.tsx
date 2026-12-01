import { usePage } from '@inertiajs/react';
import { Alert } from './ui';

export default function Flash() {
    const { flash, errors }: any = usePage().props;
    const first = errors && Object.values(errors)[0];
    return (
        <div className="space-y-2">
            {flash?.success && <Alert tone="ok">{flash.success}</Alert>}
            {flash?.error && <Alert tone="danger">{flash.error}</Alert>}
            {flash?.warning && <Alert tone="warn">{flash.warning}</Alert>}
            {first && !flash?.error && <Alert tone="danger">{String(first)}</Alert>}
        </div>
    );
}
