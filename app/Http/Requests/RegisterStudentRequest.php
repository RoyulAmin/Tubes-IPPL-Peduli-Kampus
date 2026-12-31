<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class RegisterStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() === null;
    }

    protected function prepareForValidation(): void
    {
        $noHp = is_string($this->input('no_hp')) ? trim(strip_tags($this->input('no_hp'))) : $this->input('no_hp');

        $this->merge([
            'nama'    => is_string($this->input('nama')) ? trim(strip_tags($this->input('nama'))) : $this->input('nama'),
            'email'   => is_string($this->input('email')) ? strtolower(trim($this->input('email'))) : $this->input('email'),
            'nim_nip' => is_string($this->input('nim_nip')) ? trim(strip_tags($this->input('nim_nip'))) : $this->input('nim_nip'),
            'no_hp'   => $noHp === '' ? null : $noHp,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama'     => ['required', 'string', 'min:3', 'max:100'],
            'email'    => ['required', 'string', 'email', 'max:100', 'regex:/^[^@\s]+@student\.telkomuniversity\.ac\.id$/i', 'unique:users,email'],
            'nim_nip'  => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-]+$/', 'unique:users,nim_nip'],
            'no_hp'    => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required'      => 'Nama lengkap wajib diisi.',
            'nama.min'           => 'Nama lengkap minimal 3 karakter.',
            'nama.max'           => 'Nama lengkap maksimal 100 karakter.',
            'email.required'     => 'Email kampus wajib diisi.',
            'email.email'        => 'Format email tidak valid.',
            'email.max'          => 'Email kampus maksimal 100 karakter.',
            'email.regex'        => 'Registrasi wajib menggunakan email mahasiswa @student.telkomuniversity.ac.id.',
            'email.unique'       => 'Email kampus sudah terdaftar.',
            'nim_nip.required'   => 'NIM wajib diisi.',
            'nim_nip.max'        => 'NIM maksimal 30 karakter.',
            'nim_nip.regex'      => 'NIM hanya boleh berisi huruf, angka, atau tanda hubung.',
            'nim_nip.unique'     => 'NIM sudah terdaftar.',
            'no_hp.max'          => 'Nomor HP maksimal 20 karakter.',
            'no_hp.regex'        => 'Format nomor HP tidak valid.',
            'password.required'  => 'Password wajib diisi.',
            'password.min'       => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sesuai.',
        ];
    }
}
