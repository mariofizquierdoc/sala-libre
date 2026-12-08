<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Admins change any booking; users change only the bookings they created. Ownership
 * (created_by) never changes when someone else edits a booking or its series.
 */
class BookingPolicy
{
    public function update(User $user, Booking $booking): Response
    {
        return $this->owns($user, $booking);
    }

    public function delete(User $user, Booking $booking): Response
    {
        return $this->owns($user, $booking);
    }

    private function owns(User $user, Booking $booking): Response
    {
        return $user->isAdmin() || $booking->created_by === $user->id
            ? Response::allow()
            : Response::deny('Solo quien creó esta reserva o un administrador puede modificarla.');
    }
}
