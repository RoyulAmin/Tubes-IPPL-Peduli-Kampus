<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

final class StoreAdminUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isSuperAdmin() === true && (bool) $this->user()?->is_active;
    }

    protected function prepareForValidation(): void
    {
        $nimNip = is_string($this->input('nim_nip')) ? trim(strip_tags($this->input('nim_nip'))) : $this->input('nim_nip');
        $noHp = is_string($this->input('no_hp')) ? trim(strip_tags($this->input('no_hp'))) : $this->input('no_hp');

        $this->merge([
            'nama'    => is_string($this->input('nama')) ? trim(strip_tags($this->input('nama'))) : $this->input('nama'),
            'email'   => is_string($this->input('email')) ? strtolower(trim($this->input('email'))) : $this->input('email'),
            'nim_nip' => $nimNip === '' ? null : $nimNip,
            'no_hp'   => $noHp === '' ? null : $noHp,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama'        => ['required', 'string', 'min:3', 'max:100'],
            'email'       => ['required', 'string', 'email', 'max:100', 'unique:users,email'],
            'nim_nip'     => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-]+$/', 'unique:users,nim_nip'],
            'no_hp'       => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'role'        => ['required', 'in:user,petugas,superadmin'],
            'category_id' => ['required_if:role,petugas', 'nullable', 'integer', 'exists:categories,id'],
            'password'    => ['required', 'string', Password::min(8)],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('role') !== 'petugas' || $validator->errors()->has('category_id')) {
                    return;
                }

                $category = Category::find($this->integer('category_id'));
                if (!$category || !$category->is_active) {
                    $validator->errors()->add('category_id', 'Divisi kategori tidak aktif atau tidak ditemukan.');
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
            'nama.required'           => 'Nama lengkap wajib diisi.',
            'email.required'          => 'Email wajib diisi.',
            'email.email'             => 'Format email tidak valid.',
            'email.unique'            => 'Email sudah terdaftar.',
            'nim_nip.unique'          => 'NIM atau NIP sudah terdaftar.',
            'role.required'           => 'Peran pengguna wajib dipilih.',
            'role.in'                 => 'Peran pengguna tidak valid.',
            'category_id.required_if' => 'Divisi wajib dipilih untuk akun petugas.',
            'category_id.exists'      => 'Divisi yang dipilih tidak ditemukan.',
            'password.required'       => 'Password wajib diisi.',
            'password.min'            => 'Password minimal 8 karakter.',
        ];
    }
}
