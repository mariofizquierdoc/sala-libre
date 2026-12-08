import { Form, Head, Link } from '@inertiajs/react';
import AdminUserController from '@/actions/App/Http/Controllers/Admin/AdminUserController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/admin/admins';

type Props = {
    admin: { id: number; name: string; email: string } | null;
    passwordRules: string;
};

export default function AdminForm({ admin, passwordRules }: Props) {
    const isEdit = admin !== null;
    const action = isEdit
        ? AdminUserController.update.form(admin.id)
        : AdminUserController.store.form();

    return (
        <>
            <Head
                title={isEdit ? 'Editar administrador' : 'Nuevo administrador'}
            />

            <div className="max-w-xl space-y-6 p-4">
                <Heading
                    title={
                        isEdit ? 'Editar administrador' : 'Nuevo administrador'
                    }
                    description={
                        isEdit
                            ? 'Cambia el nombre o el correo. También puedes asignar una contraseña temporal nueva.'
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
                                    defaultValue={admin?.name}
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
                                    defaultValue={admin?.email}
                                    required
                                    autoComplete="off"
                                />
                                <InputError message={errors.email} />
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

AdminForm.layout = {
    breadcrumbs: [{ title: 'Administradores', href: index() }],
};
