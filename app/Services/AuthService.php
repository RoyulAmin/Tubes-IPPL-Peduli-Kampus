<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AuthService
{
    /**
     * Mendaftarkan akun mahasiswa baru dengan role terkunci ke 'user'.
     *
     * @param array<string, mixed> $data
     */
    public function registerStudent(array $data): User
    {
        $noHp = isset($data['no_hp']) ? trim((string) $data['no_hp']) : '';

        return DB::transaction(function () use ($data, $noHp): User {
            return User::create([
                'nama'        => trim((string) $data['nama']),
                'email'       => strtolower(trim((string) $data['email'])),
                'password'    => (string) $data['password'],
                'nim_nip'     => trim((string) $data['nim_nip']),
                'no_hp'       => $noHp !== '' ? $noHp : null,
                'role'        => 'user',
                'category_id' => null,
                'is_active'   => true,
            ]);
        });
    }

    /**
     * Memperbarui informasi kontak profil pengguna yang sedang login.
     *
     * @param array<string, mixed> $data
     */
    public function updateProfile(User $user, array $data): User
    {
        $noHp = isset($data['no_hp']) ? trim((string) $data['no_hp']) : '';

        $user->ubahProfil([
            'nama'  => trim((string) $data['nama']),
            'no_hp' => $noHp !== '' ? $noHp : null,
        ]);

        return $user->fresh(['category']);
    }

    /**
     * Memperbarui kata sandi pengguna yang sedang login.
     */
    public function updatePassword(User $user, string $newPassword): void
    {
        $user->ubahPassword($newPassword);
    }
}
