import { createInertiaApp } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';

const appName = import.meta.env.VITE_APP_NAME || 'Workboard';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: (name) => (name.startsWith('auth/') ? null : AppLayout),
    progress: {
        color:
            (typeof document !== 'undefined' &&
                getComputedStyle(document.documentElement)
                    .getPropertyValue('--accent')
                    .trim()) ||
            '#A6C8F6',
    },
});
