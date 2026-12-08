import { Head } from '@inertiajs/react';
import { calendar } from '@/routes/admin';

// Placeholder until Phase 10 (admin calendar).
export default function AdminCalendar() {
    return (
        <>
            <Head title="Calendario" />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <h1 className="text-xl font-semibold">Calendario</h1>
                <p className="text-sm text-muted-foreground">
                    Aquí estará el calendario de reservas.
                </p>
            </div>
        </>
    );
}

AdminCalendar.layout = {
    breadcrumbs: [
        {
            title: 'Calendario',
            href: calendar(),
        },
    ],
};
