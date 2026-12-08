<?php

namespace App\Services\Bookings;

use App\Enums\EditScope;
use App\Models\Booking;
use App\Models\BookingSeries;
use App\Models\User;
use App\Support\OfficeTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Weekly recurring bookings. Each occurrence is a real row in bookings; the series row
 * holds the template used to generate and bulk-edit them.
 */
final class BookingSeriesService
{
    public function __construct(
        private readonly BookingConflictChecker $conflicts,
        private readonly SeriesOccurrenceGenerator $generator,
        private readonly BookingService $bookings,
    ) {}

    /**
     * Create a series from the first date until $endDate on the given weekdays.
     *
     * @param  list<int>  $weekdays
     *
     * @throws BookingConflictException
     */
    public function create(BookingInput $input, array $weekdays, string $endDate, bool $extend, User $by, bool $confirmOverlaps): BookingSeries
    {
        $this->ensureEndDateAllowed($endDate, $input->date, $extend);

        $occurrences = $this->generator->generate($input->date, $endDate, $weekdays, $input->startTime, $input->endTime);

        if ($occurrences === []) {
            throw ValidationException::withMessages([
                'repeat.weekdays' => 'No hay fechas que coincidan con los días elegidos.',
            ]);
        }

        $this->conflicts->ensureNoConflicts($input->roomId, $occurrences, $confirmOverlaps);

        return DB::transaction(function () use ($input, $weekdays, $endDate, $by, $occurrences) {
            $series = BookingSeries::create([
                'room_id' => $input->roomId,
                'weekdays' => array_values(array_unique($weekdays)),
                'start_time' => $input->startTime,
                'end_time' => $input->endTime,
                'description' => $input->description,
                'start_date' => $input->date,
                'end_date' => $endDate,
                'created_by' => $by->id,
            ]);

            $this->insertOccurrences($series, $occurrences);

            return $series;
        });
    }

    /**
     * Edit an occurrence and, depending on the scope, the rest of its series.
     * Returns the number of bookings changed or created.
     *
     * @param  string|null  $endDate  New series end date; only honored with EditScope::All
     *
     * @throws BookingConflictException
     */
    public function updateOccurrence(
        Booking $booking,
        BookingInput $input,
        EditScope $scope,
        ?string $endDate,
        bool $extend,
        User $by,
        bool $confirmOverlaps,
    ): int {
        BookingService::ensureEditable($booking);
        $series = $this->seriesOf($booking);

        if ($scope === EditScope::This) {
            $this->bookings->update($booking, $input, $by, $confirmOverlaps);

            return 1;
        }

        $originalDate = OfficeTime::toLocal($booking->starts_at)->toDateString();

        if ($input->date !== $originalDate) {
            throw ValidationException::withMessages([
                'date' => 'Para mover una reserva a otra fecha, elige «Solo esta reserva».',
            ]);
        }

        // "This and following" on the first occurrence is the whole series.
        $isFirst = $series->bookings()->where('starts_at', '<', $booking->starts_at)->doesntExist();

        if ($scope === EditScope::All || $isFirst) {
            return $this->updateAll($series, $input, $scope === EditScope::All ? $endDate : null, $extend, $by, $confirmOverlaps);
        }

        return $this->updateFollowing($series, $booking, $input, $by, $confirmOverlaps);
    }

    /**
     * Delete an occurrence and, depending on the scope, the rest of its series.
     * Returns the number of bookings deleted.
     */
    public function deleteOccurrence(Booking $booking, EditScope $scope): int
    {
        BookingService::ensureEditable($booking);
        $series = $this->seriesOf($booking);

        return DB::transaction(function () use ($booking, $scope, $series) {
            switch ($scope) {
                case EditScope::This:
                    $booking->delete();
                    $deleted = 1;
                    break;

                case EditScope::Following:
                    $deleted = $series->bookings()->where('starts_at', '>=', $booking->starts_at)->delete();
                    $dayBefore = OfficeTime::toLocal($booking->starts_at)->subDay()->toDateString();
                    if ($dayBefore >= $series->start_date->toDateString()) {
                        $series->update(['end_date' => $dayBefore]);
                    }
                    break;

                case EditScope::All:
                    $deleted = $series->bookings()->delete();
                    break;
            }

            BookingService::deleteSeriesIfEmpty($series);

            return $deleted;
        });
    }

