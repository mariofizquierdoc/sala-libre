<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoomRequest;
use App\Models\Room;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Room management. Deleting a room hides it (soft delete): its future bookings are hidden
 * and its past bookings stay visible as history. Hidden rooms can be restored.
 */
class RoomController extends Controller
{
    public function index(): Response
    {
        $withFutureCount = ['bookings as future_bookings_count' => fn (Builder $q) => $q->where('ends_at', '>', now())];

        $map = fn (Room $room) => [
            'id' => $room->id,
            'name' => $room->name,
            'color' => $room->color,
            'description' => $room->description,
            'future_bookings_count' => $room->future_bookings_count,
        ];

        return Inertia::render('admin/rooms/index', [
            'rooms' => Room::query()->withCount($withFutureCount)->orderBy('name')->get()->map($map),
            'hiddenRooms' => Room::onlyTrashed()->withCount($withFutureCount)->orderBy('name')->get()->map($map),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/rooms/form', [
            'room' => null,
            'defaultColor' => $this->firstUnusedColor(),
        ]);
    }

    public function store(RoomRequest $request): RedirectResponse
    {
        Room::create($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sala creada.']);

        return to_route('admin.rooms.index');
    }

    public function edit(Room $room): Response
    {
        return Inertia::render('admin/rooms/form', [
            'room' => $room->only(['id', 'name', 'color', 'description']),
            'defaultColor' => $room->color,
        ]);
    }

    public function update(RoomRequest $request, Room $room): RedirectResponse
    {
        $room->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Sala actualizada.']);

        return to_route('admin.rooms.index');
    }

    public function destroy(Room $room): RedirectResponse
    {
        $room->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Sala «{$room->name}» eliminada. Puedes restaurarla cuando quieras."]);

        return to_route('admin.rooms.index');
    }

    public function restore(Room $room): RedirectResponse
    {
        $room->restore();

        Inertia::flash('toast', ['type' => 'success', 'message' => "Sala «{$room->name}» restaurada."]);

        return to_route('admin.rooms.index');
    }

    private function firstUnusedColor(): string
    {
        $palette = config()->array('sala_libre.room_colors');
        $used = Room::query()->pluck('color')->all();

        return array_find($palette, fn (string $c) => ! in_array($c, $used, true)) ?? $palette[0];
    }
}
