<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class StoreAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() === true && (bool) $this->user()?->is_active;
    }

    protected function prepareForValidation(): void
    {
        $categoryId = $this->input('category_id');

        $this->merge([
            'category_id'      => $categoryId === '' ? null : $categoryId,
            'judul'            => is_string($this->input('judul')) ? trim(strip_tags($this->input('judul'))) : $this->input('judul'),
            'isi'              => is_string($this->input('isi')) ? trim(strip_tags($this->input('isi'))) : $this->input('isi'),
            'kirim_notifikasi' => $this->boolean('kirim_notifikasi'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_id'      => ['nullable', 'integer', 'exists:categories,id'],
            'judul'            => ['required', 'string', 'min:3', 'max:150'],
            'isi'              => ['required', 'string', 'min:5', 'max:5000'],
            'kirim_notifikasi' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $categoryId = $this->input('category_id');
                if ($categoryId === null || $validator->errors()->has('category_id')) {
                    return;
                }

                $category = Category::find((int) $categoryId);
                if (!$category || !$category->is_active) {
                    $validator->errors()->add('category_id', 'Kategori pengumuman tidak aktif atau tidak ditemukan.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.exists' => 'Kategori pengumuman tidak terdaftar.',
            'judul.required'     => 'Judul pengumuman wajib diisi.',
            'judul.min'          => 'Judul pengumuman minimal 3 karakter.',
            'judul.max'          => 'Judul pengumuman maksimal 150 karakter.',
            'isi.required'       => 'Isi pengumuman wajib diisi.',
            'isi.min'            => 'Isi pengumuman minimal 5 karakter.',
            'isi.max'            => 'Isi pengumuman maksimal 5000 karakter.',
        ];
    }
}
