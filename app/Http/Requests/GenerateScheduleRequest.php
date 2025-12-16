<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GenerateScheduleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true; // Akan di-handle oleh middleware auth
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'period' => ['required', 'string', Rule::in(['daily', 'weekly', 'custom'])],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => [
                'required_if:period,custom',
                'date',
                'after_or_equal:start_date',
                'before_or_equal:' . now()->addMonths(3)->format('Y-m-d')
            ],
            'prioritize_deadline' => ['boolean'],
            'use_preferred_time' => ['boolean'],
            'include_break' => ['boolean'],
            'include_weekend' => ['boolean'],
            'overwrite_existing' => ['boolean'],
            'notify_on_complete' => ['boolean'],
            'constraints' => ['sometimes', 'array'],
            'constraints.max_study_hours_per_day' => ['numeric', 'min:1', 'max:10'],
            'constraints.min_break_minutes' => ['integer', 'min:5', 'max:60'],
            'constraints.max_session_hours' => ['numeric', 'min:0.5', 'max:4'],
            'constraints.preferred_time_range' => ['sometimes', 'array'],
            'constraints.preferred_time_range.start' => ['date_format:H:i:s'],
            'constraints.preferred_time_range.end' => ['date_format:H:i:s', 'after:constraints.preferred_time_range.start'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'period.in' => 'Periode harus daily, weekly, atau custom.',
            'start_date.after_or_equal' => 'Tanggal mulai tidak boleh di masa lalu.',
            'end_date.before_or_equal' => 'Jadwal maksimal untuk 3 bulan ke depan.',
            'constraints.preferred_time_range.end.after' => 'Waktu selesai harus setelah waktu mulai.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        // Set default values jika tidak diisi
        $this->merge([
            'period' => $this->period ?? 'weekly',
            'prioritize_deadline' => $this->boolean('prioritize_deadline', true),
            'use_preferred_time' => $this->boolean('use_preferred_time', true),
            'include_break' => $this->boolean('include_break', true),
            'include_weekend' => $this->boolean('include_weekend', false),
            'overwrite_existing' => $this->boolean('overwrite_existing', true),
            'notify_on_complete' => $this->boolean('notify_on_complete', true),
            'constraints' => $this->constraints ?? [],
        ]);

        // Jika period weekly, set end_date otomatis 6 hari setelah start_date
        if ($this->period === 'weekly' && !$this->has('end_date')) {
            $startDate = \Carbon\Carbon::parse($this->start_date);
            $this->merge([
                'end_date' => $startDate->copy()->addDays(6)->format('Y-m-d')
            ]);
        }

        // Jika period daily, end_date = start_date
        if ($this->period === 'daily' && !$this->has('end_date')) {
            $this->merge([
                'end_date' => $this->start_date
            ]);
        }
    }
}