    private function updateAll(BookingSeries $series, BookingInput $input, ?string $endDate, bool $extend, User $by, bool $confirmOverlaps): int
    {
        $currentEnd = $series->end_date->toDateString();
        $newEnd = $endDate ?? $currentEnd;

        if ($newEnd !== $currentEnd) {
            $this->ensureEndDateAllowed($newEnd, $series->start_date->toDateString(), $extend, 'end_date');
        }

        $targets = $series->bookings()->orderBy('starts_at')->get();
        [$keep, $remove] = $targets->partition(fn (Booking $b) => $this->localDate($b) <= $newEnd);

        if ($keep->isEmpty()) {
            throw ValidationException::withMessages(['end_date' => 'La serie quedaría sin reservas con esa fecha final.']);
        }

        $planned = $keep->mapWithKeys(fn (Booking $b) => [$b->id => $input->onDate($this->localDate($b))]);

        $extra = $newEnd > $currentEnd
            ? $this->generator->generate(
                CarbonImmutable::parse($currentEnd)->addDay()->toDateString(),
                $newEnd,
                $series->weekdays,
                $input->startTime,
                $input->endTime,
            )
            : [];

        $this->conflicts->ensureNoConflicts(
            $input->roomId,
            [...$planned->values()->all(), ...$extra],
            $confirmOverlaps,
            $targets->modelKeys(),
        );

        return DB::transaction(function () use ($series, $input, $newEnd, $by, $keep, $remove, $planned, $extra) {
            $series->update([...$this->template($input), 'end_date' => $newEnd, 'updated_by' => $by->id]);

            $this->applyToRows($keep, $planned->all(), $input, $by);
            Booking::whereKey($remove->modelKeys())->delete();
            $this->insertOccurrences($series, $extra);

            return $keep->count() + count($extra);
        });
    }

    /**
     * Split the series: a new series starts on this occurrence's date with the new template,
     * and the original series ends the day before.
     */
    private function updateFollowing(BookingSeries $series, Booking $booking, BookingInput $input, User $by, bool $confirmOverlaps): int
    {
        $targets = $series->bookings()->where('starts_at', '>=', $booking->starts_at)->orderBy('starts_at')->get();
        $planned = $targets->mapWithKeys(fn (Booking $b) => [$b->id => $input->onDate($this->localDate($b))]);

        $this->conflicts->ensureNoConflicts($input->roomId, $planned->values()->all(), $confirmOverlaps, $targets->modelKeys());

        return DB::transaction(function () use ($series, $booking, $input, $by, $targets, $planned) {
            $splitDate = $this->localDate($booking);

            $newSeries = BookingSeries::create([
                ...$this->template($input),
                'weekdays' => $series->weekdays,
                'start_date' => $splitDate,
                'end_date' => $series->end_date->toDateString(),
                // The split keeps the original owner; $by is recorded as the editor.
                'created_by' => $series->created_by,
                'updated_by' => $by->id,
            ]);

            $series->update([
                'end_date' => CarbonImmutable::parse($splitDate)->subDay()->toDateString(),
                'updated_by' => $by->id,
            ]);

            $this->applyToRows($targets, $planned->all(), $input, $by, $newSeries->id);

            return $targets->count();
        });
    }

    /**
     * @param  Collection<int, Booking>  $rows
     * @param  array<int, Occurrence>  $planned  Keyed by booking id
     */
    private function applyToRows(Collection $rows, array $planned, BookingInput $input, User $by, ?int $seriesId = null): void
    {
        foreach ($rows as $row) {
            $row->update([
                'room_id' => $input->roomId,
                'starts_at' => $planned[$row->id]->start,
                'ends_at' => $planned[$row->id]->end,
                'description' => $input->description,
                'updated_by' => $by->id,
                ...($seriesId !== null ? ['series_id' => $seriesId] : []),
            ]);
        }
    }

    /**
     * @param  list<Occurrence>  $occurrences
     */
    private function insertOccurrences(BookingSeries $series, array $occurrences): void
    {
        $now = now()->utc()->format('Y-m-d H:i:sP');

        $rows = array_map(fn (Occurrence $o) => [
            'room_id' => $series->room_id,
            'series_id' => $series->id,
            'starts_at' => $o->start->utc()->format('Y-m-d H:i:sP'),
            'ends_at' => $o->end->utc()->format('Y-m-d H:i:sP'),
            'description' => $series->description,
            'status' => 'approved',
            'created_by' => $series->created_by,
            'created_at' => $now,
            'updated_at' => $now,
        ], $occurrences);

        foreach (array_chunk($rows, 200) as $chunk) {
            Booking::insert($chunk);
        }
    }

    /**
     * @return array{room_id: int, start_time: string, end_time: string, description: string}
     */
    private function template(BookingInput $input): array
    {
        return [
            'room_id' => $input->roomId,
            'start_time' => $input->startTime,
            'end_time' => $input->endTime,
            'description' => $input->description,
        ];
    }

    private function ensureEndDateAllowed(string $endDate, string $startDate, bool $extend, string $field = 'repeat.end_date'): void
    {
        $max = OfficeTime::maxSeriesEndDate($extend)->toDateString();

        if ($endDate < $startDate || $endDate > $max) {
            throw ValidationException::withMessages([
                $field => "La fecha final debe estar entre {$startDate} y {$max}.",
            ]);
        }
    }

    private function seriesOf(Booking $booking): BookingSeries
    {
        return $booking->series ?? throw ValidationException::withMessages([
            'scope' => 'Esta reserva no pertenece a una serie.',
        ]);
    }

    private function localDate(Booking $booking): string
    {
        return OfficeTime::toLocal($booking->starts_at)->toDateString();
    }
}
