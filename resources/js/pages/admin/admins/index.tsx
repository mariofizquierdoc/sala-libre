import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { create, edit, index, status } from '@/routes/admin/admins';

type Admin = {
    id: number;
    name: string;
    email: string;
    is_active: boolean;
    must_change_password: boolean;
    is_self: boolean;
};

export default function AdminsIndex({ admins }: { admins: Admin[] }) {
    const setActive = (admin: Admin, active: boolean) => {
        router.patch(
            status(admin.id).url,
            { is_active: active },
            {
                preserveScroll: true,
                onError: (errors) => {
                    toast.error(
                        errors.is_active ?? 'No se pudo cambiar el estado.',
                    );
                },
            },
        );
    };

    return (
        <>
            <Head title="Administradores" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Administradores"
                        description="Todas las personas de esta lista pueden gestionar reservas, salas y administradores."
                    />
                    <Button asChild>
                        <Link href={create()}>
                            <Plus />
                            Nuevo administrador
                        </Link>
                    </Button>
                </div>

                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/50 text-left text-muted-foreground">
                            <tr>
                                <th className="px-4 py-2 font-medium">
                                    Nombre
                                </th>
                                <th className="px-4 py-2 font-medium">
                                    Correo electrónico
                                </th>
                                <th className="px-4 py-2 font-medium">
                                    Estado
                                </th>
                                <th className="px-4 py-2" />
                            </tr>
                        </thead>
                        <tbody>
                            {admins.map((admin) => (
                                <tr key={admin.id} className="border-t">
                                    <td className="px-4 py-3">
                                        {admin.name}
                                        {admin.is_self && (
                                            <span className="ml-2 text-muted-foreground">
                                                (tú)
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-4 py-3">{admin.email}</td>
                                    <td className="space-x-2 px-4 py-3">
                                        {admin.is_active ? (
                                            <Badge>Activo</Badge>
                                        ) : (
                                            <Badge variant="secondary">
                                                Inactivo
                                            </Badge>
                                        )}
                                        {admin.must_change_password && (
                                            <Badge variant="outline">
                                                Contraseña temporal pendiente
                                            </Badge>
                                        )}
                                    </td>
                                    <td className="px-4 py-3">
                                        <div className="flex justify-end gap-2">
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                asChild
                                            >
                                                <Link href={edit(admin.id)}>
                                                    <Pencil />
                                                    Editar
                                                </Link>
                                            </Button>
                                            {!admin.is_self &&
                                                (admin.is_active ? (
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            setActive(
                                                                admin,
                                                                false,
                                                            )
                                                        }
                                                    >
                                                        Desactivar
                                                    </Button>
                                                ) : (
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            setActive(
                                                                admin,
                                                                true,
                                                            )
                                                        }
                                                    >
                                                        Activar
                                                    </Button>
                                                ))}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

AdminsIndex.layout = {
    breadcrumbs: [{ title: 'Administradores', href: index() }],
};
