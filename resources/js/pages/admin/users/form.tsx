import { Form, Head, Link } from '@inertiajs/react';
import UserController from '@/actions/App/Http/Controllers/Admin/UserController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index } from '@/routes/admin/users';

type Props = {
    user: {
        id: number;
        name: string;
        email: string;
        role: string;
        is_self: boolean;
    } | null;
    roles: { value: string; label: string }[];
    passwordRules: string;
};

export default function UserForm({ user, roles, passwordRules }: Props) {
    const isEdit = user !== null;
    const action = isEdit
        ? UserController.update.form(user.id)
        : UserController.store.form();
    const role = user?.role ?? 'user';

    return (
        <>
            <Head title={isEdit ? 'Editar usuario' : 'Nuevo usuario'} />

            <div className="max-w-xl space-y-6 p-4">
                <Heading
                    title={isEdit ? 'Editar usuario' : 'Nuevo usuario'}
                    description={
                        isEdit
                            ? 'Cambia el nombre, el correo o el rol. También puedes asignar una contraseña temporal nueva.'
                            : 'La persona deberá cambiar la contraseña temporal la primera vez que inicie sesión.'
                    }
                />

                <Form {...action} className="space-y-6">
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Nombre</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={user?.name}
                                    required
                                    autoComplete="off"
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="email">
                                    Correo electrónico
                                </Label>
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    defaultValue={user?.email}
                                    required
                                    autoComplete="off"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="role">Rol</Label>
                                {user?.is_self ? (
                                    <>
                                        <input
                                            type="hidden"
                                            name="role"
                                            value={role}
                                        />
                                        <Select value={role} disabled>
                                            <SelectTrigger id="role">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {roles.map((r) => (
                                                    <SelectItem
                                                        key={r.value}
                                                        value={r.value}
                                                    >
                                                        {r.label}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <p className="text-sm text-muted-foreground">
                                            No puedes cambiar tu propio rol.
                                        </p>
                                    </>
                                ) : (
                                    <>
                                        <Select name="role" defaultValue={role}>
                                            <SelectTrigger id="role">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {roles.map((r) => (
                                                    <SelectItem
                                                        key={r.value}
                                                        value={r.value}
                                                    >
                                                        {r.label}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <p className="text-sm text-muted-foreground">
                                            Los usuarios solo pueden crear y
                                            modificar sus propias reservas.
                                        </p>
                                    </>
                                )}
                                <InputError message={errors.role} />
                            </div>

                            <div className="space-y-4 rounded-lg border p-4">
                                <div>
                                    <p className="text-sm font-medium">
                                        {isEdit
                                            ? 'Restablecer contraseña temporal (opcional)'
                                            : 'Contraseña temporal'}
                                    </p>
                                    <p className="text-sm text-muted-foreground">
                                        Compártela con la persona por un medio
                                        seguro.
                                        {isEdit &&
                                            ' Déjalo en blanco para no cambiarla.'}
                                    </p>
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="password">
                                        Contraseña temporal
                                    </Label>
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        required={!isEdit}
                                        autoComplete="new-password"
                                        passwordrules={passwordRules}
                                    />
                                    <InputError message={errors.password} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="password_confirmation">
                                        Confirmar contraseña temporal
                                    </Label>
                                    <PasswordInput
                                        id="password_confirmation"
                                        name="password_confirmation"
                                        required={!isEdit}
                                        autoComplete="new-password"
                                        passwordrules={passwordRules}
                                    />
                                </div>
                            </div>

                            <div className="flex gap-2">
                                <Button disabled={processing}>Guardar</Button>
                                <Button variant="ghost" asChild>
                                    <Link href={index()}>Cancelar</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

UserForm.layout = {
    breadcrumbs: [{ title: 'Usuarios', href: index() }],
};
