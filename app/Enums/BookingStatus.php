<?php

namespace App\Enums;

enum BookingStatus: string
{
    case Approved = 'approved';

    // Planned for public booking requests (v3/v4): Pending = 'pending', Rejected = 'rejected'.
}
