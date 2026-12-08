<?php

namespace App\Http\Requests\Admin;

use App\Enums\EditScope;
use App\Http\Requests\Admin\Concerns\ValidatesBookingFields;
use App\Models\Booking;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Update a booking. For series occurrences, "scope" says which occurrences change;
 * "end_date" (series end) is only used with scope "all".
 */
class UpdateBookingRequest extends FormRequest
{
    use ValidatesBookingFields;

    /**
     * Checked before validation, so a user learns nothing about bookings they cannot change.
     */
    public function authorize(): Response
    {
        /** @var Booking $booking */
        $booking = $this->route('booking');

        return Gate::inspect('update', $booking);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Booking $booking */
        $booking = $this->route('booking');

        return [
            ...$this->bookingFieldRules(),
            'scope' => [$booking->series_id !== null ? 'required' : 'prohibited', Rule::enum(EditScope::class)],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
            'extend_to_next_year' => ['sometimes', 'boolean'],
        ];
    }

    public function scope(): ?EditScope
    {
        return $this->enum('scope', EditScope::class);
    }
}
