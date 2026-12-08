import { Head, Link } from '@inertiajs/react';
import { login } from '@/routes';

// Placeholder until Phase 9 (public calendar).
export default function Welcome() {
    return (
        <>
            <Head title="Sala Libre" />
            <div className="flex min-h-screen flex-col items-center justify-center gap-4 p-6">
                <h1 className="text-2xl font-semibold">Sala Libre</h1>
                <p className="text-sm text-muted-foreground">
                    Aquí estará el calendario público de salas.
                </p>
                <Link href={login()} className="text-sm underline">
                    Acceso administradores
                </Link>
            </div>
        </>
    );
}
