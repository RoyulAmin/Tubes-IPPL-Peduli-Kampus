<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

final class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            // 1. Super Admin
            [
                'id'          => 1,
                'nama'        => 'Administrator Pusat Telkom University',
                'email'       => 'admin@telkomuniversity.ac.id',
                'password'    => Hash::make('password123'),
                'nim_nip'     => '198501010001',
                'no_hp'       => '081234567890',
                'role'        => 'superadmin',
                'category_id' => null,
                'is_active'   => true,
            ],

            // 2. Petugas Divisi Fasilitas (Kategori 1)
            [
                'id'          => 2,
                'nama'        => 'Bambang Sudibyo (Teknisi Sarpras)',
                'email'       => 'petugas.fasilitas@telkomuniversity.ac.id',
                'password'    => Hash::make('password123'),
                'nim_nip'     => '198802020002',
                'no_hp'       => '081234567891',
                'role'        => 'petugas',
                'category_id' => 1,
                'is_active'   => true,
            ],

            // 3. Petugas Divisi IT (Kategori 2)
            [
                'id'          => 3,
                'nama'        => 'Indra Kusuma (Staf IT Helpdesk)',
                'email'       => 'petugas.it@telkomuniversity.ac.id',
                'password'    => Hash::make('password123'),
                'nim_nip'     => '199003030003',
                'no_hp'       => '081234567892',
                'role'        => 'petugas',
                'category_id' => 2,
                'is_active'   => true,
            ],

            // 4. Petugas Divisi Kebersihan (Kategori 3)
            [
                'id'          => 4,
                'nama'        => 'Supardi (Koordinator Kebersihan)',
                'email'       => 'petugas.kebersihan@telkomuniversity.ac.id',
                'password'    => Hash::make('password123'),
                'nim_nip'     => '198404040004',
                'no_hp'       => '081234567893',
                'role'        => 'petugas',
                'category_id' => 3,
                'is_active'   => true,
            ],

            // 5. Petugas Divisi Keamanan (Kategori 4)
            [
                'id'          => 5,
                'nama'        => 'Agus Pratama (Komandan Satpam)',
                'email'       => 'petugas.keamanan@telkomuniversity.ac.id',
                'password'    => Hash::make('password123'),
                'nim_nip'     => '198605050005',
                'no_hp'       => '081234567894',
                'role'        => 'petugas',
                'category_id' => 4,
                'is_active'   => true,
            ],

            // 6. Petugas Divisi Akademik (Kategori 5)
            [
                'id'          => 6,
                'nama'        => 'Ratna Sari (Staf Bagian Akademik)',
                'email'       => 'petugas.akademik@telkomuniversity.ac.id',
                'password'    => Hash::make('password123'),
                'nim_nip'     => '199206060006',
                'no_hp'       => '081234567895',
                'role'        => 'petugas',
                'category_id' => 5,
                'is_active'   => true,
            ],

            // 7. Petugas Divisi Anomali (Kategori 6)
            [
                'id'          => 7,
                'nama'        => 'Hendra Wijaya (Unit Investigasi Khusus)',
                'email'       => 'petugas.anomali@telkomuniversity.ac.id',
                'password'    => Hash::make('password123'),
                'nim_nip'     => '198907070007',
                'no_hp'       => '081234567896',
                'role'        => 'petugas',
                'category_id' => 6,
                'is_active'   => true,
            ],

            // 8. Mahasiswa 1
            [
                'id'          => 8,
                'nama'        => 'Ahmad Fajar Pratama',
                'email'       => 'mhs.ahmad@student.telkomuniversity.ac.id',
                'password'    => Hash::make('password123'),
                'nim_nip'     => '1301210001',
                'no_hp'       => '081298765431',
                'role'        => 'user',
                'category_id' => null,
                'is_active'   => true,
            ],

            // 9. Mahasiswa 2
            [
                'id'          => 9,
                'nama'        => 'Siti Nurhaliza',
                'email'       => 'mhs.siti@student.telkomuniversity.ac.id',
                'password'    => Hash::make('password123'),
                'nim_nip'     => '1301210002',
                'no_hp'       => '081298765432',
                'role'        => 'user',
                'category_id' => null,
                'is_active'   => true,
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(['id' => $user['id']], $user);
        }
    }
}
