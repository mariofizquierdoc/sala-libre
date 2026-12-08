import { Head, Link, router } from '@inertiajs/react';
import { ChevronDown, Pencil, Plus, RotateCcw, Trash2 } from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { create, destroy, edit, index, restore } from '@/routes/admin/rooms';

export type RoomRow = {
    id: number;
    name: string;
    color: string;
    description: string | null;
    future_bookings_count: number;
};

function Swatch({ color }: { color: string }) {
    return (
        <span
            className="inline-block size-4 shrink-0 rounded-full"
            style={{ backgroundColor: color }}
            aria-hidden
        />
    );
}

function reservas(n: number): string {
    return n === 1 ? '1 reserva futura' : `${n} reservas futuras`;
}

export default function RoomsIndex({
    rooms,
    hiddenRooms,
}: {
    rooms: RoomRow[];
    hiddenRooms: RoomRow[];
}) {
    const [toDelete, setToDelete] = useState<RoomRow | null>(null);

    const confirmDelete = () => {
        if (!toDelete) {
            return;
        }

        router.delete(destroy(toDelete.id).url, {
            preserveScroll: true,
            onFinish: () => setToDelete(null),
        });
    };

    return (
        <>
            <Head title="Salas" />

            <div className="space-y-6 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title="Salas"
                        description="Las salas que se pueden reservar. Cada una tiene su color en el calendario."
                    />
                    <Button asChild>
                        <Link href={create()}>
                            <Plus />
                            Nueva sala
                        </Link>
                    </Button>
                </div>

                {rooms.length === 0 ? (
                    <p className="rounded-lg border p-6 text-sm text-muted-foreground">
                        Aún no hay salas. Crea la primera para empezar a
                        reservar.
                    </p>
                ) : (
                    <ul className="divide-y rounded-lg border">
                        {rooms.map((room) => (
                            <li
                                key={room.id}
                                className="flex flex-wrap items-center gap-3 px-4 py-3"
                            >
                                <Swatch color={room.color} />
                                <div className="min-w-0 flex-1">
                                    <p className="font-medium">{room.name}</p>
                                    {room.description && (
                                        <p className="truncate text-sm text-muted-foreground">
                                            {room.description}
                                        </p>
                                    )}
                                </div>
                                <span className="text-sm text-muted-foreground">
                                    {reservas(room.future_bookings_count)}
                                </span>
                                <div className="flex gap-2">
                                    <Button variant="ghost" size="sm" asChild>
                                        <Link href={edit(room.id)}>
                                            <Pencil />
                                            Editar
                                        </Link>
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => setToDelete(room)}
                                    >
                                        <Trash2 />
                                        Eliminar
                                    </Button>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}

                {hiddenRooms.length > 0 && (
                    <Collapsible>
                        <CollapsibleTrigger asChild>
                            <Button variant="ghost" size="sm" className="group">
                                <ChevronDown className="transition-transform group-data-[state=open]:rotate-180" />
                                Salas eliminadas ({hiddenRooms.length})
                            </Button>
                        </CollapsibleTrigger>
                        <CollapsibleContent>
                            <ul className="mt-2 divide-y rounded-lg border">
                                {hiddenRooms.map((room) => (
                                    <li
                                        key={room.id}
                                        className="flex flex-wrap items-center gap-3 px-4 py-3 text-muted-foreground"
                                    >
                                        <Swatch color={room.color} />
                                        <p className="flex-1">{room.name}</p>
                                        <span className="text-sm">
                                            {reservas(
                                                room.future_bookings_count,
                                            )}{' '}
                                            ocultas
                                        </span>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() =>
                                                router.post(
                                                    restore(room.id).url,
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            <RotateCcw />
                                            Restaurar
                                        </Button>
                                    </li>
                                ))}
                            </ul>
                        </CollapsibleContent>
                    </Collapsible>
                )}
            </div>

            <Dialog
                open={toDelete !== null}
                onOpenChange={(open) => !open && setToDelete(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            ¿Eliminar la sala «{toDelete?.name}»?
                        </DialogTitle>
                        <DialogDescription>
                            La sala dejará de aparecer en el calendario y en el
                            formulario de reservas.{' '}
                            {toDelete &&
                                toDelete.future_bookings_count > 0 &&
                                `Sus ${reservas(toDelete.future_bookings_count)} se ocultarán. `}
                            Las reservas pasadas seguirán visibles como
                            historial. Puedes restaurarla en cualquier momento.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button variant="ghost">Cancelar</Button>
                        </DialogClose>
                        <Button variant="destructive" onClick={confirmDelete}>
                            Eliminar sala
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

RoomsIndex.layout = {
    breadcrumbs: [{ title: 'Salas', href: index() }],
};
