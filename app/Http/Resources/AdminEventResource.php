<?php

namespace App\Http\Resources;

use App\Models\Booking;
use App\Support\OfficeTime;
use Illuminate\Http\Request;

/**
 * A booking as a FullCalendar event for the admin calendar: adds editing and change-tracking info.
 *
 * @mixin Booking
 */
class AdminEventResource extends PublicEventResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $event = parent::toArray($request);
        // Drag, resize and the edit form: room still active, and the user may change this booking.
        $editable = ! $this->room->trashed() && $request->user()?->can('update', $this->resource) === true;

        $event['editable'] = $editable;
        $event['extendedProps'] += [
            'seriesId' => $this->series_id,
            'editable' => $editable,
            'createdBy' => $this->creator?->name,
            'updatedBy' => $this->updater?->name,
            'createdAt' => $this->created_at ? OfficeTime::toIso($this->created_at) : null,
            'updatedAt' => $this->updated_by && $this->updated_at ? OfficeTime::toIso($this->updated_at) : null,
        ];

        return $event;
    }
}
