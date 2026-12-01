import { Link } from '@inertiajs/react';
import { ReactNode } from 'react';

export const cx = (...a: any[]) => a.filter(Boolean).join(' ');

export function Mark({ size = 40, tone = 'dark' }: { size?: number; tone?: 'dark' | 'light' }) {
    const c = tone === 'dark' ? ['#0B4B40', '#0C8B72', '#3FA68F', '#17695A'] : ['#F6F3EB', '#9FD8C9', '#CFE9E1', '#BFDDD4'];
    const gap = tone === 'dark' ? '#F6F3EB' : '#0B4B40';
    return (
        <svg width={size} height={size} viewBox="0 0 64 64" aria-hidden="true" focusable="false">
            <g stroke={gap} strokeWidth="2.5" strokeLinejoin="round">
                <path d="M32 32 L32 6 A26 26 0 0 1 58 32 Z" fill={c[0]} />
                <path d="M32 32 L58 32 A26 26 0 0 1 32 58 Z" fill={c[1]} />
                <path d="M32 32 L32 58 A26 26 0 0 1 6 32 Z" fill={c[2]} />
                <path d="M32 32 L6 32 A26 26 0 0 1 32 6 Z" fill={c[3]} />
            </g>
            <circle cx="32" cy="32" r="7" fill="#C58A2D" stroke={gap} strokeWidth="2" />
        </svg>
    );
}

export function Card({ children, className, as: T = 'div' }: any) {
    return <T className={cx('rounded-2xl border border-line bg-white p-5 shadow-sm', className)}>{children}</T>;
}

const btn = {
    primary: 'bg-primary text-white hover:bg-deep',
    deep: 'bg-deep text-ivory hover:bg-ink',
    ghost: 'border border-deep text-deep hover:bg-deep hover:text-white',
    danger: 'bg-danger text-white hover:opacity-90',
    soft: 'bg-ivory text-deep border border-line hover:bg-white',
};
export function Btn({ children, href, onClick, variant = 'primary', type = 'button', disabled, className, method, as, ...rest }: any) {
    const c = cx('inline-flex items-center justify-center gap-2 rounded-xl px-5 py-2.5 font-semibold transition disabled:opacity-50 min-h-11', (btn as any)[variant], className);
    if (href) return <Link href={href} method={method} as={as} className={c} {...rest}>{children}</Link>;
    return <button type={type} onClick={onClick} disabled={disabled} className={c} {...rest}>{children}</button>;
}

const tones: any = {
    ok: 'bg-emerald-50 text-emerald-900 border-emerald-200', warn: 'bg-amber-50 text-amber-900 border-amber-200',
    danger: 'bg-red-50 text-red-900 border-red-200', info: 'bg-sky-50 text-sky-900 border-sky-200', mute: 'bg-stone-100 text-stone-700 border-stone-200',
    gold: 'bg-[#FBF3E2] text-[#6B4510] border-[#E8D3A5]',
};
export function Badge({ tone = 'mute', children }: any) {
    return <span className={cx('inline-block rounded-full border px-3 py-0.5 text-sm font-medium', tones[tone])}>{children}</span>;
}
export function Alert({ tone = 'info', children, className }: any) {
    return <div role={tone === 'danger' ? 'alert' : 'status'} className={cx('rounded-xl border px-4 py-3', tones[tone], className)}>{children}</div>;
}

export const inputCls = 'w-full rounded-xl border border-line bg-white px-4 py-2.5 text-ink placeholder:text-stone-400 focus:border-primary min-h-11';

export function Field({ label, error, help, children, required }: any) {
    return (
        <label className="block">
            <span className="mb-1 block font-semibold text-deep">{label}{required && <span className="text-danger"> *</span>}</span>
            {children}
            {help && <span className="mt-1 block text-sm text-stone-600">{help}</span>}
            {error && <span role="alert" className="mt-1 block text-sm font-medium text-danger">{error}</span>}
        </label>
    );
}
export const Input = (p: any) => <input {...p} className={cx(inputCls, p.className)} />;
export const Textarea = (p: any) => <textarea rows={4} {...p} className={cx(inputCls, p.className)} />;
export const Select = ({ children, ...p }: any) => <select {...p} className={cx(inputCls, p.className)}>{children}</select>;

export function PageHead({ title, sub, actions }: { title: string; sub?: ReactNode; actions?: ReactNode }) {
    return (
        <div className="mb-6 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 className="text-2xl font-bold text-deep md:text-3xl">{title}</h1>
                {sub && <p className="mt-1 max-w-3xl text-stone-700">{sub}</p>}
            </div>
            {actions && <div className="flex flex-wrap gap-2">{actions}</div>}
        </div>
    );
}

export function Progress({ value, label }: { value: number; label?: string }) {
    return (
        <div>
            <div className="h-3 w-full overflow-hidden rounded-full bg-stone-200" role="progressbar" aria-valuenow={value} aria-valuemin={0} aria-valuemax={100} aria-label={label || 'نسبة الإنجاز'}>
                <div className="h-full rounded-full bg-primary transition-all" style={{ width: `${value}%` }} />
            </div>
        </div>
    );
}

export function Table({ head, children }: any) {
    return (
        <div className="overflow-x-auto rounded-2xl border border-line bg-white">
            <table className="w-full text-start">
                <thead className="bg-ivory text-deep"><tr>{head.map((h: any, i: number) => <th key={i} className="px-4 py-3 text-start font-semibold">{h}</th>)}</tr></thead>
                <tbody className="divide-y divide-line">{children}</tbody>
            </table>
        </div>
    );
}
export const Td = ({ children, className }: any) => <td className={cx('px-4 py-3 align-top', className)}>{children}</td>;

export function Empty({ children }: any) {
    return <div className="rounded-2xl border border-dashed border-line bg-white/60 p-8 text-center text-stone-600">{children}</div>;
}

export const dir = (a: any) => a;
