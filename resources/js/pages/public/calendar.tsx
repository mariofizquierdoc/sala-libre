import { Head, Link, usePage } from '@inertiajs/react';
import { Filter, LogIn } from 'lucide-react';
import { useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import { BookingDetailsDialog } from '@/components/calendar/booking-details-dialog';
import { RoomCalendar } from '@/components/calendar/room-calendar';
import { RoomFilter } from '@/components/calendar/room-filter';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { useRoomFilter } from '@/hooks/use-room-filter';
import { login } from '@/routes';
import { calendar } from '@/routes/admin';
import { events } from '@/routes/api';
import type { RoomOption, SelectedEvent } from '@/types/calendar';

type Props = {
    rooms: RoomOption[];
    hasDeletedRooms: boolean;
};

export default function PublicCalendar({ rooms, hasDeletedRooms }: Props) {
    const filter = useRoomFilter(rooms);
    const [selected, setSelected] = useState<SelectedEvent | null>(null);
    // auth.user is null for guests (the shared type assumes a signed-in page).
    const signedIn = usePage().props.auth.user != null;
    const panelLabel = signedIn ? 'Ir al panel' : 'Acceso administradores';

    const filterPanel = (
        <RoomFilter
            rooms={rooms}
            hasDeletedRooms={hasDeletedRooms}
            visibleRoomIds={filter.visibleRoomIds}
            showDeleted={filter.showDeleted}
            onToggleRoom={filter.toggleRoom}
            onSetAll={filter.setAll}
            onShowDeletedChange={filter.setShowDeleted}
        />
    );

    return (
        <>
            <Head title="Calendario de salas" />

            <div className="flex h-dvh flex-col">
                <header className="flex items-center justify-between gap-4 border-b px-4 py-3">
                    <div className="flex items-center gap-2">
                        <AppLogoIcon className="size-6" />
                        <h1 className="text-lg font-semibold">Sala Libre</h1>
                    </div>

                    <div className="flex items-center gap-2">
                        <Sheet>
                            <SheetTrigger asChild>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    className="md:hidden"
                                >
                                    <Filter /> Salas
                                </Button>
                            </SheetTrigger>
                            <SheetContent side="left" className="p-4">
                                <SheetHeader className="p-0">
                                    <SheetTitle>Filtrar salas</SheetTitle>
                                </SheetHeader>
                                {filterPanel}
                            </SheetContent>
                        </Sheet>

                        <Button variant="ghost" size="sm" asChild>
                            <Link
                                href={signedIn ? calendar() : login()}
                                aria-label={panelLabel}
                            >
                                <LogIn />
                                <span className="hidden sm:inline">
                                    {panelLabel}
                                </span>
                            </Link>
                        </Button>
                    </div>
                </header>

                <div className="flex min-h-0 flex-1">
                    <aside className="hidden w-56 shrink-0 border-r p-4 md:block">
                        {filterPanel}
                    </aside>

                    <main className="min-h-0 min-w-0 flex-1 p-2 md:p-4">
                        <RoomCalendar
                            eventsUrl={events.url()}
                            visibleRoomIds={filter.visibleRoomIds}
                            showDeletedRooms={filter.showDeleted}
                            onEventClick={setSelected}
                        />
                    </main>
                </div>
            </div>

            <BookingDetailsDialog
                event={selected}
                onClose={() => setSelected(null)}
            />
        </>
    );
}
