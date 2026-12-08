<?php

namespace App\Http\Resources;

use App\Models\Booking;
use App\Support\OfficeTime;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * A booking as a FullCalendar event, safe for the public calendar.
 *
 * @mixin Booking
 */
class PublicEventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'title' => Str::limit(Str::before($this->description, "\n"), 80),
            'start' => OfficeTime::toIso($this->starts_at),
            'end' => OfficeTime::toIso($this->ends_at),
            'backgroundColor' => $this->room->color,
            'borderColor' => $this->room->color,
            'extendedProps' => [
                'roomId' => $this->room_id,
                'room' => $this->room->name,
                'roomDeleted' => $this->room->trashed(),
                'description' => $this->description,
            ],
        ];
    }
}
