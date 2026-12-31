<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

final class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            [
                'id'         => 1,
                'gedung'     => 'Gedung Tokong Nanas (GKU)',
                'lantai'     => '3',
                'ruangan'    => 'Ruang Kuliah 302',
                'keterangan' => 'Ruang kuliah teori bersama lantai 3 sayap barat',
                'is_active'  => true,
            ],
            [
                'id'         => 2,
                'gedung'     => 'Gedung Grha Widyatama (Auditorium)',
                'lantai'     => '1',
                'ruangan'    => 'Hall Utama',
                'keterangan' => 'Gedung serbaguna dan pertemuan mahasiswa',
                'is_active'  => true,
            ],
            [
                'id'         => 3,
                'gedung'     => 'Gedung Open Library (Perpustakaan)',
                'lantai'     => '2',
                'ruangan'    => 'Ruang Baca Barat',
                'keterangan' => 'Area belajar tenang dan koleksi buku sains',
                'is_active'  => true,
            ],
            [
                'id'         => 4,
                'gedung'     => 'Gedung Kuliah Bersama Fakultas Informatika',
                'lantai'     => '4',
                'ruangan'    => 'Lab Komputer Rekayasa Perangkat Lunak',
                'keterangan' => 'Laboratorium praktikum mahasiswa tingkat 3',
                'is_active'  => true,
            ],
            [
                'id'         => 5,
                'gedung'     => 'Kawasan Parkir Timur Kampus',
                'lantai'     => 'Dasar',
                'ruangan'    => 'Area Parkir Motor Blok B',
                'keterangan' => 'Kawasan parkir sepeda motor mahasiswa',
                'is_active'  => true,
            ],
            [
                'id'         => 6,
                'gedung'     => 'Gedung Asrama Mahasiswa Putra',
                'lantai'     => '2',
                'ruangan'    => 'Kamar 215',
                'keterangan' => 'Hunian mahasiswa penerima beasiswa tahun pertama',
                'is_active'  => true,
            ],
        ];

        foreach ($locations as $loc) {
            Location::updateOrCreate(['id' => $loc['id']], $loc);
        }
    }
}
