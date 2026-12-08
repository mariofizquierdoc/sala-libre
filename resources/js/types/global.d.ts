import type { Auth } from '@/types/auth';
import type { OfficeConfig } from '@/types/office';

declare module 'react' {
    interface InputHTMLAttributes<T> {
        passwordrules?: string;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            sidebarOpen: boolean;
            office: OfficeConfig;
            [key: string]: unknown;
        };
    }
}
