import type {
    DateSelectArg,
    DateSpanApi,
    EventApi,
    EventDropArg,
} from '@fullcalendar/core';
import type {
    DateClickArg,
    EventResizeDoneArg,
} from '@fullcalendar/interaction';
import { Head, Link, usePage } from '@inertiajs/react';
import { DateTime } from 'luxon';
import { Plus } from 'lucide-react';
import { useMemo, useRef, useState } from 'react';
import { toast } from 'sonner';
import { BookingFormDialog } from '@/components/calendar/booking-form-dialog';
import { OverlapConfirmDialog } from '@/components/calendar/overlap-confirm-dialog';
import type { OverlapRequest } from '@/components/calendar/overlap-confirm-dialog';
import type { RoomCalendarHandle } from '@/components/calendar/room-calendar';
import { RoomCalendar } from '@/components/calendar/room-calendar';
import { RoomFilter } from '@/components/calendar/room-filter';
import { SeriesScopeDialog } from '@/components/calendar/series-scope-dialog';
import type { ScopeRequest } from '@/components/calendar/series-scope-dialog';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Sheet,
    SheetContent,
    SheetHeader,
    SheetTitle,
    SheetTrigger,
} from '@/components/ui/sheet';
import { usePrompt } from '@/hooks/use-prompt';
import { useRoomFilter } from '@/hooks/use-room-filter';
import type { ApiResult } from '@/lib/api';
import { apiRequest } from '@/lib/api';
import { maxSeriesEndDate, toDateAndTime } from '@/lib/office-time';
import { calendar } from '@/routes/admin';
import bookings from '@/routes/admin/api/bookings';
import rooms from '@/routes/admin/rooms';
import type {
    BookingDetail,
    BookingFormValues,
    EditScope,
    EventProps,
    RoomOption,
} from '@/types/calendar';
import type { OfficeConfig } from '@/types/office';

type Props = {
    rooms: RoomOption[];
    hasDeletedRooms: boolean;
};

type FormState = {
    key: number;
    initial: BookingFormValues;
    detail: BookingDetail | null;
};

type Message = { message: string };

