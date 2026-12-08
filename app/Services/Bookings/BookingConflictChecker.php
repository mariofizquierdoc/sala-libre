<?php

namespace App\Services\Bookings;

use App\Models\Booking;
use App\Support\OfficeTime;

/**
 * Finds existing bookings in the same room that overlap planned occurrences.
 * Touching edges (10:00–11:00 and 11:00–12:00) do not overlap.
 */
final class BookingConflictChecker
{
    /**
     * @param  array<Occurrence>  $occurrences
     * @param  array<int|string>  $excludeIds  Bookings being changed (they must not conflict with themselves)
     * @return list<array{date: string, start: string, end: string, conflicts_with: list<array{id: int, description: string, start: string, end: string}>}>
     */
    public function check(int $roomId, array $occurrences, array $excludeIds = []): array
    {
        if ($occurrences === []) {
            return [];
        }

        $from = min(array_map(fn (Occurrence $o) => $o->start, $occurrences));
        $to = max(array_map(fn (Occurrence $o) => $o->end, $occurrences));

        // One query for the whole span, then match in memory (a year of weekly bookings is small).
        $existing = Booking::query()
            ->overlapping($roomId, $from, $to, $excludeIds)
            ->orderBy('starts_at')
            ->get(['id', 'starts_at', 'ends_at', 'description']);

        $conflicts = [];

        foreach ($occurrences as $occurrence) {
            $clashes = $existing->filter(
                fn (Booking $b) => $b->starts_at->lt($occurrence->end) && $b->ends_at->gt($occurrence->start),
            );

            if ($clashes->isEmpty()) {
                continue;
            }

            $conflicts[] = [
                'date' => $occurrence->localDate(),
                'start' => OfficeTime::toLocal($occurrence->start)->format('H:i'),
                'end' => OfficeTime::toLocal($occurrence->end)->format('H:i'),
                'conflicts_with' => array_values($clashes->map(fn (Booking $b) => [
                    'id' => $b->id,
                    'description' => $b->description,
                    'start' => OfficeTime::toLocal($b->starts_at)->format('H:i'),
                    'end' => OfficeTime::toLocal($b->ends_at)->format('H:i'),
                ])->all()),
            ];
        }

        return $conflicts;
    }

    /**
     * Throw a 409 unless the admin already confirmed saving despite overlaps.
     *
     * @param  array<Occurrence>  $occurrences
     * @param  array<int|string>  $excludeIds
     *
     * @throws BookingConflictException
     */
    public function ensureNoConflicts(int $roomId, array $occurrences, bool $confirmed, array $excludeIds = []): void
    {
        if ($confirmed) {
            return;
        }

        $conflicts = $this->check($roomId, $occurrences, $excludeIds);

        if ($conflicts !== []) {
            throw new BookingConflictException($conflicts, count($occurrences));
        }
    }
}
