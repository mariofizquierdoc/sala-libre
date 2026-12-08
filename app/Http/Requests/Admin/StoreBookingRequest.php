<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Admin\Concerns\ValidatesBookingFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create a one-off booking, or a weekly series when "repeat" is present.
 */
class StoreBookingRequest extends FormRequest
{
    use ValidatesBookingFields;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            ...$this->bookingFieldRules(),
            'repeat' => ['nullable', 'array'],
            'repeat.weekdays' => ['required_with:repeat', 'array', 'min:1'],
            'repeat.weekdays.*' => ['integer', 'distinct', Rule::in(config('sala_libre.business_days'))],
            'repeat.end_date' => ['required_with:repeat', 'date_format:Y-m-d', 'after_or_equal:date'],
            'repeat.extend_to_next_year' => ['sometimes', 'boolean'],
        ];
    }

    public function isSeries(): bool
    {
        return $this->filled('repeat');
    }

    /**
     * @return list<int>
     */
    public function weekdays(): array
    {
        return array_values(array_map('intval', (array) $this->input('repeat.weekdays', [])));
    }
}
