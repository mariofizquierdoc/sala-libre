<?php

namespace App\Enums;

/**
 * Which occurrences of a series an edit or delete applies to.
 */
enum EditScope: string
{
    case This = 'this';           // Solo esta reserva
    case Following = 'following'; // Esta y las siguientes
    case All = 'all';             // Todas las reservas de la serie
}
