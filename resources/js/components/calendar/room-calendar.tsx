import type {
    CalendarApi,
    CalendarOptions,
    DatesSetArg,
    EventClickArg,
    EventContentArg,
    EventInput,
    EventSourceFuncArg,
} from '@fullcalendar/core';
import esLocale from '@fullcalendar/core/locales/es';
import dayGridPlugin from '@fullcalendar/daygrid';
import interactionPlugin from '@fullcalendar/interaction';
import luxonPlugin from '@fullcalendar/luxon3';
import FullCalendar from '@fullcalendar/react';
import timeGridPlugin from '@fullcalendar/timegrid';
import { usePage } from '@inertiajs/react';
import type { Ref } from 'react';
import {
    useCallback,
    useEffect,
    useImperativeHandle,
    useRef,
    useState,
} from 'react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useIsMobile } from '@/hooks/use-mobile';
import { contrastText } from '@/lib/colors';
import { inOffice } from '@/lib/office-time';
import type { EventProps, FeedEvent, SelectedEvent } from '@/types/calendar';

export type RoomCalendarHandle = {
    /** Reload events from the server (after a change). */
    refresh: () => void;
    api: () => CalendarApi | undefined;
};

type Props = {
    eventsUrl: string;
    visibleRoomIds: Set<number>;
    showDeletedRooms: boolean;
    onEventClick?: (event: SelectedEvent) => void;
    /** Extra FullCalendar options (the admin calendar adds selection and dragging). */
    options?: CalendarOptions;
    ref?: Ref<RoomCalendarHandle>;
};

type Cache = { key: string; events: FeedEvent[] };

/**
 * Week/day/month calendar of bookings, shared by the public and admin views. Times are
 * always shown in office time (FullCalendar luxon plugin), whatever the browser's timezone.
 */
