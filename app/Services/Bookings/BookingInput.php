<?php

namespace App\Services\Bookings;

/**
 * Validated booking fields as the admin entered them (office-time date and times).
 */
final readonly class BookingInput
{
    public function __construct(
        public int $roomId,
        public string $date,
        public string $startTime,
        public string $endTime,
        public string $description,
    ) {}

    /**
     * @param  array{room_id: int|string, date: string, start_time: string, end_time: string, description: string}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            (int) $data['room_id'],
            $data['date'],
            $data['start_time'],
            $data['end_time'],
            trim($data['description']),
        );
    }

    public function occurrence(): Occurrence
    {
        return Occurrence::at($this->date, $this->startTime, $this->endTime);
    }

    /** The same fields on another date. */
    public function onDate(string $date): Occurrence
    {
        return Occurrence::at($date, $this->startTime, $this->endTime);
    }
}
