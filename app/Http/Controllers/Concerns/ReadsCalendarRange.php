<?php

namespace App\Http\Controllers\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * Reads FullCalendar's ?start=&end= (ISO 8601) range, capped to keep queries small.
 */
trait ReadsCalendarRange
{
    private const int MAX_RANGE_DAYS = 62;

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    protected function calendarRange(Request $request): array
    {
        $validated = $request->validate([
            'start' => ['required', 'date'],
            'end' => ['required', 'date', 'after:start'],
        ]);

        $start = CarbonImmutable::parse($validated['start'])->utc();
        $end = CarbonImmutable::parse($validated['end'])->utc();

        return [$start, $end->min($start->addDays(self::MAX_RANGE_DAYS))];
    }
}
