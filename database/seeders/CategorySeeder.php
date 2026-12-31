<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

final class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'id'        => 1,
                'kode'      => 'FAS',
                'nama'      => 'Fasilitas dan Sarana Prasarana',
                'deskripsi' => 'Penanganan kerusakan sarana fisik kampus seperti AC, proyektor, kursi, meja, toilet, lift, dan gedung.',
                'is_active' => true,
            ],
            [
                'id'        => 2,
                'kode'      => 'IT',
                'nama'      => 'Teknologi Informasi dan Jaringan',
                'deskripsi' => 'Penanganan kendala Wi-Fi kampus, akun SSO, LMS CeLOE, i-Gracias, dan perangkat laboratorium komputer.',
                'is_active' => true,
            ],
            [
                'id'        => 3,
                'kode'      => 'KBR',
                'nama'      => 'Kebersihan dan Lingkungan Kampus',
                'deskripsi' => 'Pengelolaan sanitasi ruangan, penanganan sampah, koridor kotor, toilet, dan pertamanan kampus.',
                'is_active' => true,
            ],
            [
                'id'        => 4,
                'kode'      => 'KMN',
                'nama'      => 'Keamanan dan Ketertiban Kampus',
                'deskripsi' => 'Laporan kehilangan barang, pencurian, insiden lalu lintas, penertiban parkir, dan pos satpam.',
                'is_active' => true,
            ],
            [
                'id'        => 5,
                'kode'      => 'AKD',
                'nama'      => 'Akademik dan Layanan Kemahasiswaan',
                'deskripsi' => 'Aduan jadwal kuliah, presensi, masalah nilai di i-Gracias, pelayanan dosen, dan tata usaha fakultas.',
                'is_active' => true,
            ],
            [
                'id'        => 6,
                'kode'      => 'ANM',
                'nama'      => 'Penanganan Anomali dan Kasus Khusus',
                'deskripsi' => 'Penanganan laporan kejadian tidak lazim, temuan benda mencurigakan, atau kasus anomali di luar kategori standar.',
                'is_active' => true,
            ],
        ];

        foreach ($categories as $cat) {
            Category::updateOrCreate(['id' => $cat['id']], $cat);
        }
    }
}
