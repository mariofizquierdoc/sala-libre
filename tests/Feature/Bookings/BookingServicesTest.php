<?php

use App\Enums\EditScope;
use App\Models\Booking;
use App\Models\BookingSeries;
use App\Models\Room;
use App\Models\User;
use App\Services\Bookings\BookingConflictChecker;
use App\Services\Bookings\BookingConflictException;
use App\Services\Bookings\BookingInput;
use App\Services\Bookings\BookingSeriesService;
use App\Services\Bookings\BookingService;
use App\Services\Bookings\Occurrence;
use App\Services\Bookings\SeriesOccurrenceGenerator;
use App\Support\OfficeTime;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    // Wednesday 2026-10-07, noon in Ecuador.
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-07 12:00', 'America/Guayaquil'));
    $this->room = Room::factory()->create();
    $this->admin = User::factory()->create();
    $this->bookings = app(BookingService::class);
    $this->series = app(BookingSeriesService::class);
});

afterEach(fn () => CarbonImmutable::setTestNow());

function input(int $roomId, string $date, string $start = '10:00', string $end = '11:00', string $description = 'Reunión'): BookingInput
{
    return new BookingInput($roomId, $date, $start, $end, $description);
}

/** @return list<string> "Y-m-d H:i" in office time, ordered */
function localStarts(BookingSeries $series): array
{
    return $series->bookings()->orderBy('starts_at')->get()
        ->map(fn (Booking $b) => OfficeTime::toLocal($b->starts_at)->format('Y-m-d H:i'))
        ->all();
}

describe('SeriesOccurrenceGenerator', function () {
    it('generates Mondays and Wednesdays inclusive of both ends', function () {
        $occ = (new SeriesOccurrenceGenerator)->generate('2026-10-05', '2026-10-28', [1, 3], '10:00', '11:00');

        expect(array_map(fn (Occurrence $o) => $o->localDate(), $occ))->toBe([
            '2026-10-05', '2026-10-07', '2026-10-12', '2026-10-14',
            '2026-10-19', '2026-10-21', '2026-10-26', '2026-10-28',
        ])->and($occ[0]->start->utc()->format('H:i'))->toBe('15:00');
    });

    it('skips a start date whose weekday is not selected', function () {
        $occ = (new SeriesOccurrenceGenerator)->generate('2026-10-06', '2026-10-12', [1], '10:00', '11:00');

        expect(array_map(fn (Occurrence $o) => $o->localDate(), $occ))->toBe(['2026-10-12']);
    });
});

describe('BookingConflictChecker', function () {
    it('reports overlaps in the same room only, not touching edges', function () {
        $other = Room::factory()->create();
        Booking::factory()->for($this->room)->at('2026-10-08', '10:00', '11:00')->create(['description' => 'Existente']);
        Booking::factory()->for($other)->at('2026-10-08', '10:30', '11:30')->create();

        $checker = new BookingConflictChecker;

        expect($checker->check($this->room->id, [Occurrence::at('2026-10-08', '11:00', '12:00')]))->toBe([])
            ->and($checker->check($this->room->id, [Occurrence::at('2026-10-08', '10:30', '11:30')]))
            ->toHaveCount(1)
            ->sequence(fn ($c) => $c->conflicts_with->{0}->description->toBe('Existente'));
    });
});

describe('BookingService', function () {
    it('creates a booking in UTC', function () {
        $booking = $this->bookings->create(input($this->room->id, '2026-10-08'), $this->admin, false);

        expect($booking->starts_at->utc()->format('Y-m-d H:i'))->toBe('2026-10-08 15:00')
            ->and($booking->created_by)->toBe($this->admin->id);
    });

    it('refuses overlaps until confirmed', function () {
        Booking::factory()->for($this->room)->at('2026-10-08', '10:00', '11:00')->create();

        expect(fn () => $this->bookings->create(input($this->room->id, '2026-10-08', '10:30', '11:30'), $this->admin, false))
            ->toThrow(BookingConflictException::class);

        $this->bookings->create(input($this->room->id, '2026-10-08', '10:30', '11:30'), $this->admin, true);

        expect(Booking::count())->toBe(2);
    });

    it('does not conflict with itself when updated', function () {
        $booking = Booking::factory()->for($this->room)->at('2026-10-08', '10:00', '11:00')->create();

        $this->bookings->update($booking, input($this->room->id, '2026-10-08', '10:15', '11:15'), $this->admin, false);

        expect(OfficeTime::toLocal($booking->fresh()->starts_at)->format('H:i'))->toBe('10:15')
            ->and($booking->fresh()->updated_by)->toBe($this->admin->id);
    });

    it('lets admins edit past bookings', function () {
        $booking = Booking::factory()->for($this->room)->at('2026-10-01', '10:00', '11:00')->create();

        $this->bookings->update($booking, input($this->room->id, '2026-10-01', '09:00', '10:00', 'Corregida'), $this->admin, false);

        expect($booking->fresh()->description)->toBe('Corregida');
    });

    it('keeps bookings of hidden rooms read-only', function () {
        $booking = Booking::factory()->for($this->room)->at('2026-10-01', '10:00', '11:00')->create();
        $this->room->delete();

        expect(fn () => $this->bookings->delete($booking->fresh()))->toThrow(ValidationException::class);
    });
});

