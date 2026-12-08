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

export type EditScope = 'this' | 'following' | 'all';

/** GET /admin/api/reservas/{id}: everything the edit form needs, in office time. */
export type BookingDetail = {
    id: number;
    room_id: number;
    room: string;
    room_deleted: boolean;
    date: string;
    start_time: string;
    end_time: string;
    description: string;
    /** The current user may change it: room active, and an admin or the creator. */
    editable: boolean;
    /** Created by the current user. */
    owned: boolean;
    created_by: string | null;
    created_at: string | null;
    updated_by: string | null;
    updated_at: string | null;
    series: {
        id: number;
        weekdays: number[];
        start_date: string;
        end_date: string;
        count: number;
    } | null;
};

/** Field values of the booking form (office time). */
export type BookingFormValues = {
    room_id: number | null;
    date: string;
    start_time: string;
    end_time: string;
    description: string;
    repeat: boolean;
    weekdays: number[];
    until: string;
    extend: boolean;
    /** Series edits only. */
    scope: EditScope;
};
