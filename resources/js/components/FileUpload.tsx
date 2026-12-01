import axios from 'axios';
import { useState } from 'react';
import { Alert } from './ui';

/** يرفع إلى تخزين خاص؛ يعيد معرف الملف فقط. */
export default function FileUpload({ purpose, value, onChange }: { purpose: string; value?: any; onChange: (id: number | null) => void }) {
    const [name, setName] = useState<string | null>(null);
    const [err, setErr] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const pick = async (e: any) => {
        const file = e.target.files?.[0];
        if (!file) return;
        setBusy(true); setErr(null);
        const fd = new FormData();
        fd.append('file', file); fd.append('purpose', purpose);
        try {
            const r = await axios.post('/files', fd);
            setName(r.data.name); onChange(r.data.id);
        } catch (ex: any) {
            setErr(ex.response?.data?.message || 'تعذر رفع الملف (الأنواع المسموحة: PDF، صور، DOCX، TXT حتى 5 ميغابايت).');
        } finally { setBusy(false); }
    };
    return (
        <div>
            <input type="file" onChange={pick} accept=".pdf,.png,.jpg,.jpeg,.docx,.txt" className="block w-full text-sm file:me-3 file:rounded-lg file:border-0 file:bg-deep file:px-4 file:py-2 file:text-white" />
            {busy && <p className="mt-1 text-sm">جارٍ الرفع…</p>}
            {name && <p className="mt-1 text-sm text-primary">تم رفع: {name}</p>}
            {!name && value && <p className="mt-1 text-sm text-primary">ملف مرفق سابقًا</p>}
            {err && <Alert tone="danger" className="mt-2">{err}</Alert>}
        </div>
    );
}
