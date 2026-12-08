<?php

namespace App\Services\Bookings;

use App\Support\OfficeTime;
use Carbon\CarbonImmutable;

/**
 * Expands a weekly pattern into concrete occurrences. Mirrors countOccurrences() in
 * resources/js/lib/office-time.ts, which shows the admin the count before saving.
 */
final class SeriesOccurrenceGenerator
{
    /**
     * @param  string  $startDate  Office-time date "Y-m-d" (inclusive; counts only if its weekday is selected)
     * @param  string  $endDate  Office-time date "Y-m-d" (inclusive)
     * @param  list<int>  $weekdays  ISO weekdays (1 = Monday)
     * @return list<Occurrence>
     */
    public function generate(string $startDate, string $endDate, array $weekdays, string $startTime, string $endTime): array
    {
        $day = CarbonImmutable::parse($startDate, OfficeTime::tz())->startOfDay();
        $last = CarbonImmutable::parse($endDate, OfficeTime::tz())->startOfDay();
        $occurrences = [];

        while ($day->lte($last)) {
            if (in_array($day->dayOfWeekIso, $weekdays, true)) {
                $occurrences[] = Occurrence::at($day->toDateString(), $startTime, $endTime);
            }

            $day = $day->addDay();
        }

        return $occurrences;
    }
}