export function RoomCalendar({
    eventsUrl,
    visibleRoomIds,
    showDeletedRooms,
    onEventClick,
    options,
    ref,
}: Props) {
    const { office } = usePage().props;
    const calendar = useRef<FullCalendar>(null);
    const cache = useRef<Cache | null>(null);
    const isMobile = useIsMobile();
    const [currentDate, setCurrentDate] = useState(office.today);

    // The filter is read inside the event source; keep it in a ref so the source stays stable.
    const filter = useRef({ visibleRoomIds, showDeletedRooms });
    filter.current = { visibleRoomIds, showDeletedRooms };

    const api = useCallback(() => calendar.current?.getApi(), []);

    useImperativeHandle(
        ref,
        () => ({
            refresh: () => {
                cache.current = null;
                api()?.refetchEvents();
            },
            api,
        }),
        [api],
    );

    // Filter changes re-run the source, which reuses the cached response (no request).
    useEffect(() => {
        api()?.refetchEvents();
    }, [visibleRoomIds, showDeletedRooms, api]);

    // Day view on phones, week view otherwise.
    useEffect(() => {
        const calendarApi = api();
        const wanted = isMobile ? 'timeGridDay' : 'timeGridWeek';

        if (calendarApi && calendarApi.view.type !== 'dayGridMonth') {
            calendarApi.changeView(wanted);
        }
    }, [isMobile, api]);

    const fetchEvents = useCallback(
        async (info: EventSourceFuncArg): Promise<EventInput[]> => {
            const key = `${info.startStr}|${info.endStr}`;

            if (cache.current?.key !== key) {
                const url = `${eventsUrl}?${new URLSearchParams({ start: info.startStr, end: info.endStr })}`;
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error(`Error ${response.status}`);
                }

                cache.current = { key, events: await response.json() };
            }

            const { visibleRoomIds, showDeletedRooms } = filter.current;

            return cache.current.events
                .filter((e) =>
                    e.extendedProps.roomDeleted
                        ? showDeletedRooms
                        : visibleRoomIds.has(e.extendedProps.roomId),
                )
                .map((e) => ({
                    ...e,
                    textColor: contrastText(e.backgroundColor),
                    classNames: e.extendedProps.roomDeleted
                        ? ['sl-event-deleted-room']
                        : [],
                }));
        },
        [eventsUrl],
    );

    const handleEventClick = (info: EventClickArg) => {
        info.jsEvent.preventDefault();
        onEventClick?.({
            id: info.event.id,
            title: info.event.title,
            start: info.event.startStr,
            end: info.event.endStr,
            color: info.event.backgroundColor,
            props: info.event.extendedProps as EventProps,
        });
    };

    const handleDatesSet = (info: DatesSetArg) => {
        const date = api()?.getDate();

        if (date) {
            setCurrentDate(inOffice(date.toISOString(), office).toISODate()!);
        }

        options?.datesSet?.(info);
    };

    return (
        <div className="flex h-full min-h-0 flex-col gap-2">
            <div className="flex items-center justify-end gap-2">
                <Label htmlFor="calendar-goto" className="text-sm">
                    Ir a la fecha
                </Label>
                <Input
                    id="calendar-goto"
                    type="date"
                    className="h-8 w-auto"
                    value={currentDate}
                    onChange={(e) => {
                        if (e.target.value) {
                            api()?.gotoDate(e.target.value);
                        }
                    }}
                />
            </div>

            <div className="sl-calendar min-h-0 flex-1">
                <FullCalendar
                    ref={calendar}
                    plugins={[
                        timeGridPlugin,
                        dayGridPlugin,
                        interactionPlugin,
                        luxonPlugin,
                    ]}
                    timeZone={office.timezone}
                    locale={esLocale}
                    firstDay={1}
                    initialView={isMobile ? 'timeGridDay' : 'timeGridWeek'}
                    headerToolbar={{
                        left: 'prev,next today',
                        center: 'title',
                        right: 'timeGridWeek,timeGridDay,dayGridMonth',
                    }}
                    weekends={false}
                    slotMinTime={office.businessHours.start}
                    slotMaxTime={office.businessHours.end}
                    slotDuration="00:30:00"
                    snapDuration={`00:${String(office.slotMinutes).padStart(2, '0')}:00`}
                    slotLabelInterval="01:00"
                    slotLabelFormat={{
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: false,
                    }}
                    eventTimeFormat={{
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: false,
                    }}
                    allDaySlot={false}
                    nowIndicator
                    height="100%"
                    expandRows
                    dayMaxEvents
                    events={fetchEvents}
                    eventContent={renderEvent}
                    eventClick={handleEventClick}
                    {...options}
                    datesSet={handleDatesSet}
                />
            </div>
        </div>
    );
}

function renderEvent(arg: EventContentArg) {
    const props = arg.event.extendedProps as EventProps;
    const isTimeGrid = arg.view.type.startsWith('timeGrid');

    if (!isTimeGrid) {
        return (
            <div className="flex min-w-0 items-center gap-1 overflow-hidden px-1 text-xs">
                <span
                    className="size-2 shrink-0 rounded-full"
                    style={{ backgroundColor: arg.event.backgroundColor }}
                />
                <span className="font-medium">{arg.timeText}</span>
                <span className="truncate">{arg.event.title}</span>
            </div>
        );
    }

    const minutes =
        arg.event.start && arg.event.end
            ? (arg.event.end.getTime() - arg.event.start.getTime()) / 60000
            : 60;

    // Short bookings: one line, room in the tooltip.
    if (minutes < 60) {
        return (
            <div
                className="truncate px-1 text-xs leading-tight"
                title={`${arg.event.title} · ${props.room}`}
            >
                <span className="font-medium">{arg.timeText}</span>{' '}
                <span className="font-semibold">{arg.event.title}</span>
                <span className="opacity-90"> · {props.room}</span>
            </div>
        );
    }

    return (
        <div className="flex h-full flex-col overflow-hidden px-1 py-0.5 text-xs leading-tight">
            <span className="font-medium">{arg.timeText}</span>
            <span className="truncate font-semibold">{arg.event.title}</span>
            <span className="truncate opacity-90">
                {props.room}
                {props.roomDeleted ? ' (sala eliminada)' : ''}
            </span>
        </div>
    );
}
