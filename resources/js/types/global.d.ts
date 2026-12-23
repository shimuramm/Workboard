declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            base: string;
            auth: {
                user: {
                    id: number;
                    name: string;
                    email: string;
                    isAdmin: boolean;
                } | null;
            };
            theme: {
                mode: 'light' | 'dark' | 'auto';
                accent: string;
                ink: string;
            };
            flash: { error: string | null };
            [key: string]: unknown;
        };
    }
}

export {};
