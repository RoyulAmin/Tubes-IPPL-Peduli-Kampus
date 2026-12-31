<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() === true && (bool) $this->user()?->is_active;
    }

    protected function prepareForValidation(): void
    {
        $deskripsi = is_string($this->input('deskripsi')) ? trim(strip_tags($this->input('deskripsi'))) : $this->input('deskripsi');

        $this->merge([
            'kode'      => is_string($this->input('kode')) ? strtoupper(trim(strip_tags($this->input('kode')))) : $this->input('kode'),
            'nama'      => is_string($this->input('nama')) ? trim(strip_tags($this->input('nama'))) : $this->input('nama'),
            'deskripsi' => $deskripsi === '' ? null : $deskripsi,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kode'      => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9_]+$/', Rule::unique('categories', 'kode')->ignore($this->route('category'))],
            'nama'      => ['required', 'string', 'min:2', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.required' => 'Kode kategori wajib diisi.',
            'kode.max'      => 'Kode kategori maksimal 10 karakter.',
            'kode.regex'    => 'Kode kategori hanya boleh huruf kapital, angka, atau garis bawah.',
            'kode.unique'   => 'Kode kategori sudah digunakan.',
            'nama.required' => 'Nama kategori wajib diisi.',
        ];
    }
}
