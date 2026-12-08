<?php

namespace App\Http\Requests\Admin\Concerns;

use App\Services\Bookings\BookingInput;
use App\Support\OfficeTime;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Field rules shared by booking create and update requests. Times are office wall-clock
 * values ("Y-m-d" + "H:i"); after the basic rules pass, they are checked against office hours.
 */
trait ValidatesBookingFields
{
    /**
     * @return array<string, mixed>
     */
    protected function bookingFieldRules(): array
    {
        return [
            'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')->whereNull('deleted_at')],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'description' => ['required', 'string', 'max:1000'],
            'confirm_overlaps' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['date', 'start_time', 'end_time'])) {
                    return;
                }

                $occurrence = $this->bookingInput()->occurrence();
                $hours = config('sala_libre.business_hours');

                if (! $occurrence->end->gt($occurrence->start)) {
                    $validator->errors()->add('end_time', 'La hora de fin debe ser posterior a la de inicio.');
                } elseif (! OfficeTime::isWithinBusinessHours($occurrence->start, $occurrence->end)) {
                    $validator->errors()->add('start_time', "Las reservas deben ser de lunes a viernes, entre {$hours['start']} y {$hours['end']}.");
                } elseif (! OfficeTime::isOnSlot($occurrence->start) || ! OfficeTime::isOnSlot($occurrence->end)) {
                    $validator->errors()->add('start_time', 'Las horas deben ser múltiplos de '.config('sala_libre.slot_minutes').' minutos.');
                }
            },
        ];
    }

    public function bookingInput(): BookingInput
    {
        return BookingInput::fromArray([
            'room_id' => $this->integer('room_id'),
            'date' => $this->string('date')->toString(),
            'start_time' => $this->string('start_time')->toString(),
            'end_time' => $this->string('end_time')->toString(),
            'description' => $this->string('description')->toString(),
        ]);
    }

    public function confirmsOverlaps(): bool
    {
        return $this->boolean('confirm_overlaps');
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'room_id' => 'sala',
            'date' => 'fecha',
            'start_time' => 'hora de inicio',
            'end_time' => 'hora de fin',
            'description' => 'descripción',
            'repeat.weekdays' => 'días',
            'repeat.end_date' => 'fecha final',
            'end_date' => 'fecha final',
            'scope' => 'alcance',
        ];
    }
}
