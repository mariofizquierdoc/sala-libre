<?php

namespace App\Services\Bookings;

use App\Models\Booking;
use App\Models\BookingSeries;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * One-off bookings, and single occurrences of a series ("Solo esta reserva").
 */
final class BookingService
{
    public function __construct(private readonly BookingConflictChecker $conflicts) {}

    /**
     * @throws BookingConflictException
     */
    public function create(BookingInput $input, User $by, bool $confirmOverlaps): Booking
    {
        $occurrence = $input->occurrence();
        $this->conflicts->ensureNoConflicts($input->roomId, [$occurrence], $confirmOverlaps);

        return Booking::create([
            'room_id' => $input->roomId,
            'starts_at' => $occurrence->start,
            'ends_at' => $occurrence->end,
            'description' => $input->description,
            'created_by' => $by->id,
        ]);
    }

    /**
     * Update one booking. A series occurrence keeps its series link, and may move to another date.
     *
     * @throws BookingConflictException
     */
    public function update(Booking $booking, BookingInput $input, User $by, bool $confirmOverlaps): Booking
    {
        self::ensureEditable($booking);

        $occurrence = $input->occurrence();
        $this->conflicts->ensureNoConflicts($input->roomId, [$occurrence], $confirmOverlaps, [$booking->id]);

        $booking->update([
            'room_id' => $input->roomId,
            'starts_at' => $occurrence->start,
            'ends_at' => $occurrence->end,
            'description' => $input->description,
            'updated_by' => $by->id,
        ]);

        return $booking;
    }

    public function delete(Booking $booking): void
    {
        self::ensureEditable($booking);

        DB::transaction(function () use ($booking) {
            $series = $booking->series;
            $booking->delete();

            if ($series !== null) {
                self::deleteSeriesIfEmpty($series);
            }
        });
    }

    /**
     * Bookings of a hidden room are read-only until the room is restored.
     */
    public static function ensureEditable(Booking $booking): void
    {
        if ($booking->isInHiddenRoom()) {
            throw ValidationException::withMessages([
                'room_id' => 'La sala de esta reserva fue eliminada; restáurala para editar.',
            ]);
        }
    }

    public static function deleteSeriesIfEmpty(BookingSeries $series): void
    {
        if ($series->bookings()->doesntExist()) {
            $series->delete();
        }
    }
}
