<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class UpdateExamScheduleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $updates = [];

        foreach (['starts_at', 'ends_at'] as $field) {
            if ($this->input($field) === '') {
                $updates[$field] = null;
            }
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->isTeacher() ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:300'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'duration_minutes.required' => 'Durasi ujian wajib diisi.',
            'ends_at.after' => 'Jam selesai harus lebih akhir dari jam mulai.',
        ];
    }
}
