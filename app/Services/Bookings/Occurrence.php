<?php

namespace App\Services\Bookings;

use App\Support\OfficeTime;
use Carbon\CarbonImmutable;

/**
 * One planned or existing booking time range (UTC instants).
 */
final readonly class Occurrence
{
    public function __construct(
        public CarbonImmutable $start,
        public CarbonImmutable $end,
    ) {}

    public static function at(string $date, string $startTime, string $endTime): self
    {
        return new self(
            OfficeTime::fromDateAndTime($date, $startTime),
            OfficeTime::fromDateAndTime($date, $endTime),
        );
    }

    /** Office-time date, "Y-m-d". */
    public function localDate(): string
    {
        return OfficeTime::toLocal($this->start)->toDateString();
    }
}
