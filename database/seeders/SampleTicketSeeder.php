<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AiClassification;
use App\Models\Announcement;
use App\Models\Attachment;
use App\Models\ComplaintTicket;
use App\Models\Notification;
use App\Models\RequestLog;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

final class SampleTicketSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        // 1. Pengumuman Kampus
        Announcement::updateOrCreate(['id' => 1], [
            'id'          => 1,
            'category_id' => 2,
            'judul'       => 'Pemeliharaan Jaringan Wi-Fi TelU-Secure Akhir Pekan',
            'isi'         => 'Diberitahukan kepada seluruh mahasiswa bahwa akan dilakukan upgrade access point pada hari Sabtu pukul 22.00 WIB.',
            'is_active'   => true,
            'created_by'  => 1,
            'created_at'  => $now->copy()->subDays(2),
            'updated_at'  => $now->copy()->subDays(2),
        ]);

        Announcement::updateOrCreate(['id' => 2], [
            'id'          => 2,
            'category_id' => null,
            'judul'       => 'Tata Tertib Penggunaan Ruang Kuliah dan Sarana Kampus',
            'isi'         => 'Seluruh sivitas akademika diimbau untuk mematikan AC dan proyektor setelah selesai menggunakan ruang kelas.',
            'is_active'   => true,
            'created_by'  => 1,
            'created_at'  => $now->copy()->subDays(5),
            'updated_at'  => $now->copy()->subDays(5),
        ]);

        // 2. Tiket Sampel 1: Masalah AC Bocor (Status: diproses)
        $ticket1 = ComplaintTicket::updateOrCreate(['id' => 1], [
            'id'                 => 1,
            'kode_tiket'         => 'TKT-20261027-FAS1',
            'user_id'            => 8,
            'service_id'         => 1,
            'location_id'        => 1,
            'detail_lokasi'      => 'Dekat jendela baris ketiga sebelah kiri',
            'judul'              => 'AC Ruang Kuliah 302 Bocor dan Menetes Deras',
            'deskripsi'          => 'Air AC menetes deras hingga membasahi meja mahasiswa dan lantai menjadi sangat licin saat kuliah berlangsung.',
            'prioritas'          => 'tinggi',
            'status'             => 'diproses',
            'is_anonymous'       => false,
            'assigned_to'        => 2,
            'rating'             => null,
            'ulasan'             => null,
            'first_responded_at' => $now->copy()->subHours(3),
            'completed_at'       => null,
            'closed_at'          => null,
            'created_at'         => $now->copy()->subHours(5),
            'updated_at'         => $now->copy()->subHours(3),
        ]);

        RequestLog::create([
            'request_id'     => $ticket1->id,
            'user_id'        => 8,
            'action'         => 'dibuat',
            'old_status'     => null,
            'new_status'     => 'diajukan',
            'target_user_id' => null,
            'pesan'          => 'Tiket aduan berhasil diajukan oleh mahasiswa pelapor.',
            'is_internal'    => false,
            'created_at'     => $now->copy()->subHours(5),
        ]);

        RequestLog::create([
            'request_id'     => $ticket1->id,
            'user_id'        => 2,
            'action'         => 'ditugaskan',
            'old_status'     => 'diajukan',
            'new_status'     => 'diproses',
            'target_user_id' => 2,
            'pesan'          => 'Teknisi fasilitas telah menerima tiket dan menuju lokasi untuk pembersihan pipa drainase AC.',
            'is_internal'    => false,
            'created_at'     => $now->copy()->subHours(3),
        ]);

        RequestLog::create([
            'request_id'     => $ticket1->id,
            'user_id'        => 2,
            'action'         => 'catatan_internal',
            'old_status'     => 'diproses',
            'new_status'     => 'diproses',
            'target_user_id' => null,
            'pesan'          => 'Perlu pergantian pipa fleksibel AC merk Daikin 2 PK, stok part tersedia di gudang logistik.',
            'is_internal'    => true,
            'created_at'     => $now->copy()->subHours(2),
        ]);

        Attachment::create([
            'request_id'    => $ticket1->id,
            'uploaded_by'   => 8,
            'tipe_lampiran' => 'pelapor',
            'file_name'     => 'bukti_ac_bocor.jpg',
            'file_path'     => 'attachments/sample_ac_bocor.jpg',
            'file_type'     => 'image/jpeg',
            'file_ext'      => 'jpg',
            'file_size'     => 1048576,
            'created_at'    => $now->copy()->subHours(5),
        ]);

        AiClassification::create([
            'request_id'            => $ticket1->id,
            'model_name'            => 'indobert-telkomplain-v1',
            'predicted_category_id' => 1,
            'predicted_service_id'  => 1,
            'predicted_priority'    => 'tinggi',
            'confidence'            => 0.945,
            'raw_response'          => [
                'category'   => 'FAS',
                'service'    => 'AC Mati / Bocor / Masalah Kelistrikan',
                'confidence' => 0.945,
            ],
            'review_status'         => 'sesuai',
            'reviewed_by'           => 2,
            'reviewed_at'           => $now->copy()->subHours(3),
            'created_at'            => $now->copy()->subHours(5),
        ]);

        Notification::create([
            'user_id'    => 8,
            'request_id' => $ticket1->id,
            'tipe'       => 'status',
            'judul'      => 'Tiket Anda Sedang Diproses',
            'pesan'      => 'Petugas Bambang Sudibyo sedang menangani aduan AC Ruang Kuliah 302.',
            'is_read'    => false,
            'created_at' => $now->copy()->subHours(3),
        ]);

        // 3. Tiket Sampel 2: Gangguan Wi-Fi (Status: selesai, rating 5)
        $ticket2 = ComplaintTicket::updateOrCreate(['id' => 2], [
            'id'                 => 2,
            'kode_tiket'         => 'TKT-20261026-IT01',
            'user_id'            => 9,
            'service_id'         => 5,
            'location_id'        => 3,
            'detail_lokasi'      => 'Meja belajar pojok timur lantai 2',
            'judul'              => 'Wi-Fi TelU-Secure Tidak Bisa Terhubung di Open Library',
            'deskripsi'          => 'Muncul tulisan Can not connect to this network padahal username dan password SSO sudah benar.',
            'prioritas'          => 'sedang',
            'status'             => 'selesai',
            'is_anonymous'       => false,
            'assigned_to'        => 3,
            'rating'             => 5,
            'ulasan'             => 'Penanganan sangat cepat dan ramah, Wi-Fi langsung lancar kembali. Terima kasih IT Helpdesk!',
            'rated_at'           => $now->copy()->subHours(10),
            'first_responded_at' => $now->copy()->subDays(1)->addHour(),
            'completed_at'       => $now->copy()->subHours(12),
            'closed_at'          => null,
            'created_at'         => $now->copy()->subDays(1),
            'updated_at'         => $now->copy()->subHours(10),
        ]);

        RequestLog::create([
            'request_id'     => $ticket2->id,
            'user_id'        => 9,
            'action'         => 'dibuat',
            'old_status'     => null,
            'new_status'     => 'diajukan',
            'target_user_id' => null,
            'pesan'          => 'Tiket aduan Wi-Fi dibuat.',
            'is_internal'    => false,
            'created_at'     => $now->copy()->subDays(1),
        ]);

        RequestLog::create([
            'request_id'     => $ticket2->id,
            'user_id'        => 3,
            'action'         => 'diselesaikan',
            'old_status'     => 'diproses',
            'new_status'     => 'selesai',
            'target_user_id' => null,
            'pesan'          => 'Access Point lantai 2 telah direstart dan sertifikat keamanan radius server diperbarui.',
            'is_internal'    => false,
            'created_at'     => $now->copy()->subHours(12),
        ]);

        // 4. Tiket Sampel 3: Laporan Anonim Kejadian Anomali (Status: diproses, is_anonymous = true)
        ComplaintTicket::updateOrCreate(['id' => 3], [
            'id'                 => 3,
            'kode_tiket'         => 'TKT-20261027-ANM1',
            'user_id'            => 8,
            'service_id'         => 21,
            'location_id'        => 1,
            'detail_lokasi'      => 'Pintu darurat tangga darurat gedung Tokong Nanas',
            'judul'              => 'Pintu Darurat Gedung Terkunci Otomatis dari Luar Secara Janggal',
            'deskripsi'          => 'Pintu akses tangga darurat mengeluarkan suara dengung magnetik keras dan terkunci rapat secara misterius di malam hari.',
            'prioritas'          => 'tinggi',
            'status'             => 'diproses',
            'is_anonymous'       => true,
            'assigned_to'        => 7,
            'rating'             => null,
            'ulasan'             => null,
            'first_responded_at' => $now->copy()->subHours(1),
            'completed_at'       => null,
            'closed_at'          => null,
            'created_at'         => $now->copy()->subHours(2),
            'updated_at'         => $now->copy()->subHours(1),
        ]);
    }
}
