<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && (bool) $this->user()->is_active;
    }

    protected function prepareForValidation(): void
    {
        $noHp = is_string($this->input('no_hp')) ? trim(strip_tags($this->input('no_hp'))) : $this->input('no_hp');

        $this->merge([
            'nama'  => is_string($this->input('nama')) ? trim(strip_tags($this->input('nama'))) : $this->input('nama'),
            'no_hp' => $noHp === '' ? null : $noHp,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama'  => ['required', 'string', 'min:3', 'max:100'],
            'no_hp' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.min'      => 'Nama lengkap minimal 3 karakter.',
            'nama.max'      => 'Nama lengkap maksimal 100 karakter.',
            'no_hp.max'     => 'Nomor HP maksimal 20 karakter.',
            'no_hp.regex'   => 'Format nomor HP tidak valid.',
        ];
    }
}
