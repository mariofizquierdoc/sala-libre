<?php

return [

    /*
    | The office's timezone. Everything is stored in UTC and only converted to
    | this timezone for display and for interpreting admin input.
    */
    'timezone' => 'America/Guayaquil',

    /*
    | Office hours shown on the calendar and allowed for bookings (24h, HH:MM).
    */
    'business_hours' => [
        'start' => '08:00',
        'end' => '19:00',
    ],

    /*
    | ISO weekdays shown on the calendar and allowed for bookings (1 = Monday).
    */
    'business_days' => [1, 2, 3, 4, 5],

    /*
    | Booking times snap to this many minutes.
    */
    'slot_minutes' => 15,

    /*
    | From this month until December 31, series may be extended to December 31
    | of the following year ("Extender al próximo año").
    */
    'extend_window_start_month' => 10,

    /*
    | Colors an admin can choose for a room. All have enough contrast for white text.
    */
    'room_colors' => [
        '#2563eb', // blue
        '#16a34a', // green
        '#dc2626', // red
        '#9333ea', // purple
        '#ea580c', // orange
        '#0891b2', // cyan
        '#a16207', // amber
        '#db2777', // pink
        '#4f46e5', // indigo
        '#4d7c0f', // olive
    ],

    // Password reset needs working email: turn it off with PASSWORD_RESET_ENABLED=false.
    'password_reset' => (bool) env('PASSWORD_RESET_ENABLED', true),

];
