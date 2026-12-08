<?php

use App\Models\Booking;
use App\Models\BookingSeries;
use App\Models\Room;
use App\Models\User;
use App\Support\OfficeTime;
use Carbon\CarbonImmutable;

beforeEach(function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-07 12:00', 'America/Guayaquil'));
    $this->room = Room::factory()->create(['name' => 'Sala 1', 'color' => '#2563eb']);
    $this->admin = User::factory()->create(['name' => 'Ana']);
});

afterEach(fn () => CarbonImmutable::setTestNow());

function weekRange(): array
{
    return ['start' => '2026-10-05T00:00:00-05:00', 'end' => '2026-10-12T00:00:00-05:00'];
}

function payload(array $overrides = []): array
{
    return [
        'room_id' => test()->room->id,
        'date' => '2026-10-08',
        'start_time' => '10:00',
        'end_time' => '11:00',
        'description' => "Reunión de equipo\nTraer laptop",
        ...$overrides,
    ];
}

describe('public feed', function () {
    it('returns visible bookings in Ecuador time with room color', function () {
        Booking::factory()->for($this->room)->at('2026-10-08', '10:00', '11:30')->create(['description' => "Reunión\nDetalles"]);

        $this->getJson(route('api.events', weekRange()))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.title', 'Reunión')
            ->assertJsonPath('0.start', '2026-10-08T10:00:00-05:00')
            ->assertJsonPath('0.end', '2026-10-08T11:30:00-05:00')
            ->assertJsonPath('0.backgroundColor', '#2563eb')
            ->assertJsonPath('0.extendedProps.room', 'Sala 1')
            ->assertJsonPath('0.extendedProps.description', "Reunión\nDetalles")
            ->assertJsonMissingPath('0.extendedProps.createdBy');
    });

    it('never includes future bookings of hidden rooms, but keeps their past ones', function () {
        Booking::factory()->for($this->room)->at('2026-10-06', '10:00', '11:00')->create(['description' => 'Pasada']);
        Booking::factory()->for($this->room)->at('2026-10-09', '10:00', '11:00')->create(['description' => 'Futura']);
        $this->room->delete();

        $this->getJson(route('api.events', weekRange()))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.title', 'Pasada')
            ->assertJsonPath('0.extendedProps.roomDeleted', true);
    });

    it('only returns bookings inside the requested range', function () {
        Booking::factory()->for($this->room)->at('2026-10-20', '10:00', '11:00')->create();

        $this->getJson(route('api.events', weekRange()))->assertOk()->assertJsonCount(0);
    });

    it('requires a valid range', function () {
        $this->getJson(route('api.events'))->assertUnprocessable();
    });
});

describe('admin api access', function () {
    it('rejects guests', function () {
        $this->getJson(route('admin.api.bookings.index', weekRange()))->assertUnauthorized();
        $this->postJson(route('admin.api.bookings.store'), payload())->assertUnauthorized();
    });

    it('rejects admins with a pending temporary password', function () {
        $this->actingAs(User::factory()->withTemporaryPassword()->create())
            ->postJson(route('admin.api.bookings.store'), payload())
            ->assertForbidden();
    });
});

