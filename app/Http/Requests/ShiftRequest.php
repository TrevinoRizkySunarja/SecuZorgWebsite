<?php

namespace App\Http\Requests;

use App\Models\Shift;
use App\Support\ShiftRules;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isManager();
    }

    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'employee')->where('active', true)],
            'location_id' => ['required', 'integer', Rule::exists('locations', 'id')],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:2020-01-01', 'before:2100-01-01'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'break_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'post' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
            'publish' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'user_id' => 'medewerker',
            'location_id' => 'locatie',
            'date' => 'datum',
            'start_time' => 'begintijd',
            'end_time' => 'eindtijd',
            'break_minutes' => 'pauze',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                [$start, $end] = $this->period();
                $current = $this->route('shift');

                $problems = ShiftRules::problems(
                    $this->filled('user_id') ? (int) $this->input('user_id') : null,
                    $start,
                    $end,
                    (int) $this->input('break_minutes'),
                    $current instanceof Shift ? $current : null,
                );

                foreach ($problems as $field => $message) {
                    $validator->errors()->add($field === 'leave' ? 'user_id' : $field, $message);
                }
            },
        ];
    }

    /**
     * Eindtijd vóór of gelijk aan begintijd = nachtdienst die de volgende dag eindigt.
     *
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    public function period(): array
    {
        $start = CarbonImmutable::createFromFormat('Y-m-d H:i', $this->input('date').' '.$this->input('start_time'));
        $end = CarbonImmutable::createFromFormat('Y-m-d H:i', $this->input('date').' '.$this->input('end_time'));

        if ($end <= $start) {
            $end = $end->addDay();
        }

        return [$start, $end];
    }

    /** @return array<string, mixed> */
    public function shiftData(): array
    {
        [$start, $end] = $this->period();

        return [
            'user_id' => $this->input('user_id') ?: null,
            'location_id' => (int) $this->input('location_id'),
            'starts_at' => $start,
            'ends_at' => $end,
            'break_minutes' => (int) $this->input('break_minutes'),
            'post' => $this->input('post'),
            'notes' => $this->input('notes'),
        ];
    }
}
