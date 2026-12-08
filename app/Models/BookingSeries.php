<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\BookingSeriesFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A weekly recurring booking. Each occurrence is a row in bookings (series_id); the
 * fields here are the template used to generate and bulk-edit those rows.
 *
 * @property int $id
 * @property int $room_id
 * @property list<int> $weekdays ISO weekdays (1 = Monday)
 * @property string $start_time Office time, "HH:MM:SS"
 * @property string $end_time Office time, "HH:MM:SS"
 * @property string $description
 * @property CarbonImmutable $start_date
 * @property CarbonImmutable $end_date
 * @property int $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['room_id', 'weekdays', 'start_time', 'end_time', 'description', 'start_date', 'end_date', 'created_by', 'updated_by'])]
class BookingSeries extends Model
{
    /** @use HasFactory<BookingSeriesFactory> */
    use HasFactory;

    protected $table = 'booking_series';

    protected function casts(): array
    {
        return [
            'weekdays' => 'array',
            'start_date' => 'immutable_date',
            'end_date' => 'immutable_date',
        ];
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'series_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
