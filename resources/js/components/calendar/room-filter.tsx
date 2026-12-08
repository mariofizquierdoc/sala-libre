import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import type { RoomOption } from '@/types/calendar';

type Props = {
    rooms: RoomOption[];
    hasDeletedRooms: boolean;
    visibleRoomIds: Set<number>;
    showDeleted: boolean;
    onToggleRoom: (id: number, visible: boolean) => void;
    onSetAll: (visible: boolean) => void;
    onShowDeletedChange: (visible: boolean) => void;
};

/**
 * Room checkboxes with color swatches; doubles as the calendar legend.
 */
export function RoomFilter({
    rooms,
    hasDeletedRooms,
    visibleRoomIds,
    showDeleted,
    onToggleRoom,
    onSetAll,
    onShowDeletedChange,
}: Props) {
    const allVisible = rooms.every((r) => visibleRoomIds.has(r.id));

    return (
        <fieldset className="flex flex-col gap-3">
            <div className="flex items-center justify-between gap-2">
                <legend className="text-sm font-semibold">Salas</legend>
                {rooms.length > 1 && (
                    <Button
                        type="button"
                        variant="link"
                        size="sm"
                        className="h-auto p-0 text-xs"
                        onClick={() => onSetAll(!allVisible)}
                    >
                        {allVisible ? 'Ocultar todas' : 'Mostrar todas'}
                    </Button>
                )}
            </div>

            {rooms.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    Aún no hay salas configuradas.
                </p>
            )}

            <ul className="flex flex-col gap-2">
                {rooms.map((room) => {
                    const id = `room-filter-${room.id}`;

                    return (
                        <li key={room.id} className="flex items-center gap-2">
                            <Checkbox
                                id={id}
                                checked={visibleRoomIds.has(room.id)}
                                onCheckedChange={(checked) =>
                                    onToggleRoom(room.id, checked === true)
                                }
                                style={{
                                    borderColor: room.color,
                                    backgroundColor: visibleRoomIds.has(room.id)
                                        ? room.color
                                        : undefined,
                                }}
                            />
                            <Label
                                htmlFor={id}
                                className="cursor-pointer font-normal"
                            >
                                {room.name}
                            </Label>
                        </li>
                    );
                })}

                {hasDeletedRooms && (
                    <li className="flex items-center gap-2 border-t pt-2">
                        <Checkbox
                            id="room-filter-deleted"
                            checked={showDeleted}
                            onCheckedChange={(checked) =>
                                onShowDeletedChange(checked === true)
                            }
                        />
                        <Label
                            htmlFor="room-filter-deleted"
                            className="cursor-pointer font-normal text-muted-foreground"
                        >
                            Salas eliminadas (historial)
                        </Label>
                    </li>
                )}
            </ul>
        </fieldset>
    );
}