describe('BookingSeriesService::create', function () {
    it('creates one row per occurrence until the end date', function () {
        $series = $this->series->create(input($this->room->id, '2026-10-05'), [1, 3], '2026-10-31', false, $this->admin, false);

        expect($series->bookings()->count())->toBe(8)
            ->and(localStarts($series)[0])->toBe('2026-10-05 10:00')
            ->and($series->weekdays)->toBe([1, 3]);
    });

    it('rejects end dates after December 31 unless extended in Q4', function () {
        expect(fn () => $this->series->create(input($this->room->id, '2026-12-28'), [1], '2027-01-04', false, $this->admin, false))
            ->toThrow(ValidationException::class);

        $series = $this->series->create(input($this->room->id, '2026-12-28'), [1], '2027-01-04', true, $this->admin, false);
        expect($series->bookings()->count())->toBe(2);
    });

    it('rejects a pattern with no matching dates', function () {
        expect(fn () => $this->series->create(input($this->room->id, '2026-10-06'), [1], '2026-10-11', false, $this->admin, false))
            ->toThrow(ValidationException::class, 'No hay fechas');
    });

    it('reports every conflicting occurrence in one exception', function () {
        Booking::factory()->for($this->room)->at('2026-10-12', '10:30', '11:30')->create();
        Booking::factory()->for($this->room)->at('2026-10-19', '09:30', '10:30')->create();

        try {
            $this->series->create(input($this->room->id, '2026-10-05'), [1], '2026-10-26', false, $this->admin, false);
            $this->fail('Expected a conflict');
        } catch (BookingConflictException $e) {
            expect(array_column($e->conflicts, 'date'))->toBe(['2026-10-12', '2026-10-19'])
                ->and($e->totalOccurrences)->toBe(4);
        }

        expect(BookingSeries::count())->toBe(0);
    });
});