export default function AdminCalendar({
    rooms: roomOptions,
    hasDeletedRooms,
}: Props) {
    const { office, auth } = usePage().props;
    const calendarRef = useRef<RoomCalendarHandle>(null);
    const filter = useRoomFilter(roomOptions);

    const [form, setForm] = useState<FormState | null>(null);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [submitting, setSubmitting] = useState(false);

    const scopePrompt = usePrompt<ScopeRequest, EditScope | null>();
    const overlapPrompt = usePrompt<OverlapRequest, boolean>();
    const deletePrompt = usePrompt<true, boolean>();

    const visibleRooms = useMemo(
        () => roomOptions.filter((r) => filter.visibleRoomIds.has(r.id)),
        [roomOptions, filter.visibleRoomIds],
    );

    /** Send a change; on 409 ask, then resend with confirm_overlaps. Null = cancelled. */
    async function send<T>(
        method: 'POST' | 'PATCH' | 'DELETE',
        url: string,
        body?: Record<string, unknown>,
    ): Promise<ApiResult<T> | null> {
        const result = await apiRequest<T>(method, url, body);

        if (result.kind !== 'conflict') {
            return result;
        }

        const confirmed = await overlapPrompt.ask({
            conflicts: result.conflicts,
            total: result.total,
        });

        return confirmed
            ? apiRequest<T>(method, url, { ...body, confirm_overlaps: true })
            : null;
    }

    function succeeded(message: string) {
        toast.success(message);
        setForm(null);
        setErrors({});
        calendarRef.current?.refresh();
    }

    // ---- Create ------------------------------------------------------------

    function openCreate(date: string, start: string, end: string) {
        const onlyRoom =
            roomOptions.length === 1
                ? roomOptions[0]
                : visibleRooms.length === 1
                  ? visibleRooms[0]
                  : null;
        const weekday = DateTime.fromISO(date).weekday;

        setErrors({});
        setForm({
            key: Date.now(),
            detail: null,
            initial: {
                room_id: onlyRoom?.id ?? null,
                date,
                start_time: start,
                end_time: end,
                description: '',
                repeat: false,
                weekdays: office.businessDays.includes(weekday)
                    ? [weekday]
                    : [],
                until: maxSeriesEndDate(office, false),
                extend: false,
                scope: 'this',
            },
        });
    }

    function handleSelect(info: DateSelectArg) {
        const start = toDateAndTime(info.startStr, office);
        const end = toDateAndTime(info.endStr, office);
        calendarRef.current?.api()?.unselect();
        openCreate(start.date, start.time, end.time);
    }

    function openNew() {
        const slot = nextSlot(office);
        openCreate(slot.date, slot.start, slot.end);
    }

    // ---- Edit --------------------------------------------------------------

    async function openEdit(id: string) {
        const result = await apiRequest<BookingDetail>(
            'GET',
            bookings.show.url(Number(id)),
        );

        if (result.kind !== 'ok') {
            toast.error(
                result.kind === 'error'
                    ? result.message
                    : 'No se pudo abrir la reserva.',
            );

            return;
        }

        const detail = result.data;
        const thisYearMax = maxSeriesEndDate(office, false);

        setErrors({});
        setForm({
            key: Date.now(),
            detail,
            initial: {
                room_id: detail.room_id,
                date: detail.date,
                start_time: detail.start_time,
                end_time: detail.end_time,
                description: detail.description,
                repeat: false,
                weekdays: detail.series?.weekdays ?? [],
                until: detail.series?.end_date ?? thisYearMax,
                extend: (detail.series?.end_date ?? '') > thisYearMax,
                scope: 'this',
            },
        });
    }

    async function handleSubmit(values: BookingFormValues) {
        if (!form) {
            return;
        }

        const base = {
            room_id: values.room_id,
            date: values.date,
            start_time: values.start_time,
            end_time: values.end_time,
            description: values.description,
        };

        let request: Promise<ApiResult<Message> | null>;

        if (form.detail === null) {
            request = send<Message>('POST', bookings.store.url(), {
                ...base,
                repeat: values.repeat
                    ? {
                          weekdays: values.weekdays,
                          end_date: values.until,
                          extend_to_next_year: values.extend,
                      }
                    : undefined,
            });
        } else {
            const seriesFields = form.detail.series
                ? {
                      scope: values.scope,
                      ...(values.scope === 'all'
                          ? {
                                end_date: values.until,
                                extend_to_next_year: values.extend,
                            }
                          : {}),
                  }
                : {};

            request = send<Message>(
                'PATCH',
                bookings.update.url(form.detail.id),
                { ...base, ...seriesFields },
            );
        }

        setSubmitting(true);
        const result = await request;
        setSubmitting(false);

        if (result === null) {
            return;
        }

        if (result.kind === 'ok') {
            succeeded(result.data.message);
        } else if (result.kind === 'invalid') {
            setErrors(result.errors);
        } else if (result.kind === 'error') {
            toast.error(result.message);
        }
    }

    // ---- Delete ------------------------------------------------------------

    async function handleDelete() {
        const detail = form?.detail;

        if (!detail) {
            return;
        }

        let scope: EditScope | null = null;

        if (detail.series) {
            scope = await scopePrompt.ask({ action: 'delete' });

            if (!scope) {
                return;
            }
        } else if (!(await deletePrompt.ask(true))) {
            return;
        }

        setSubmitting(true);
        const result = await apiRequest<Message>(
            'DELETE',
            bookings.destroy.url(
                detail.id,
                scope ? { query: { scope } } : undefined,
            ),
        );
        setSubmitting(false);

        if (result.kind === 'ok') {
            succeeded(result.data.message);
        } else {
            toast.error(
                result.kind === 'invalid' || result.kind === 'error'
                    ? result.message
                    : 'No se pudo eliminar.',
            );
        }
    }

    // ---- Drag and resize ---------------------------------------------------

    async function handleMove(info: EventDropArg | EventResizeDoneArg) {
        const { event, oldEvent } = info;
        const props = event.extendedProps as EventProps;
        const start = toDateAndTime(event.startStr, office);
        const end = toDateAndTime(event.endStr, office);
        const body: Record<string, unknown> = {
            room_id: props.roomId,
            date: start.date,
            start_time: start.time,
            end_time: end.time,
            description: props.description,
        };

        if (props.seriesId) {
            const oldDate = toDateAndTime(oldEvent.startStr, office).date;
            const scope = await scopePrompt.ask({
                action: 'save',
                onlyThis: oldDate !== start.date,
            });

            if (!scope) {
                info.revert();

                return;
            }

            body.scope = scope;
        }

        const result = await send<Message>(
            'PATCH',
            bookings.update.url(Number(event.id)),
            body,
        );

        if (result?.kind === 'ok') {
            toast.success(result.data.message);
            calendarRef.current?.refresh();

            return;
        }

        info.revert();

        if (result?.kind === 'invalid') {
            toast.error(Object.values(result.errors)[0] ?? result.message);
        } else if (result?.kind === 'error') {
            toast.error(result.message);
        }
    }

    // ------------------------------------------------------------------------

    const filterPanel = (
        <RoomFilter
            rooms={roomOptions}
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
            <Head title="Calendario" />

            <div className="flex h-[calc(100dvh-4rem)] min-h-[32rem] flex-col gap-3 p-2 md:p-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                    <h1 className="sr-only">Calendario de reservas</h1>
                    <Sheet>
                        <SheetTrigger asChild>
                            <Button
                                variant="outline"
                                size="sm"
                                className="lg:hidden"
                            >
                                Salas
                            </Button>
                        </SheetTrigger>
                        <SheetContent side="left" className="p-4">
                            <SheetHeader className="p-0">
                                <SheetTitle>Filtrar salas</SheetTitle>
                            </SheetHeader>
                            {filterPanel}
                        </SheetContent>
                    </Sheet>
                    <p className="hidden text-sm text-muted-foreground md:block">
                        Arrastra sobre el calendario para crear una reserva;
                        {auth.isAdmin
                            ? ' arrastra una reserva para moverla.'
                            : ' arrastra una de tus reservas para moverla.'}
                    </p>
                    <Button
                        size="sm"
                        onClick={openNew}
                        disabled={roomOptions.length === 0}
                    >
                        <Plus /> Nueva reserva
                    </Button>
                </div>

                {roomOptions.length === 0 && (
                    <Alert>
                        <AlertTitle>Aún no hay salas</AlertTitle>
                        <AlertDescription>
                            {auth.isAdmin ? (
                                <p>
                                    Crea una sala para empezar a registrar
                                    reservas.{' '}
                                    <Link
                                        href={rooms.create()}
                                        className="underline"
                                    >
                                        Crear sala
                                    </Link>
                                </p>
                            ) : (
                                <p>
                                    Pide a un administrador que cree una sala
                                    para empezar a registrar reservas.
                                </p>
                            )}
                        </AlertDescription>
                    </Alert>
                )}

                <div className="flex min-h-0 flex-1 gap-4">
                    <aside className="hidden w-48 shrink-0 lg:block">
                        {filterPanel}
                    </aside>
                    <div className="min-h-0 min-w-0 flex-1">
                        <RoomCalendar
                            ref={calendarRef}
                            eventsUrl={bookings.index.url()}
                            visibleRoomIds={filter.visibleRoomIds}
                            showDeletedRooms={filter.showDeleted}
                            onEventClick={(e) => void openEdit(e.id)}
                            options={{
                                selectable: roomOptions.length > 0,
                                selectMirror: true,
                                editable: true,
                                eventResizableFromStart: false,
                                businessHours: {
                                    daysOfWeek: office.businessDays.map(
                                        (d) => d % 7,
                                    ),
                                    startTime: office.businessHours.start,
                                    endTime: office.businessHours.end,
                                },
                                selectConstraint: 'businessHours',
                                eventConstraint: 'businessHours',
                                selectAllow: sameDay,
                                eventAllow: (span: DateSpanApi) =>
                                    sameDay(span),
                                select: handleSelect,
                                dateClick: (info: DateClickArg) => {
                                    // Month view: open that day.
                                    if (info.allDay) {
                                        info.view.calendar.changeView(
                                            'timeGridDay',
                                            info.dateStr,
                                        );
                                    }
                                },
                                eventDrop: (info) => void handleMove(info),
                                eventResize: (info) => void handleMove(info),
                            }}
                        />
                    </div>
                </div>
            </div>

            {form && (
                <BookingFormDialog
                    key={form.key}
                    rooms={roomOptions}
                    initial={form.initial}
                    detail={form.detail}
                    errors={errors}
                    submitting={submitting}
                    onSubmit={(v) => void handleSubmit(v)}
                    onDelete={() => void handleDelete()}
                    onClose={() => setForm(null)}
                />
            )}

            <SeriesScopeDialog
                request={scopePrompt.request}
                onAnswer={scopePrompt.answer}
            />
            <OverlapConfirmDialog
                request={overlapPrompt.request}
                onAnswer={overlapPrompt.answer}
            />
            <Dialog
                open={deletePrompt.request !== null}
                onOpenChange={(open) => !open && deletePrompt.answer(false)}
            >
                <DialogContent className="sm:max-w-sm">
                    <DialogHeader>
                        <DialogTitle>¿Eliminar esta reserva?</DialogTitle>
                        <DialogDescription>
                            Esta acción no se puede deshacer.
                        </DialogDescription>
                    </DialogHeader>
                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => deletePrompt.answer(false)}
                        >
                            Cancelar
                        </Button>
                        <Button
                            variant="destructive"
                            onClick={() => deletePrompt.answer(true)}
                        >
                            Eliminar
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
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

/** Selections and moves stay within one day, in a time grid. */
function sameDay(
    span:
        | DateSpanApi
        | EventApi
        | { allDay: boolean; startStr: string; endStr: string },
): boolean {
    return (
        !span.allDay && span.startStr.slice(0, 10) === span.endStr.slice(0, 10)
    );
}

/** The next slot-aligned hour inside office hours, for "Nueva reserva". */
function nextSlot(office: OfficeConfig): {
    date: string;
    start: string;
    end: string;
} {
    const [openH, openM] = office.businessHours.start.split(':').map(Number);
    const [closeH, closeM] = office.businessHours.end.split(':').map(Number);
    const step = office.slotMinutes;

    let t: DateTime<boolean> = DateTime.now()
        .setZone(office.timezone)
        .startOf('minute');
    t = t.plus({ minutes: (step - (t.minute % step)) % step });

    const opening = (d: DateTime) => d.set({ hour: openH, minute: openM });
    const closing = (d: DateTime) => d.set({ hour: closeH, minute: closeM });

    // Need at least one slot before closing, on a business day.
    while (
        !office.businessDays.includes(t.weekday) ||
        t.plus({ minutes: step }) > closing(t)
    ) {
        t = opening(t.plus({ days: 1 }).startOf('day'));
    }

    if (t < opening(t)) {
        t = opening(t);
    }

    const end = DateTime.min(t.plus({ hours: 1 }), closing(t));

    return {
        date: t.toISODate()!,
        start: t.toFormat('HH:mm'),
        end: end.toFormat('HH:mm'),
    };
}
