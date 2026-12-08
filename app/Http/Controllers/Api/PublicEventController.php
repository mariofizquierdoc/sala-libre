<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ReadsCalendarRange;
use App\Http\Controllers\Controller;
use App\Http\Resources\PublicEventResource;
use App\Models\Booking;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public, read-only event feed for the calendar (no login).
 */
class PublicEventController extends Controller
{
    use ReadsCalendarRange;

    public function index(Request $request): JsonResponse
    {
        [$start, $end] = $this->calendarRange($request);

        $bookings = Booking::query()
            ->visible()
            ->inRange($start, $end)
            ->with('room')
            ->orderBy('starts_at')
            ->get();

        // A bare JSON array, as FullCalendar expects.
        return response()->json(PublicEventResource::collection($bookings)->resolve($request));
    }
}
