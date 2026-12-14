<?php

namespace App\Http\Requests;

use App\Enums\LeaveType;
use App\Models\LeaveRequest;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class LeaveRequestForm extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isEmployee();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['all_day' => $this->boolean('all_day')]);

        // Deel van een dag: altijd dezelfde dag.
        if (! $this->boolean('all_day')) {
            $this->merge(['end_date' => $this->input('start_date')]);
        }
    }

    public function rules(): array
    {
        $type = LeaveType::tryFrom((string) $this->input('type'));

        return [
            'type' => ['required', Rule::enum(LeaveType::class)],
            'all_day' => ['boolean'],
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.now()->subDays(30)->format('Y-m-d'), 'before:2100-01-01'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date', 'before:2100-01-01'],
            'start_time' => ['exclude_if:all_day,true', 'required', 'date_format:H:i'],
            'end_time' => ['exclude_if:all_day,true', 'required', 'date_format:H:i', 'after:start_time'],
            'reason' => [$type?->requiresReason() ? 'required' : 'nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'start_date.after_or_equal' => 'Verlof kan maximaal 30 dagen terug worden aangevraagd.',
            'end_date.after_or_equal' => 'De einddatum ligt vóór de begindatum.',
            'end_time.after' => 'De eindtijd moet na de begintijd liggen.',
            'reason.required' => 'Geef een reden op voor dit type verlof.',
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'soort verlof',
            'start_date' => 'begindatum',
            'end_date' => 'einddatum',
            'start_time' => 'begintijd',
            'end_time' => 'eindtijd',
            'reason' => 'reden',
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

                if ($start->diffInDays($end) > 90) {
                    $validator->errors()->add('end_date', 'Eén aanvraag mag maximaal 90 dagen beslaan. Splits langere periodes op.');
                }

                $overlap = LeaveRequest::query()
                    ->where('user_id', $this->user()->id)
                    ->active()
                    ->overlapping($start, $end)
                    ->first();

                if ($overlap) {
                    $validator->errors()->add('start_date', 'Je hebt al een aanvraag in deze periode ('.$overlap->periodLabel().', '.mb_strtolower($overlap->status->label()).').');
                }
            },
        ];
    }

    /** @return array{CarbonImmutable, CarbonImmutable} */
    public function period(): array
    {
        if ($this->boolean('all_day')) {
            return [
                CarbonImmutable::createFromFormat('Y-m-d', $this->input('start_date'))->startOfDay(),
                CarbonImmutable::createFromFormat('Y-m-d', $this->input('end_date'))->addDay()->startOfDay(),
            ];
        }

        return [
            CarbonImmutable::createFromFormat('Y-m-d H:i', $this->input('start_date').' '.$this->input('start_time')),
            CarbonImmutable::createFromFormat('Y-m-d H:i', $this->input('start_date').' '.$this->input('end_time')),
        ];
    }
}
