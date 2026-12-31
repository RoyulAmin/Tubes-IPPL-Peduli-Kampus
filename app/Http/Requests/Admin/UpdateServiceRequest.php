<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() === true && (bool) $this->user()?->is_active;
    }

    protected function prepareForValidation(): void
    {
        $deskripsi = is_string($this->input('deskripsi')) ? trim(strip_tags($this->input('deskripsi'))) : $this->input('deskripsi');
        $persyaratan = is_string($this->input('persyaratan')) ? trim(strip_tags($this->input('persyaratan'))) : $this->input('persyaratan');

        $this->merge([
            'nama'        => is_string($this->input('nama')) ? trim(strip_tags($this->input('nama'))) : $this->input('nama'),
            'deskripsi'   => $deskripsi === '' ? null : $deskripsi,
            'persyaratan' => $persyaratan === '' ? null : $persyaratan,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'nama'        => ['required', 'string', 'min:3', 'max:120'],
            'deskripsi'   => ['nullable', 'string', 'max:2000'],
            'persyaratan' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori divisi wajib dipilih.',
            'category_id.exists'   => 'Kategori divisi tidak ditemukan.',
            'nama.required'        => 'Nama layanan wajib diisi.',
            'nama.min'             => 'Nama layanan minimal 3 karakter.',
            'nama.max'             => 'Nama layanan maksimal 120 karakter.',
        ];
    }
}
