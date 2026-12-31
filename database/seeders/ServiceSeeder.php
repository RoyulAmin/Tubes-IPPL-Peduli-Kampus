<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

final class ServiceSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            // Kategori 1: FAS (Fasilitas)
            [
                'id'          => 1,
                'category_id' => 1,
                'nama'        => 'AC Mati / Bocor / Masalah Kelistrikan',
                'deskripsi'   => 'Aduan terkait pendingin ruangan yang tidak dingin, air menetes, atau stopkontak padam.',
                'persyaratan' => 'Sebutkan gedung, lantai, dan nomor ruangan secara spesifik.',
                'is_active'   => true,
            ],
            [
                'id'          => 2,
                'category_id' => 1,
                'nama'        => 'Proyektor / Layar LCD Ruangan Rusak',
                'deskripsi'   => 'Laporan proyektor buram, tidak menampilkan gambar, atau kabel HDMI putus.',
                'persyaratan' => 'Lampirkan foto kondisi indikator lampu proyektor.',
                'is_active'   => true,
            ],
            [
                'id'          => 3,
                'category_id' => 1,
                'nama'        => 'Kerusakan Meja, Kursi, atau Pintu Kelas',
                'deskripsi'   => 'Kerusakan fisik mebeler ruang perkuliahan yang mengganggu proses belajar.',
                'persyaratan' => 'Cantumkan jumlah unit yang membutuhkan perbaikan.',
                'is_active'   => true,
            ],
            [
                'id'          => 4,
                'category_id' => 1,
                'nama'        => 'Kerusakan Lift atau Eskalator Gedung',
                'deskripsi'   => 'Laporan lift macet, bunyi tidak normal, atau tombol indikator lantai tidak berfungsi.',
                'persyaratan' => 'Sebutkan lantai posisi lift yang bermasalah.',
                'is_active'   => true,
            ],

            // Kategori 2: IT (Teknologi Informasi)
            [
                'id'          => 5,
                'category_id' => 2,
                'nama'        => 'Gangguan Akses Wi-Fi Kampus (TelU-Secure)',
                'deskripsi'   => 'Keluhan sinyal Wi-Fi lemah, tidak bisa autentikasi, atau internet lambat.',
                'persyaratan' => 'Cantumkan username SSO dan lokasi titik koneksi.',
                'is_active'   => true,
            ],
            [
                'id'          => 6,
                'category_id' => 2,
                'nama'        => 'Kendala Login Akun SSO / i-Gracias',
                'deskripsi'   => 'Akun terkunci, lupa password email kampus, atau autentikasi dua faktor error.',
                'persyaratan' => 'Sertakan NIM dan foto Kartu Tanda Mahasiswa (KTM).',
                'is_active'   => true,
            ],
            [
                'id'          => 7,
                'category_id' => 2,
                'nama'        => 'Error Portal LMS CeLOE / Pengumpulan Tugas',
                'deskripsi'   => 'Kendala server LMS error 500, gagal unggah berkas ujian, atau presensi kuliah tidak tercatat.',
                'persyaratan' => 'Sertakan tangkapan layar (screenshot) kode error yang muncul.',
                'is_active'   => true,
            ],
            [
                'id'          => 8,
                'category_id' => 2,
                'nama'        => 'Masalah Komputer / Jaringan Laboratorium',
                'deskripsi'   => 'PC laboratorium tidak bisa booting, keyboard rusak, atau jaringan LAN terputus.',
                'persyaratan' => 'Sebutkan nama laboratorium dan nomor PC.',
                'is_active'   => true,
            ],

            // Kategori 3: KBR (Kebersihan)
            [
                'id'          => 9,
                'category_id' => 3,
                'nama'        => 'Toilet Kotor / Air Mati / Saluran Mampet',
                'deskripsi'   => 'Kebersihan toilet gedung kuliah yang memerlukan penanganan kebersihan segera.',
                'persyaratan' => 'Sebutkan gedung dan lantai toilet terkait.',
                'is_active'   => true,
            ],
            [
                'id'          => 10,
                'category_id' => 3,
                'nama'        => 'Tempat Sampah Penuh / Bau Tidak Sedap',
                'deskripsi'   => 'Tempat pembuangan sampah yang meluap di koridor atau area kantin.',
                'persyaratan' => 'Sebutkan titik patokan lokasi tempat sampah.',
                'is_active'   => true,
            ],
            [
                'id'          => 11,
                'category_id' => 3,
                'nama'        => 'Lantai Basah / Bocor Saat Hujan',
                'deskripsi'   => 'Air hujan masuk ke koridor gedung yang berpotensi membahayakan pejalan kaki.',
                'persyaratan' => 'Sebutkan lantai gedung yang tergenang air.',
                'is_active'   => true,
            ],
            [
                'id'          => 12,
                'category_id' => 3,
                'nama'        => 'Taman Kampus Kotor / Rumput Liar Menghalangi Jalan',
                'deskripsi'   => 'Dahan pohon patah, rumput liar tinggi, atau sampah di taman kampus.',
                'persyaratan' => 'Sebutkan area taman di depan gedung mana.',
                'is_active'   => true,
            ],

            // Kategori 4: KMN (Keamanan)
            [
                'id'          => 13,
                'category_id' => 4,
                'nama'        => 'Laporan Barang Hilang / Tertinggal di Area Kampus',
                'deskripsi'   => 'Laporan kehilangan dompet, gawai, flashdisk, kartu identitas, atau jaket.',
                'persyaratan' => 'Deskripsikan ciri-ciri barang dan perkiraan waktu kehilangan.',
                'is_active'   => true,
            ],
            [
                'id'          => 14,
                'category_id' => 4,
                'nama'        => 'Pencurian Helm / Kendaraan / Aksesoris Parkir',
                'deskripsi'   => 'Kehilangan helm atau kerusakan kendaraan di area parkir resmi kampus.',
                'persyaratan' => 'Sertakan nomor plat kendaraan dan karcis parkir.',
                'is_active'   => true,
            ],
            [
                'id'          => 15,
                'category_id' => 4,
                'nama'        => 'Penertiban Parkir Liar / Pemblokiran Akses Kendaraan',
                'deskripsi'   => 'Kendaraan diparkir sembarangan yang menghalangi jalan darurat atau pejalan kaki.',
                'persyaratan' => 'Lampirkan foto posisi kendaraan yang memblokir akses.',
                'is_active'   => true,
            ],
            [
                'id'          => 16,
                'category_id' => 4,
                'nama'        => 'Laporan Insiden Mencurigakan / Gangguan Keamanan',
                'deskripsi'   => 'Orang asing berperilaku mencurigakan, pemalakan, atau keributan di kawasan kampus.',
                'persyaratan' => 'Sebutkan lokasi secara detail untuk pengiriman petugas patroli.',
                'is_active'   => true,
            ],

            // Kategori 5: AKD (Akademik)
            [
                'id'          => 17,
                'category_id' => 5,
                'nama'        => 'Keterlambatan / Ketidakhadiran Dosen Tanpa Pemberitahuan',
                'deskripsi'   => 'Dosen pengampu tidak hadir lebih dari 30 menit tanpa kabar atau jadwal pengganti.',
                'persyaratan' => 'Cantumkan kode mata kuliah, nama kelas, dan nama dosen.',
                'is_active'   => true,
            ],
            [
                'id'          => 18,
                'category_id' => 5,
                'nama'        => 'Kendala Input Nilai / Nilai Belum Muncul di i-Gracias',
                'deskripsi'   => 'Nilai tugas, kuis, atau ujian akhir belum diunggah setelah batas waktu kelulusan.',
                'persyaratan' => 'Cantumkan semester akademik dan kode mata kuliah.',
                'is_active'   => true,
            ],
            [
                'id'          => 19,
                'category_id' => 5,
                'nama'        => 'Masalah Registrasi Mata Kuliah / Bentrok Jadwal',
                'deskripsi'   => 'Kapasitas kelas penuh untuk mata kuliah wajib atau jadwal bentrok sistem.',
                'persyaratan' => 'Cantumkan SKS yang telah diambil dan persetujuan dosen wali.',
                'is_active'   => true,
            ],
            [
                'id'          => 20,
                'category_id' => 5,
                'nama'        => 'Keluhan Pelayanan Administrasi Tata Usaha / Fakultas',
                'deskripsi'   => 'Keterlambatan legalisir ijazah, surat pengantar magang, atau pelayanan loket TU.',
                'persyaratan' => 'Sebutkan loket fakultas yang dituju.',
                'is_active'   => true,
            ],

            // Kategori 6: ANM (Anomali)
            [
                'id'          => 21,
                'category_id' => 6,
                'nama'        => 'Laporan Kejadian Tidak Lazim / Anomali Sarana Kampus',
                'deskripsi'   => 'Laporan kondisi aneh, fenomena misterius, atau temuan asing yang tidak terakomodasi dalam kategori reguler.',
                'persyaratan' => 'Deskripsikan kronologi kejadian secara objektif dan lampirkan bukti foto.',
                'is_active'   => true,
            ],
        ];

        foreach ($services as $srv) {
            Service::updateOrCreate(['id' => $srv['id']], $srv);
        }
    }
}
