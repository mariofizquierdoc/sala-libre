<?php

namespace App\Enums;

enum UserRole: string
{
    /** Manages bookings (anyone's), rooms and users. */
    case Admin = 'admin';

    /** Manages only the bookings they created. */
    case User = 'user';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::User => 'Usuario',
        };
    }
}
