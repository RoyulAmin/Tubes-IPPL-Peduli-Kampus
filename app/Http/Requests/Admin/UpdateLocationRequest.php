<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateLocationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() === true && (bool) $this->user()?->is_active;
    }

    protected function prepareForValidation(): void
    {
        $lantai = is_string($this->input('lantai')) ? trim(strip_tags($this->input('lantai'))) : $this->input('lantai');
        $ruangan = is_string($this->input('ruangan')) ? trim(strip_tags($this->input('ruangan'))) : $this->input('ruangan');
        $keterangan = is_string($this->input('keterangan')) ? trim(strip_tags($this->input('keterangan'))) : $this->input('keterangan');

        $this->merge([
            'gedung'     => is_string($this->input('gedung')) ? trim(strip_tags($this->input('gedung'))) : $this->input('gedung'),
            'lantai'     => $lantai === '' ? null : $lantai,
            'ruangan'    => $ruangan === '' ? null : $ruangan,
            'keterangan' => $keterangan === '' ? null : $keterangan,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'gedung'     => ['required', 'string', 'min:2', 'max:100'],
            'lantai'     => ['nullable', 'string', 'max:10'],
            'ruangan'    => ['nullable', 'string', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'gedung.required' => 'Nama gedung wajib diisi.',
            'gedung.min'      => 'Nama gedung minimal 2 karakter.',
            'gedung.max'      => 'Nama gedung maksimal 100 karakter.',
        ];
    }
}
