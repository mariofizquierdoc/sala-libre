<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $room_id
 * @property int|null $series_id
 * @property CarbonImmutable $starts_at Stored in UTC
 * @property CarbonImmutable $ends_at Stored in UTC
 * @property string $description
 * @property BookingStatus $status
 * @property int $created_by
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Room $room
 * @property-read BookingSeries|null $series
 */
#[Fillable(['room_id', 'series_id', 'starts_at', 'ends_at', 'description', 'status', 'created_by', 'updated_by'])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    /**
     * Write timestamps with their offset so a non-UTC Carbon can never be stored as the wrong instant.
     */
    protected $dateFormat = 'Y-m-d H:i:sP';

    protected $attributes = [
        'status' => 'approved',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'status' => BookingStatus::class,
        ];
    }

    /**
     * The room, even when it has been hidden.
     *
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class)->withTrashed();
    }

    /**
     * @return BelongsTo<BookingSeries, $this>
     */
    public function series(): BelongsTo
    {
        return $this->belongsTo(BookingSeries::class, 'series_id');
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

    /**
     * Bookings in the given room that overlap [start, end). Touching edges do not overlap.
     *
     * @param  Builder<Booking>  $query
     * @param  array<int|string>  $excludeIds
     */
    public function scopeOverlapping(Builder $query, int $roomId, CarbonInterface $start, CarbonInterface $end, array $excludeIds = []): void
    {
        // Query bindings drop the timezone, so always compare in UTC.
        $query->where('room_id', $roomId)
            ->where('starts_at', '<', self::utc($end))
            ->where('ends_at', '>', self::utc($start))
            ->when($excludeIds !== [], fn (Builder $q) => $q->whereNotIn('id', $excludeIds));
    }

    /**
     * Bookings that intersect the range [start, end).
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeInRange(Builder $query, CarbonInterface $start, CarbonInterface $end): void
    {
        $query->where('starts_at', '<', self::utc($end))->where('ends_at', '>', self::utc($start));
    }

    /**
     * Bookings shown on the calendars: everything in active rooms, plus the past
     * bookings of hidden rooms (kept as history). Future bookings of hidden rooms are hidden.
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeVisible(Builder $query): void
    {
        $query->where(function (Builder $q) {
            $q->whereIn('room_id', Room::query()->select('id'))
                ->orWhere('ends_at', '<', self::utc(now()));
        });
    }

    private static function utc(CarbonInterface $moment): CarbonImmutable
    {
        return CarbonImmutable::instance($moment)->utc();
    }

    public function isInHiddenRoom(): bool
    {
        return $this->room->trashed();
    }
}
