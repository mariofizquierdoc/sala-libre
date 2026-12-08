import { Head, Link, router } from '@inertiajs/react';
import { Pencil, Plus } from 'lucide-react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { create, edit, index, status } from '@/routes/admin/users';

type UserRow = {
    id: number;
    name: string;
    email: string;
    role: 'admin' | 'user';
    role_label: string;
    is_active: boolean;
    must_change_password: boolean;
    is_self: boolean;
};

export default function UsersIndex({ users }: { users: UserRow[] }) {
    const setActive = (user: UserRow, active: boolean) => {
        router.patch(
            status(user.id).url,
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
            <Head title="Usuarios" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Usuarios"
                        description="Los administradores gestionan reservas, salas y usuarios. Los usuarios solo gestionan sus propias reservas."
                    />
                    <Button asChild>
                        <Link href={create()}>
                            <Plus />
                            Nuevo usuario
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
                                <th className="px-4 py-2 font-medium">Rol</th>
                                <th className="px-4 py-2 font-medium">
                                    Estado
                                </th>
                                <th className="px-4 py-2" />
                            </tr>
                        </thead>
                        <tbody>
                            {users.map((user) => (
                                <tr key={user.id} className="border-t">
                                    <td className="px-4 py-3">
                                        {user.name}
                                        {user.is_self && (
                                            <span className="ml-2 text-muted-foreground">
                                                (tú)
                                            </span>
                                        )}
                                    </td>
                                    <td className="px-4 py-3">{user.email}</td>
                                    <td className="px-4 py-3">
                                        <Badge
                                            variant={
                                                user.role === 'admin'
                                                    ? 'default'
                                                    : 'outline'
                                            }
                                        >
                                            {user.role_label}
                                        </Badge>
                                    </td>
                                    <td className="space-x-2 px-4 py-3">
                                        {user.is_active ? (
                                            <Badge>Activo</Badge>
                                        ) : (
                                            <Badge variant="secondary">
                                                Inactivo
                                            </Badge>
                                        )}
                                        {user.must_change_password && (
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
                                                <Link href={edit(user.id)}>
                                                    <Pencil />
                                                    Editar
                                                </Link>
                                            </Button>
                                            {!user.is_self &&
                                                (user.is_active ? (
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() =>
                                                            setActive(
                                                                user,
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
                                                                user,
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

UsersIndex.layout = {
    breadcrumbs: [{ title: 'Usuarios', href: index() }],
};
