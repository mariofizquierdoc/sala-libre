<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EditScope;
use App\Http\Controllers\Concerns\ReadsCalendarRange;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBookingRequest;
use App\Http\Requests\Admin\UpdateBookingRequest;
use App\Http\Resources\AdminEventResource;
use App\Models\Booking;
use App\Services\Bookings\BookingSeriesService;
use App\Services\Bookings\BookingService;
use App\Support\OfficeTime;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * JSON endpoints behind the admin calendar. Overlaps without confirmation answer 409
 * (see BookingConflictException); validation errors answer 422.
 */
class BookingApiController extends Controller
{
    use ReadsCalendarRange;

    public function __construct(
        private readonly BookingService $bookings,
        private readonly BookingSeriesService $series,
    ) {}

    public function index(Request $request): JsonResponse
    {
        [$start, $end] = $this->calendarRange($request);

        $bookings = Booking::query()
            ->visible()
            ->inRange($start, $end)
            ->with(['room', 'creator:id,name', 'updater:id,name'])
            ->orderBy('starts_at')
            ->get();

        // A bare JSON array, as FullCalendar expects.
        return response()->json(AdminEventResource::collection($bookings)->resolve($request));
    }

    /**
     * Everything the edit form needs, in office time.
     */
    public function show(Request $request, Booking $booking): JsonResponse
    {
        $booking->load(['room', 'series', 'creator:id,name', 'updater:id,name']);
        $start = OfficeTime::toLocal($booking->starts_at);
        $series = $booking->series;

        return response()->json([
            'id' => $booking->id,
            'room_id' => $booking->room_id,
            'room' => $booking->room->name,
            'room_deleted' => $booking->room->trashed(),
            'date' => $start->toDateString(),
            'start_time' => $start->format('H:i'),
            'end_time' => OfficeTime::toLocal($booking->ends_at)->format('H:i'),
            'description' => $booking->description,
            'editable' => ! $booking->room->trashed() && $request->user()?->can('update', $booking) === true,
            'owned' => $booking->created_by === $request->user()?->id,
            'created_by' => $booking->creator?->name,
            'created_at' => $booking->created_at ? OfficeTime::toIso($booking->created_at) : null,
            'updated_by' => $booking->updater?->name,
            'updated_at' => $booking->updated_by && $booking->updated_at ? OfficeTime::toIso($booking->updated_at) : null,
            'series' => $series ? [
                'id' => $series->id,
                'weekdays' => $series->weekdays,
                'start_date' => $series->start_date->toDateString(),
                'end_date' => $series->end_date->toDateString(),
                'count' => $series->bookings()->count(),
            ] : null,
        ]);
    }

    public function store(StoreBookingRequest $request): JsonResponse
    {
        $input = $request->bookingInput();

        if ($request->isSeries()) {
            $series = $this->series->create(
                $input,
                $request->weekdays(),
                $request->string('repeat.end_date')->toString(),
                $request->boolean('repeat.extend_to_next_year'),
                $request->user(),
                $request->confirmsOverlaps(),
            );
            $count = $series->bookings()->count();

            return response()->json([
                'message' => "Serie creada ({$count} reservas).",
                'created' => $count,
                'series_id' => $series->id,
            ], 201);
        }

        $booking = $this->bookings->create($input, $request->user(), $request->confirmsOverlaps());

        return response()->json(['message' => 'Reserva guardada.', 'created' => 1, 'id' => $booking->id], 201);
    }

    public function update(UpdateBookingRequest $request, Booking $booking): JsonResponse
    {
        $input = $request->bookingInput();
        $scope = $request->scope();

        if ($booking->series_id === null || $scope === null) {
            $this->bookings->update($booking, $input, $request->user(), $request->confirmsOverlaps());
            $count = 1;
        } else {
            $count = $this->series->updateOccurrence(
                $booking,
                $input,
                $scope,
                $request->input('end_date'),
                $request->boolean('extend_to_next_year'),
                $request->user(),
                $request->confirmsOverlaps(),
            );
        }

        return response()->json([
            'message' => $count === 1 ? 'Reserva guardada.' : "{$count} reservas actualizadas.",
            'updated' => $count,
        ]);
    }

    public function destroy(Request $request, Booking $booking): JsonResponse
    {
        Gate::authorize('delete', $booking);

        if ($booking->series_id === null) {
            $this->bookings->delete($booking);
            $count = 1;
        } else {
            $scope = EditScope::from($request->validate([
                'scope' => ['required', Rule::enum(EditScope::class)],
            ])['scope']);
            $count = $this->series->deleteOccurrence($booking, $scope);
        }

        return response()->json([
            'message' => $count === 1 ? 'Reserva eliminada.' : "{$count} reservas eliminadas.",
            'deleted' => $count,
        ]);
    }
}
