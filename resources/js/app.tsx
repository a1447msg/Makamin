import './bootstrap';
import '../css/app.css';
import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';
import AppLayout from './components/AppLayout';
import PublicLayout from './components/PublicLayout';
import AdminLayout from './components/AdminLayout';

createInertiaApp({
    title: (t) => (t ? `${t} | مكامن` : 'مكامن'),
    resolve: (name) => {
        const pages: any = import.meta.glob('./Pages/**/*.tsx', { eager: true });
        const page = pages[`./Pages/${name}.tsx`];
        if (!page) throw new Error(`Page not found: ${name}`);
        page.default.layout ??= (name.startsWith('Public/') || name.startsWith('Auth/'))
            ? (p: any) => <PublicLayout>{p}</PublicLayout>
            : name.startsWith('Admin/')
                ? (p: any) => <AdminLayout>{p}</AdminLayout>
                : (p: any) => <AppLayout>{p}</AppLayout>;
        return page;
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);
    },
    progress: { color: '#C58A2D' },
});