describe('BookingSeriesService::updateOccurrence', function () {
    beforeEach(function () {
        // Mondays 2026-10-05 .. 2026-10-26 at 10:00–11:00 (4 occurrences).
        $this->s = $this->series->create(input($this->room->id, '2026-10-05'), [1], '2026-10-26', false, $this->admin, false);
        $this->third = $this->s->bookings()->orderBy('starts_at')->get()[2]; // 2026-10-19
    });

    it('changes only one occurrence, which may move to another date', function () {
        $n = $this->series->updateOccurrence($this->third, input($this->room->id, '2026-10-20', '14:00', '15:00'), EditScope::This, null, false, $this->admin, false);

        expect($n)->toBe(1)
            ->and(localStarts($this->s))->toBe(['2026-10-05 10:00', '2026-10-12 10:00', '2026-10-20 14:00', '2026-10-26 10:00'])
            ->and($this->third->fresh()->series_id)->toBe($this->s->id);
    });

    it('refuses to move dates with following or all', function (EditScope $scope) {
        expect(fn () => $this->series->updateOccurrence($this->third, input($this->room->id, '2026-10-20'), $scope, null, false, $this->admin, false))
            ->toThrow(ValidationException::class);
    })->with([EditScope::Following, EditScope::All]);

    it('splits the series for this and following', function () {
        $n = $this->series->updateOccurrence($this->third, input($this->room->id, '2026-10-19', '15:00', '16:00', 'Nueva'), EditScope::Following, null, false, $this->admin, false);

        $this->s->refresh();
        $new = BookingSeries::whereKeyNot($this->s->id)->sole();

        expect($n)->toBe(2)
            ->and($this->s->end_date->toDateString())->toBe('2026-10-18')
            ->and(localStarts($this->s))->toBe(['2026-10-05 10:00', '2026-10-12 10:00'])
            ->and($new->start_date->toDateString())->toBe('2026-10-19')
            ->and($new->description)->toBe('Nueva')
            ->and(localStarts($new))->toBe(['2026-10-19 15:00', '2026-10-26 15:00']);
    });

    it('treats following on the first occurrence as the whole series', function () {
        $first = $this->s->bookings()->orderBy('starts_at')->first();

        $this->series->updateOccurrence($first, input($this->room->id, '2026-10-05', '09:00', '10:00'), EditScope::Following, null, false, $this->admin, false);

        expect(BookingSeries::count())->toBe(1)
            ->and(localStarts($this->s))->each->toEndWith('09:00');
    });

    it('updates every occurrence and the template with all', function () {
        $this->series->updateOccurrence($this->third, input($this->room->id, '2026-10-19', '11:00', '12:00', 'Todas'), EditScope::All, null, false, $this->admin, false);

        $this->s->refresh();
        expect(localStarts($this->s))->each->toEndWith('11:00')
            ->and(substr($this->s->start_time, 0, 5))->toBe('11:00')
            ->and(Booking::pluck('description')->unique()->all())->toBe(['Todas']);
    });

    it('extends a series with all, generating the missing occurrences', function () {
        $this->series->updateOccurrence($this->third, input($this->room->id, '2026-10-19'), EditScope::All, '2026-11-09', false, $this->admin, false);

        expect(localStarts($this->s->refresh()))->toHaveCount(6)
            ->and($this->s->end_date->toDateString())->toBe('2026-11-09');
    });

    it('extends into next year from October when asked', function () {
        $this->series->updateOccurrence($this->third, input($this->room->id, '2026-10-19'), EditScope::All, '2027-01-11', true, $this->admin, false);

        expect(last(localStarts($this->s->refresh())))->toBe('2027-01-11 10:00');
    });

    it('shortens a series with all, deleting later occurrences', function () {
        $this->series->updateOccurrence($this->third, input($this->room->id, '2026-10-19'), EditScope::All, '2026-10-19', false, $this->admin, false);

        expect(localStarts($this->s->refresh()))->toHaveCount(3);
    });

    it('checks conflicts for every changed occurrence, ignoring the series itself', function () {
        Booking::factory()->for($this->room)->at('2026-10-26', '14:00', '15:00')->create();

        // Moving all to 10:30 only overlaps the series itself (ignored): fine.
        $this->series->updateOccurrence($this->third, input($this->room->id, '2026-10-19', '10:30', '11:30'), EditScope::All, null, false, $this->admin, false);

        // Moving following to 14:00 hits the 2026-10-26 booking.
        expect(fn () => $this->series->updateOccurrence($this->third->fresh(), input($this->room->id, '2026-10-19', '14:00', '15:00'), EditScope::Following, null, false, $this->admin, false))
            ->toThrow(BookingConflictException::class);
    });
});

describe('BookingSeriesService::deleteOccurrence', function () {
    beforeEach(function () {
        $this->s = $this->series->create(input($this->room->id, '2026-10-05'), [1], '2026-10-26', false, $this->admin, false);
        $this->third = $this->s->bookings()->orderBy('starts_at')->get()[2];
    });

    it('deletes one occurrence', function () {
        expect($this->series->deleteOccurrence($this->third, EditScope::This))->toBe(1)
            ->and(localStarts($this->s))->toHaveCount(3);
    });

    it('deletes this and following, ending the series the day before', function () {
        expect($this->series->deleteOccurrence($this->third, EditScope::Following))->toBe(2)
            ->and(localStarts($this->s))->toHaveCount(2)
            ->and($this->s->fresh()->end_date->toDateString())->toBe('2026-10-18');
    });

    it('deletes the whole series', function () {
        expect($this->series->deleteOccurrence($this->third, EditScope::All))->toBe(4)
            ->and(BookingSeries::count())->toBe(0)
            ->and(Booking::count())->toBe(0);
    });

    it('removes the series when its last occurrence is deleted', function () {
        $first = $this->s->bookings()->orderBy('starts_at')->first();
        $this->series->deleteOccurrence($first, EditScope::Following);

        expect(BookingSeries::count())->toBe(0);
    });
});
