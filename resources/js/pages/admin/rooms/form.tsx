import { Form, Head, Link, usePage } from '@inertiajs/react';
import { Check } from 'lucide-react';
import { useState } from 'react';
import RoomController from '@/actions/App/Http/Controllers/Admin/RoomController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import { index } from '@/routes/admin/rooms';

type Props = {
    room: {
        id: number;
        name: string;
        color: string;
        description: string | null;
    } | null;
    defaultColor: string;
};

export default function RoomForm({ room, defaultColor }: Props) {
    const { office } = usePage().props;
    const [color, setColor] = useState(defaultColor);
    const isEdit = room !== null;
    const action = isEdit
        ? RoomController.update.form(room.id)
        : RoomController.store.form();

    return (
        <>
            <Head title={isEdit ? 'Editar sala' : 'Nueva sala'} />

            <div className="max-w-xl space-y-6 p-4">
                <Heading title={isEdit ? 'Editar sala' : 'Nueva sala'} />

                <Form {...action} className="space-y-6">
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Nombre</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={room?.name}
                                    required
                                    maxLength={100}
                                    placeholder="Sala de juntas"
                                    autoComplete="off"
                                />
                                <InputError message={errors.name} />
                            </div>

                            <fieldset className="grid gap-2">
                                <legend className="mb-2 text-sm font-medium">
                                    Color en el calendario
                                </legend>
                                <input
                                    type="hidden"
                                    name="color"
                                    value={color}
                                />
                                <div
                                    className="flex flex-wrap gap-2"
                                    role="radiogroup"
                                    aria-label="Color"
                                >
                                    {office.roomColors.map((c) => (
                                        <button
                                            key={c}
                                            type="button"
                                            role="radio"
                                            aria-checked={color === c}
                                            aria-label={c}
                                            onClick={() => setColor(c)}
                                            className={cn(
                                                'flex size-9 items-center justify-center rounded-full ring-offset-2 ring-offset-background transition focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
                                                color === c &&
                                                    'ring-2 ring-foreground',
                                            )}
                                            style={{ backgroundColor: c }}
                                        >
                                            {color === c && (
                                                <Check className="size-4 text-white" />
                                            )}
                                        </button>
                                    ))}
                                </div>
                                <InputError message={errors.color} />
                            </fieldset>

                            <div className="grid gap-2">
                                <Label htmlFor="description">
                                    Descripción (opcional)
                                </Label>
                                <Textarea
                                    id="description"
                                    name="description"
                                    defaultValue={room?.description ?? ''}
                                    maxLength={500}
                                    placeholder="Capacidad, equipamiento, ubicación…"
                                />
                                <InputError message={errors.description} />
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

RoomForm.layout = {
    breadcrumbs: [{ title: 'Salas', href: index() }],
};
