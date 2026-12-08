<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public, read-only calendar (no login). Events load from /api/eventos.
 */
class PublicCalendarController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('public/calendar', [
            'rooms' => Room::query()
                ->orderBy('name')
                ->get(['id', 'name', 'color'])
                ->map(fn (Room $room) => ['id' => $room->id, 'name' => $room->name, 'color' => $room->color])
                ->all(),
            'hasDeletedRooms' => Room::onlyTrashed()->exists(),
        ]);
    }
}
