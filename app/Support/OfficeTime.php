<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Single place for converting between UTC (storage) and office time (display and input),
 * and for the office-hours rules. Reads config/sala_libre.php.
 */
final class OfficeTime
{
    public static function tz(): string
    {
        return config('sala_libre.timezone');
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::tz());
    }

    public static function today(): CarbonImmutable
    {
        return self::now()->startOfDay();
    }

    /**
     * Interpret a wall-clock date/time in office time (e.g. "2026-10-05 10:00") and return it in UTC.
     */
    public static function toUtc(string $localDateTime): CarbonImmutable
    {
        return CarbonImmutable::parse($localDateTime, self::tz())->utc();
    }

    /**
     * Build a UTC instant from an office-time date ("Y-m-d") and time ("H:i").
     */
    public static function fromDateAndTime(string $date, string $time): CarbonImmutable
    {
        return self::toUtc($date.' '.$time);
    }

    public static function toLocal(CarbonInterface $moment): CarbonImmutable
    {
        return CarbonImmutable::instance($moment)->setTimezone(self::tz());
    }

    /**
     * ISO 8601 string in office time, with offset (e.g. "2026-10-05T10:00:00-05:00").
     */
    public static function toIso(CarbonInterface $moment): string
    {
        return self::toLocal($moment)->toIso8601String();
    }

    public static function isBusinessDay(CarbonInterface $moment): bool
    {
        return in_array(self::toLocal($moment)->dayOfWeekIso, config('sala_libre.business_days'), true);
    }

    /**
     * True when the range is on one business day and inside office hours (end may equal closing time).
     */
    public static function isWithinBusinessHours(CarbonInterface $start, CarbonInterface $end): bool
    {
        $start = self::toLocal($start);
        $end = self::toLocal($end);

        if ($start->toDateString() !== $end->toDateString() || ! self::isBusinessDay($start)) {
            return false;
        }

        $open = $start->setTimeFromTimeString(config('sala_libre.business_hours.start'));
        $close = $start->setTimeFromTimeString(config('sala_libre.business_hours.end'));

        return $start->gte($open) && $end->lte($close) && $end->gt($start);
    }

    public static function isOnSlot(CarbonInterface $moment): bool
    {
        $local = self::toLocal($moment);

        return $local->second === 0
            && $local->microsecond === 0
            && $local->minute % config('sala_libre.slot_minutes') === 0;
    }

    public static function canExtendToNextYear(): bool
    {
        return self::now()->month >= config('sala_libre.extend_window_start_month');
    }

    /**
     * Latest allowed series end date: December 31 of this year, or of next year when
     * extending is requested and allowed (October to December).
     */
    public static function maxSeriesEndDate(bool $extend = false): CarbonImmutable
    {
        $year = self::now()->year;

        if ($extend && self::canExtendToNextYear()) {
            $year++;
        }

        return CarbonImmutable::create($year, 12, 31, 0, 0, 0, self::tz());
    }

    /**
     * Settings shared with the frontend.
     *
     * @return array<string, mixed>
     */
    public static function frontendConfig(): array
    {
        return [
            'timezone' => self::tz(),
            'businessHours' => config('sala_libre.business_hours'),
            'businessDays' => config('sala_libre.business_days'),
            'slotMinutes' => config('sala_libre.slot_minutes'),
            'roomColors' => config('sala_libre.room_colors'),
            'canExtendToNextYear' => self::canExtendToNextYear(),
            'today' => self::today()->toDateString(),
        ];
    }
}
