<?php

use App\Models\Booking;
use App\Models\BookingSeries;
use App\Models\Room;
use App\Models\User;
use App\Support\OfficeTime;
use Carbon\CarbonImmutable;

beforeEach(function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-07 12:00', 'America/Guayaquil'));
    $this->room = Room::factory()->create(['name' => 'Sala 1']);
    $this->admin = User::factory()->create(['name' => 'Ana']);
    $this->usuario = User::factory()->usuario()->create(['name' => 'Luis']);
    $this->other = User::factory()->usuario()->create(['name' => 'Eva']);
});

afterEach(fn () => CarbonImmutable::setTestNow());

function ownershipPayload(array $overrides = []): array
{
    return [
        'room_id' => test()->room->id,
        'date' => '2026-10-08',
        'start_time' => '10:00',
        'end_time' => '11:00',
        'description' => 'Reunión',
        ...$overrides,
    ];
}

/** Creates a Mon series (Oct 5–26, 4 occurrences) as the given user and returns its bookings in order. */
function seriesBy(User $user): array
{
    test()->actingAs($user)
        ->postJson(route('admin.api.bookings.store'), ownershipPayload([
            'date' => '2026-10-05',
            'repeat' => ['weekdays' => [1], 'end_date' => '2026-10-26'],
        ]))
        ->assertCreated();

    return Booking::orderBy('starts_at')->get()->all();
}

it('lets users create one-off bookings and series', function () {
    $this->actingAs($this->usuario)
        ->postJson(route('admin.api.bookings.store'), ownershipPayload())
        ->assertCreated();

    $bookings = seriesBy($this->usuario);

    expect(Booking::count())->toBe(5)
        ->and(collect($bookings)->pluck('created_by')->unique()->all())->toBe([$this->usuario->id]);
});

it('lets users edit and delete their own bookings', function () {
    $this->actingAs($this->usuario)->postJson(route('admin.api.bookings.store'), ownershipPayload());
    $booking = Booking::firstOrFail();

    $this->patchJson(route('admin.api.bookings.update', $booking), ownershipPayload(['start_time' => '14:00', 'end_time' => '15:00']))
        ->assertOk();
    $this->deleteJson(route('admin.api.bookings.destroy', $booking))->assertOk();

    expect(Booking::count())->toBe(0);
});

it('lets users change their own series with every scope', function (string $scope, int $updated) {
    $bookings = seriesBy($this->usuario);

    $this->patchJson(route('admin.api.bookings.update', $bookings[1]), ownershipPayload([
        'date' => '2026-10-12',
        'start_time' => '15:00',
        'end_time' => '16:00',
        'scope' => $scope,
    ]))->assertOk()->assertJsonPath('updated', $updated);

    $this->deleteJson(route('admin.api.bookings.destroy', ['booking' => $bookings[1], 'scope' => $scope]))
        ->assertOk();
})->with([
    ['this', 1],
    ['following', 3],
    ['all', 4],
]);

it("refuses to let users change someone else's bookings", function () {
    $theirs = Booking::factory()->for($this->room)->at('2026-10-08', '10:00', '11:00')
        ->create(['created_by' => $this->other->id, 'description' => 'De Eva']);

    $this->actingAs($this->usuario)
        ->patchJson(route('admin.api.bookings.update', $theirs), ownershipPayload(['description' => 'Cambiada']))
        ->assertForbidden()
        ->assertJsonPath('message', 'Solo quien creó esta reserva o un administrador puede modificarla.');

    // Authorization comes before validation: an invalid body still answers 403.
    $this->patchJson(route('admin.api.bookings.update', $theirs), [])->assertForbidden();

    $this->deleteJson(route('admin.api.bookings.destroy', $theirs))->assertForbidden();

    expect($theirs->fresh()->description)->toBe('De Eva');
});

it("refuses to let users change someone else's series", function () {
    $bookings = seriesBy($this->other);

    $this->actingAs($this->usuario)
        ->patchJson(route('admin.api.bookings.update', $bookings[0]), ownershipPayload(['date' => '2026-10-05', 'scope' => 'all']))
        ->assertForbidden();
    $this->deleteJson(route('admin.api.bookings.destroy', ['booking' => $bookings[0], 'scope' => 'all']))
        ->assertForbidden();

    expect(Booking::count())->toBe(4);
});

