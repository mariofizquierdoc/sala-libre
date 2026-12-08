<?php

namespace App\Services\Bookings;

use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Overlapping bookings were found and the admin has not confirmed yet. Renders as HTTP 409;
 * the frontend lists the conflicts and resends with confirm_overlaps = true.
 */
final class BookingConflictException extends Exception
{
    /**
     * @param  list<array{date: string, start: string, end: string, conflicts_with: list<array{id: int, description: string, start: string, end: string}>}>  $conflicts
     */
    public function __construct(
        public readonly array $conflicts,
        public readonly int $totalOccurrences,
    ) {
        parent::__construct('Hay reservas que se superponen.');
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'conflicts' => $this->conflicts,
            'total_occurrences' => $this->totalOccurrences,
        ], 409);
    }
}
