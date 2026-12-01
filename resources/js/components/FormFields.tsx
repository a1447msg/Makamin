import { useState } from 'react';
import { Field, Input, Select, Textarea, cx } from './ui';
import FileUpload from './FileUpload';

/** يعكس منطق show_if في الخادم للعرض فقط؛ التحقق الحقيقي على الخادم. */
export function isVisible(f: any, data: any, ctx: any) {
    const c = f.show_if;
    if (!c) return true;
    const actual = c.field ? data[c.field] : ctx?.[c.context === 'track' ? 'track' : c.context];
    if ('equals' in c) return Array.isArray(actual) ? actual.map(String).includes(String(c.equals)) : String(actual ?? '') === String(c.equals);
    if (c.in) return Array.isArray(actual) ? actual.some((a: any) => c.in.map(String).includes(String(a))) : c.in.map(String).includes(String(actual ?? ''));
    return true;
}

export default function FormFields({ schema, data, setData, errors = {}, ctx = {}, disabled = false }: any) {
    return (
        <div className="space-y-8">
            {(schema?.sections || []).map((s: any) => {
                const fields = (s.fields || []).filter((f: any) => isVisible(f, { ...data, age_group: data.age_group ?? ctx.age_group }, { ...ctx, age_group: data.age_group ?? ctx.age_group }));
                if (!fields.length) return null;
                return (
                    <fieldset key={s.key || s.title} className="rounded-2xl border border-line bg-white p-5" disabled={disabled}>
                        <legend className="px-2 text-lg font-bold text-deep">{s.title}</legend>
                        <div className="mt-2 grid gap-5 md:grid-cols-2">
                            {fields.map((f: any) => (
                                <div key={f.key} className={cx(['textarea', 'checkbox_multi', 'consent', 'radio'].includes(f.type) && 'md:col-span-2')}>
                                    <FieldInput f={f} value={data[f.key]} onChange={(v: any) => setData(f.key, v)} error={errors[f.key] || errors[`data.${f.key}`]} />
                                </div>
                            ))}
                        </div>
                    </fieldset>
                );
            })}
        </div>
    );
}

function FieldInput({ f, value, onChange, error }: any) {
    const common = { required: !!f.required };
    if (f.type === 'consent') {
        return (
            <div>
                <label className="flex items-start gap-3 rounded-xl bg-ivory p-3">
                    <input type="checkbox" className="mt-1.5 size-5 accent-[#0C8B72]" checked={!!value} onChange={(e) => onChange(e.target.checked)} />
                    <span>{f.label}{f.required && <span className="text-danger"> *</span>}</span>
                </label>
                {error && <p role="alert" className="mt-1 text-sm font-medium text-danger">{error}</p>}
            </div>
        );
    }
    if (f.type === 'checkbox_multi') {
        const arr: string[] = Array.isArray(value) ? value : [];
        return (
            <fieldset>
                <legend className="mb-1 font-semibold text-deep">{f.label}{f.required && <span className="text-danger"> *</span>}</legend>
                <div className="flex flex-wrap gap-2">
                    {f.options.map((o: any) => (
                        <label key={o.value} className={cx('cursor-pointer rounded-full border px-4 py-1.5', arr.includes(o.value) ? 'border-primary bg-primary text-white' : 'border-line bg-white')}>
                            <input type="checkbox" className="sr-only" checked={arr.includes(o.value)} onChange={() => onChange(arr.includes(o.value) ? arr.filter((x) => x !== o.value) : [...arr, o.value])} />
                            {o.label}
                        </label>
                    ))}
                </div>
                {error && <p role="alert" className="mt-1 text-sm font-medium text-danger">{error}</p>}
            </fieldset>
        );
    }
    if (f.type === 'radio') {
        return (
            <fieldset>
                <legend className="mb-1 font-semibold text-deep">{f.label}{f.required && <span className="text-danger"> *</span>}</legend>
                {f.options.map((o: any) => (
                    <label key={o.value} className="me-4 inline-flex items-center gap-2"><input type="radio" name={f.key} checked={value === o.value} onChange={() => onChange(o.value)} className="size-4 accent-[#0C8B72]" />{o.label}</label>
                ))}
                {error && <p role="alert" className="mt-1 text-sm font-medium text-danger">{error}</p>}
            </fieldset>
        );
    }
    if (f.type === 'file') return <Field label={f.label} error={error} required={f.required}><FileUpload purpose="attachment" value={value} onChange={onChange} /></Field>;
    return (
        <Field label={f.label} error={error} help={f.help} required={f.required}>
            {f.type === 'textarea' ? <Textarea value={value ?? ''} onChange={(e: any) => onChange(e.target.value)} {...common} /> :
                f.type === 'select' ? (
                    <Select value={value ?? ''} onChange={(e: any) => onChange(e.target.value)} {...common}>
                        <option value="">— اختر —</option>
                        {f.options.map((o: any) => <option key={o.value} value={o.value}>{o.label}</option>)}
                    </Select>
                ) : (
                    <Input type={f.type === 'email' ? 'email' : f.type === 'number' ? 'number' : f.type === 'date' ? 'date' : f.type === 'phone' ? 'tel' : 'text'} dir={['email', 'phone', 'number'].includes(f.type) ? 'ltr' : undefined}
                        value={value ?? ''} onChange={(e: any) => onChange(e.target.value)} {...common} />
                )}
        </Field>
    );
}
