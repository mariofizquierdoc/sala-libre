<?php

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingSeries;
use App\Models\Room;
use Carbon\CarbonImmutable;

beforeEach(fn () => CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-07 12:00', 'America/Guayaquil')));
afterEach(fn () => CarbonImmutable::setTestNow());

it('stores bookings in UTC with approved status', function () {
    $booking = Booking::factory()->at('2026-10-05', '10:00', '11:00')->create();

    expect($booking->fresh()->starts_at->utc()->format('Y-m-d H:i'))->toBe('2026-10-05 15:00')
        ->and($booking->fresh()->status)->toBe(BookingStatus::Approved);
});

it('stores the right instant even when given an office-time Carbon', function () {
    $start = CarbonImmutable::parse('2026-10-05 10:00', 'America/Guayaquil');
    $booking = Booking::factory()->create(['starts_at' => $start, 'ends_at' => $start->addHour()]);

    expect($booking->fresh()->starts_at->equalTo($start))->toBeTrue()
        ->and($booking->fresh()->starts_at->utc()->format('H:i'))->toBe('15:00');
});

it('shows all bookings of active rooms', function () {
    $room = Room::factory()->create();
    Booking::factory()->for($room)->at('2026-10-05', '10:00', '11:00')->create();
    Booking::factory()->for($room)->at('2026-10-09', '10:00', '11:00')->create();

    expect(Booking::visible()->count())->toBe(2);
});

it('keeps past bookings of a hidden room and hides its future ones', function () {
    $room = Room::factory()->create();
    $past = Booking::factory()->for($room)->at('2026-10-05', '10:00', '11:00')->create();
    Booking::factory()->for($room)->at('2026-10-09', '10:00', '11:00')->create();

    $room->delete();

    expect(Booking::visible()->pluck('id')->all())->toBe([$past->id])
        ->and($past->fresh()->isInHiddenRoom())->toBeTrue();
});

it('brings everything back when the room is restored', function () {
    $room = Room::factory()->create();
    Booking::factory()->for($room)->count(2)->at('2026-10-09', '10:00', '11:00')->create();
    $room->delete();
    $room->restore();

    expect(Booking::visible()->count())->toBe(2);
});

it('finds overlaps in the same room only, ignoring touching edges', function () {
    $room = Room::factory()->create();
    $other = Room::factory()->create();
    $existing = Booking::factory()->for($room)->at('2026-10-05', '10:00', '11:00')->create();
    Booking::factory()->for($other)->at('2026-10-05', '10:00', '11:00')->create();

    $overlaps = fn (string $s, string $e, array $exclude = []) => Booking::overlapping(
        $room->id,
        CarbonImmutable::parse("2026-10-05 $s", 'America/Guayaquil'),
        CarbonImmutable::parse("2026-10-05 $e", 'America/Guayaquil'),
        $exclude,
    )->count();

    expect($overlaps('10:30', '11:30'))->toBe(1)
        ->and($overlaps('11:00', '12:00'))->toBe(0)
        ->and($overlaps('09:00', '10:00'))->toBe(0)
        ->and($overlaps('10:30', '11:30', [$existing->id]))->toBe(0);
});

it('casts series weekdays and dates', function () {
    $series = BookingSeries::factory()->create(['weekdays' => [1, 3, 5]]);

    expect($series->fresh()->weekdays)->toBe([1, 3, 5])
        ->and($series->fresh()->start_date)->toBeInstanceOf(CarbonImmutable::class);
});