it("lets admins change anyone's bookings without taking ownership", function () {
    $this->actingAs($this->usuario)->postJson(route('admin.api.bookings.store'), ownershipPayload());
    $booking = Booking::firstOrFail();

    $this->actingAs($this->admin)
        ->patchJson(route('admin.api.bookings.update', $booking), ownershipPayload(['start_time' => '14:00', 'end_time' => '15:00']))
        ->assertOk();

    expect($booking->fresh()->created_by)->toBe($this->usuario->id)
        ->and($booking->fresh()->updated_by)->toBe($this->admin->id);

    $this->actingAs($this->usuario)
        ->patchJson(route('admin.api.bookings.update', $booking), ownershipPayload())
        ->assertOk();
});

it("keeps the owner when an admin splits a user's series", function () {
    $bookings = seriesBy($this->usuario);

    $this->actingAs($this->admin)
        ->patchJson(route('admin.api.bookings.update', $bookings[2]), ownershipPayload([
            'date' => '2026-10-19',
            'start_time' => '15:00',
            'end_time' => '16:00',
            'scope' => 'following',
        ]))
        ->assertOk();

    $newSeries = BookingSeries::latest('id')->firstOrFail();

    expect(BookingSeries::count())->toBe(2)
        ->and($newSeries->created_by)->toBe($this->usuario->id)
        ->and($newSeries->updated_by)->toBe($this->admin->id)
        ->and(Booking::pluck('created_by')->unique()->all())->toBe([$this->usuario->id]);

    // The user can still edit the part the admin split off.
    $this->actingAs($this->usuario)
        ->patchJson(route('admin.api.bookings.update', $bookings[3]), ownershipPayload(['date' => '2026-10-26', 'scope' => 'all']))
        ->assertOk();
});

it("keeps the owner on occurrences added when an admin extends a user's series", function () {
    $bookings = seriesBy($this->usuario);

    $this->actingAs($this->admin)
        ->patchJson(route('admin.api.bookings.update', $bookings[0]), ownershipPayload([
            'date' => '2026-10-05',
            'scope' => 'all',
            'end_date' => '2026-11-09',
        ]))
        ->assertOk();

    expect(Booking::count())->toBe(6)
        ->and(Booking::pluck('created_by')->unique()->all())->toBe([$this->usuario->id]);
});

it('marks only the bookings a user may change as editable', function () {
    $own = Booking::factory()->for($this->room)->at('2026-10-08', '10:00', '11:00')->create(['created_by' => $this->usuario->id]);
    $theirs = Booking::factory()->for($this->room)->at('2026-10-08', '12:00', '13:00')->create(['created_by' => $this->other->id]);
    $range = ['start' => '2026-10-05T00:00:00-05:00', 'end' => '2026-10-12T00:00:00-05:00'];

    $editable = fn (User $user) => collect($this->actingAs($user)->getJson(route('admin.api.bookings.index', $range))->assertOk()->json())
        ->mapWithKeys(fn (array $e) => [(int) $e['id'] => $e['editable']])
        ->all();

    expect($editable($this->usuario))->toBe([$own->id => true, $theirs->id => false])
        ->and($editable($this->admin))->toBe([$own->id => true, $theirs->id => true]);

    $this->actingAs($this->usuario)
        ->getJson(route('admin.api.bookings.show', $theirs))
        ->assertOk()
        ->assertJsonPath('editable', false)
        ->assertJsonPath('owned', false)
        ->assertJsonPath('created_by', 'Eva');
});

it('still warns users about overlaps with other people\'s bookings', function () {
    Booking::factory()->for($this->room)->at('2026-10-08', '10:00', '11:00')->create(['created_by' => $this->other->id]);

    $this->actingAs($this->usuario)
        ->postJson(route('admin.api.bookings.store'), ownershipPayload())
        ->assertConflict();

    $this->postJson(route('admin.api.bookings.store'), ownershipPayload(['confirm_overlaps' => true]))
        ->assertCreated();

    expect(OfficeTime::toLocal(Booking::latest('id')->firstOrFail()->starts_at)->format('H:i'))->toBe('10:00');
});
