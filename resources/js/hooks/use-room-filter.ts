import { useCallback, useEffect, useMemo, useState } from 'react';
import type { RoomOption } from '@/types/calendar';

const STORAGE_KEY = 'sala-libre:hidden-rooms';

type StoredFilter = { hiddenRoomIds: number[]; showDeleted: boolean };

function read(): StoredFilter {
    try {
        const parsed = JSON.parse(localStorage.getItem(STORAGE_KEY) ?? '');

        return {
            hiddenRoomIds: Array.isArray(parsed?.hiddenRoomIds)
                ? parsed.hiddenRoomIds.filter(Number.isInteger)
                : [],
            showDeleted: parsed?.showDeleted !== false,
        };
    } catch {
        return { hiddenRoomIds: [], showDeleted: true };
    }
}

/**
 * Which rooms the calendar shows. Stores the rooms the user unchecked (so new rooms
 * appear by default) and whether past bookings of deleted rooms are shown.
 */
export function useRoomFilter(rooms: RoomOption[]) {
    const [stored, setStored] = useState<StoredFilter>(read);

    useEffect(() => {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(stored));
    }, [stored]);

    const visibleRoomIds = useMemo(
        () =>
            new Set(
                rooms
                    .map((r) => r.id)
                    .filter((id) => !stored.hiddenRoomIds.includes(id)),
            ),
        [rooms, stored.hiddenRoomIds],
    );

    const toggleRoom = useCallback((id: number, visible: boolean) => {
        setStored((s) => ({
            ...s,
            hiddenRoomIds: visible
                ? s.hiddenRoomIds.filter((x) => x !== id)
                : [...s.hiddenRoomIds, id],
        }));
    }, []);

    const setAll = useCallback(
        (visible: boolean) => {
            setStored((s) => ({
                ...s,
                hiddenRoomIds: visible ? [] : rooms.map((r) => r.id),
            }));
        },
        [rooms],
    );

    const setShowDeleted = useCallback((showDeleted: boolean) => {
        setStored((s) => ({ ...s, showDeleted }));
    }, []);

    return {
        visibleRoomIds,
        showDeleted: stored.showDeleted,
        toggleRoom,
        setAll,
        setShowDeleted,
    };
}
