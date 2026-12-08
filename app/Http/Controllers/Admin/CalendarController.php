<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The admin calendar. Events and changes go through BookingApiController.
 */
class CalendarController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/calendar', [
            'rooms' => Room::query()
                ->orderBy('name')
                ->get(['id', 'name', 'color'])
                ->map(fn (Room $room) => ['id' => $room->id, 'name' => $room->name, 'color' => $room->color])
                ->all(),
            'hasDeletedRooms' => Room::onlyTrashed()->exists(),
        ]);
    }
}
