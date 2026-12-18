import { usePage } from '@inertiajs/vue3';

export function u(path: string): string {
    return `${usePage().props.base ?? ''}${path}`;
}
