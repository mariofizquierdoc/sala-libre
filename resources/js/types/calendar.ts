export type RoomOption = {
    id: number;
    name: string;
    color: string;
};

/** extendedProps of events from /api/eventos (public) and /admin/api/reservas (admin). */
export type EventProps = {
    roomId: number;
    room: string;
    roomDeleted: boolean;
    description: string;
    // Admin feed only:
    seriesId?: number | null;
    editable?: boolean;
    createdBy?: string | null;
    updatedBy?: string | null;
    createdAt?: string | null;
    updatedAt?: string | null;
};

/** An event as the JSON feeds return it (FullCalendar EventInput). */
export type FeedEvent = {
    id: string;
    title: string;
    start: string;
    end: string;
    backgroundColor: string;
    borderColor: string;
    editable?: boolean;
    extendedProps: EventProps;
};

/** What the details and edit dialogs need about a clicked event. */
export type SelectedEvent = {
    id: string;
    title: string;
    start: string;
    end: string;
    color: string;
    props: EventProps;
};
