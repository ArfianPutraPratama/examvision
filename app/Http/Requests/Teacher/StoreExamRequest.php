<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class StoreExamRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $updates = [];

        if ($this->has('code')) {
            $updates['code'] = strtoupper(trim((string) $this->input('code')));
        }

        foreach (['starts_at', 'ends_at', 'class_name'] as $field) {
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
            'title' => ['required', 'string', 'max:180'],
            'code' => ['required', 'string', 'max:40', 'alpha_dash', 'unique:exams,code'],
            'subject' => ['nullable', 'string', 'max:100'],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:300'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
            'class_name' => ['nullable', 'string', 'max:120'],
            'allow_teacher_answer_key' => ['sometimes', 'boolean'],
            'show_score_after_submit' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul ujian wajib diisi.',
            'code.required' => 'Kode ujian wajib diisi.',
            'code.unique' => 'Kode ujian sudah digunakan.',
            'code.alpha_dash' => 'Kode ujian hanya boleh huruf, angka, tanda hubung, atau garis bawah.',
            'duration_minutes.required' => 'Durasi ujian wajib diisi.',
            'ends_at.after' => 'Waktu selesai ujian harus lebih akhir dari waktu mulai.',
        ];
    }
}
