<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class StudentLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'exam_code' => ['required', 'string', 'max:40'],
            'identity_number' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'exam_code.required' => 'Kode ujian wajib diisi.',
            'identity_number.required' => 'NIS atau nomor identitas siswa wajib diisi.',
            'password.required' => 'PIN atau password wajib diisi.',
        ];
    }
}