describe('admin api', function () {
    beforeEach(fn () => $this->actingAs($this->admin));

    it('feeds events with change tracking and editability', function () {
        Booking::factory()->for($this->room)->at('2026-10-08', '10:00', '11:00')->create(['created_by' => $this->admin->id]);

        $this->getJson(route('admin.api.bookings.index', weekRange()))
            ->assertOk()
            ->assertJsonPath('0.editable', true)
            ->assertJsonPath('0.extendedProps.createdBy', 'Ana')
            ->assertJsonPath('0.extendedProps.updatedBy', null);
    });

    it('creates a booking stored in UTC', function () {
        $this->postJson(route('admin.api.bookings.store'), payload())
            ->assertCreated()
            ->assertJsonPath('created', 1);

        $booking = Booking::sole();
        expect($booking->starts_at->utc()->format('Y-m-d H:i'))->toBe('2026-10-08 15:00')
            ->and($booking->created_by)->toBe($this->admin->id);
    });

    it('validates office hours, slots and order', function (array $override, string $field) {
        $this->postJson(route('admin.api.bookings.store'), payload($override))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    })->with([
        'saturday' => [['date' => '2026-10-10'], 'start_time'],
        'before opening' => [['start_time' => '07:45'], 'start_time'],
        'after closing' => [['start_time' => '18:30', 'end_time' => '19:15'], 'start_time'],
        'off slot' => [['start_time' => '10:07'], 'start_time'],
        'end before start' => [['start_time' => '11:00', 'end_time' => '10:00'], 'end_time'],
        'missing description' => [['description' => ''], 'description'],
        'hidden room' => [['room_id' => fn () => Room::factory()->hidden()->create()->id], 'room_id'],
    ]);

    it('answers 409 with conflicts, then saves when confirmed', function () {
        Booking::factory()->for($this->room)->at('2026-10-08', '10:30', '11:30')->create(['description' => 'Existente']);

        $this->postJson(route('admin.api.bookings.store'), payload())
            ->assertStatus(409)
            ->assertJsonPath('conflicts.0.date', '2026-10-08')
            ->assertJsonPath('conflicts.0.conflicts_with.0.description', 'Existente')
            ->assertJsonPath('total_occurrences', 1);

        $this->postJson(route('admin.api.bookings.store'), payload(['confirm_overlaps' => true]))->assertCreated();

        expect(Booking::count())->toBe(2);
    });

    it('creates a weekly series and reports the count', function () {
        $this->postJson(route('admin.api.bookings.store'), payload([
            'date' => '2026-10-05',
            'repeat' => ['weekdays' => [1, 3], 'end_date' => '2026-10-31'],
        ]))->assertCreated()->assertJsonPath('created', 8);

        expect(BookingSeries::count())->toBe(1)->and(Booking::count())->toBe(8);
    });

    it('rejects series beyond December 31 unless extended', function () {
        $this->postJson(route('admin.api.bookings.store'), payload([
            'date' => '2026-12-28',
            'repeat' => ['weekdays' => [1], 'end_date' => '2027-01-11'],
        ]))->assertUnprocessable()->assertJsonValidationErrors('repeat.end_date');

        $this->postJson(route('admin.api.bookings.store'), payload([
            'date' => '2026-12-28',
            'repeat' => ['weekdays' => [1], 'end_date' => '2027-01-11', 'extend_to_next_year' => true],
        ]))->assertCreated()->assertJsonPath('created', 3);
    });

    it('rejects weekend weekdays in a series', function () {
        $this->postJson(route('admin.api.bookings.store'), payload(['repeat' => ['weekdays' => [6], 'end_date' => '2026-10-31']]))
            ->assertJsonValidationErrors('repeat.weekdays.0');
    });

    it('shows a booking for the edit form', function () {
        $this->postJson(route('admin.api.bookings.store'), payload(['date' => '2026-10-05', 'repeat' => ['weekdays' => [1], 'end_date' => '2026-10-26']]));
        $booking = Booking::orderBy('starts_at')->first();

        $this->getJson(route('admin.api.bookings.show', $booking))
            ->assertOk()
            ->assertJsonPath('date', '2026-10-05')
            ->assertJsonPath('start_time', '10:00')
            ->assertJsonPath('series.weekdays', [1])
            ->assertJsonPath('series.end_date', '2026-10-26')
            ->assertJsonPath('series.count', 4);
    });

    it('updates a one-off booking and refuses a scope for it', function () {
        $booking = Booking::factory()->for($this->room)->at('2026-10-08', '10:00', '11:00')->create();

        $this->patchJson(route('admin.api.bookings.update', $booking), payload(['scope' => 'all']))
            ->assertJsonValidationErrors('scope');

        $this->patchJson(route('admin.api.bookings.update', $booking), payload(['start_time' => '14:00', 'end_time' => '15:00']))
            ->assertOk()
            ->assertJsonPath('updated', 1);

        expect(OfficeTime::toLocal($booking->fresh()->starts_at)->format('H:i'))->toBe('14:00')
            ->and($booking->fresh()->updated_by)->toBe($this->admin->id);
    });

    it('requires a scope for series occurrences and applies it', function () {
        $this->postJson(route('admin.api.bookings.store'), payload(['date' => '2026-10-05', 'repeat' => ['weekdays' => [1], 'end_date' => '2026-10-26']]));
        $second = Booking::orderBy('starts_at')->get()[1];

        $this->patchJson(route('admin.api.bookings.update', $second), payload(['date' => '2026-10-12']))
            ->assertJsonValidationErrors('scope');

        $this->patchJson(route('admin.api.bookings.update', $second), payload(['date' => '2026-10-12', 'start_time' => '15:00', 'end_time' => '16:00', 'scope' => 'following']))
            ->assertOk()
            ->assertJsonPath('updated', 3);

        expect(BookingSeries::count())->toBe(2);
    });

    it('refuses to edit bookings of hidden rooms', function () {
        $booking = Booking::factory()->for($this->room)->at('2026-10-06', '10:00', '11:00')->create();
        $other = Room::factory()->create();
        $this->room->delete();

        $this->patchJson(route('admin.api.bookings.update', $booking), payload(['room_id' => $other->id, 'date' => '2026-10-06']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('room_id');
    });

    it('deletes one-off bookings and series with a scope', function () {
        $single = Booking::factory()->for($this->room)->at('2026-10-08', '10:00', '11:00')->create();
        $this->deleteJson(route('admin.api.bookings.destroy', $single))->assertOk()->assertJsonPath('deleted', 1);

        $this->postJson(route('admin.api.bookings.store'), payload(['date' => '2026-10-05', 'repeat' => ['weekdays' => [1], 'end_date' => '2026-10-26']]));
        $first = Booking::orderBy('starts_at')->first();

        $this->deleteJson(route('admin.api.bookings.destroy', $first))->assertJsonValidationErrors('scope');
        $this->deleteJson(route('admin.api.bookings.destroy', ['booking' => $first, 'scope' => 'all']))
            ->assertOk()
            ->assertJsonPath('deleted', 4);

        expect(Booking::count())->toBe(0)->and(BookingSeries::count())->toBe(0);
    });
});
