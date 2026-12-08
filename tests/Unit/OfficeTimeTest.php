<?php

use App\Support\OfficeTime;
use Carbon\CarbonImmutable;

afterEach(fn () => CarbonImmutable::setTestNow());

it('converts office time to UTC and back (Ecuador is always UTC-5)', function () {
    $utc = OfficeTime::toUtc('2026-10-05 10:00');

    expect($utc->toIso8601String())->toBe('2026-10-05T15:00:00+00:00')
        ->and(OfficeTime::toLocal($utc)->format('Y-m-d H:i'))->toBe('2026-10-05 10:00')
        ->and(OfficeTime::toIso($utc))->toBe('2026-10-05T10:00:00-05:00');
});

it('accepts ranges inside office hours on a weekday', function (string $start, string $end, bool $expected) {
    expect(OfficeTime::isWithinBusinessHours(OfficeTime::toUtc($start), OfficeTime::toUtc($end)))->toBe($expected);
})->with([
    'opening to closing' => ['2026-10-05 08:00', '2026-10-05 19:00', true],
    'before opening' => ['2026-10-05 07:45', '2026-10-05 09:00', false],
    'after closing' => ['2026-10-05 18:00', '2026-10-05 19:15', false],
    'saturday' => ['2026-10-10 10:00', '2026-10-10 11:00', false],
    'spans two days' => ['2026-10-05 18:00', '2026-10-06 09:00', false],
    'end before start' => ['2026-10-05 11:00', '2026-10-05 10:00', false],
]);

it('checks 15-minute slots', function () {
    expect(OfficeTime::isOnSlot(OfficeTime::toUtc('2026-10-05 10:15')))->toBeTrue()
        ->and(OfficeTime::isOnSlot(OfficeTime::toUtc('2026-10-05 10:07')))->toBeFalse()
        ->and(OfficeTime::isOnSlot(OfficeTime::toUtc('2026-10-05 10:15:30')))->toBeFalse();
});

it('limits series end dates to this year, or next year from October', function (string $now, bool $extend, string $expected, bool $canExtend) {
    CarbonImmutable::setTestNow(CarbonImmutable::parse($now, 'America/Guayaquil'));

    expect(OfficeTime::maxSeriesEndDate($extend)->toDateString())->toBe($expected)
        ->and(OfficeTime::canExtendToNextYear())->toBe($canExtend);
})->with([
    'september, extend ignored' => ['2026-09-30 23:00', true, '2026-12-31', false],
    'october 1, no extend' => ['2026-10-01 08:00', false, '2026-12-31', true],
    'october 1, extend' => ['2026-10-01 08:00', true, '2027-12-31', true],
    'december 31, extend' => ['2026-12-31 18:00', true, '2027-12-31', true],
]);

it('uses office time to decide the current year', function () {
    // 2027-01-01 03:00 UTC is still 2026-12-31 22:00 in Ecuador.
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-01 03:00', 'UTC'));

    expect(OfficeTime::today()->toDateString())->toBe('2026-12-31')
        ->and(OfficeTime::maxSeriesEndDate()->toDateString())->toBe('2026-12-31');
});
