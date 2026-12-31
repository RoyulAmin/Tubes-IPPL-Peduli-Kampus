<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ComplaintTicket;
use App\Models\RequestLog;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RbacAndPrivacyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, ServiceSeeder::class]);
    }

    public function test_student_cannot_access_officer_portal_or_other_student_ticket(): void
    {
        $studentA = User::factory()->create(['role' => 'user']);
        $studentB = User::factory()->create(['role' => 'user']);
        $itService = Service::where('category_id', 2)->firstOrFail();

        $ticketB = ComplaintTicket::create([
            'kode_tiket'   => 'TKT-20261118-BBB1',
            'user_id'      => $studentB->id,
            'service_id'   => $itService->id,
            'detail_lokasi'=> 'Gedung A',
            'judul'        => 'Wi-Fi ruang kelas lambat',
            'deskripsi'    => 'Koneksi internet tidak bisa dipakai untuk kuliah.',
            'prioritas'    => 'sedang',
            'status'       => 'diajukan',
            'is_anonymous' => true,
        ]);

        $this->actingAs($studentA)
            ->get(route('petugas.pengaduan.index'))
            ->assertStatus(403);

        $this->actingAs($studentA)
            ->get(route('pengaduan.show', $ticketB->kode_tiket))
            ->assertStatus(403);
    }

    public function test_staff_is_partitioned_by_category_id(): void
    {
        $staffIt = User::factory()->staff(2)->create();
        $student = User::factory()->create(['role' => 'user']);

        $fasService = Service::where('category_id', 1)->firstOrFail();
        $itService = Service::where('category_id', 2)->firstOrFail();

        $fasTicket = ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261118-FAS1',
            'user_id'       => $student->id,
            'service_id'    => $fasService->id,
            'detail_lokasi' => 'Gedung B',
            'judul'         => 'AC ruang 201 bocor',
            'deskripsi'     => 'Air menetes dari unit AC bagian depan kelas.',
            'prioritas'     => 'tinggi',
            'status'        => 'diajukan',
            'is_anonymous'  => false,
        ]);

        $itTicket = ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261118-IT01',
            'user_id'       => $student->id,
            'service_id'    => $itService->id,
            'detail_lokasi' => 'Gedung C',
            'judul'         => 'Wi-Fi lantai 2 mati',
            'deskripsi'     => 'SSID TelU-Secure tidak muncul di lantai 2.',
            'prioritas'     => 'sedang',
            'status'        => 'diajukan',
            'is_anonymous'  => false,
        ]);

        // Antrean hanya menampilkan tiket divisi IT (bukan FAS)
        $this->actingAs($staffIt)
            ->get(route('petugas.pengaduan.index'))
            ->assertStatus(200)
            ->assertSee($itTicket->kode_tiket)
            ->assertDontSee($fasTicket->kode_tiket);

        // Staf IT diizinkan melihat detail tiket IT, ditolak 403 untuk tiket FAS
        $this->actingAs($staffIt)
            ->get(route('petugas.pengaduan.show', $itTicket->kode_tiket))
            ->assertStatus(200);

        $this->actingAs($staffIt)
            ->get(route('petugas.pengaduan.show', $fasTicket->kode_tiket))
            ->assertStatus(403);

        // Staf IT ditolak 403 saat mencoba mengubah status tiket divisi FAS
        $this->actingAs($staffIt)
            ->put(route('petugas.pengaduan.update', $fasTicket->kode_tiket), [
                'status'    => 'diproses',
                'tanggapan' => 'Mencoba update tiket lintas divisi.',
            ])
            ->assertStatus(403);
    }

    public function test_superadmin_can_access_all_departments_but_cannot_create_student_ticket(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $student = User::factory()->create(['role' => 'user']);
        $fasService = Service::where('category_id', 1)->firstOrFail();

        $fasTicket = ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261118-ADM1',
            'user_id'       => $student->id,
            'service_id'    => $fasService->id,
            'detail_lokasi' => 'Gedung A',
            'judul'         => 'Kursi patah di ruang 101',
            'deskripsi'     => 'Ada dua kursi kuliah yang patah sandarannya.',
            'prioritas'     => 'rendah',
            'status'        => 'diajukan',
            'is_anonymous'  => false,
        ]);

        $this->actingAs($admin)
            ->get(route('petugas.pengaduan.show', $fasTicket->kode_tiket))
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get(route('pengaduan.create'))
            ->assertStatus(403);
    }

    public function test_internal_notes_are_hidden_from_student_and_visible_to_department_staff(): void
    {
        $student = User::factory()->create([
            'nama' => 'Budi Santoso',
            'role' => 'user',
        ]);
        $staffIt = User::factory()->staff(2)->create();
        $itService = Service::where('category_id', 2)->firstOrFail();

        $ticket = ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261118-PRV1',
            'user_id'       => $student->id,
            'service_id'    => $itService->id,
            'detail_lokasi' => 'Open Library',
            'judul'         => 'Router lantai 2 bermasalah',
            'deskripsi'     => 'Koneksi sering putus setiap lima menit sekali.',
            'prioritas'     => 'tinggi',
            'status'        => 'diproses',
            'is_anonymous'  => true,
        ]);

        RequestLog::catat(
            requestId: $ticket->id,
            userId: $staffIt->id,
            action: 'tanggapan_petugas',
            pesan: 'Tim sedang mengecek perangkat router.',
            oldStatus: 'diajukan',
            newStatus: 'diproses',
            isInternal: false,
        );

        RequestLog::catat(
            requestId: $ticket->id,
            userId: $staffIt->id,
            action: 'catatan_internal',
            pesan: 'RAHASIA_TEKNISI: Kabel UTP lantai 2 perlu diganti.',
            oldStatus: 'diproses',
            newStatus: 'diproses',
            isInternal: true,
        );

        // Mahasiswa melihat tanggapan publik, TIDAK boleh melihat catatan internal
        $this->actingAs($student)
            ->get(route('pengaduan.show', $ticket->kode_tiket))
            ->assertStatus(200)
            ->assertSee('Tim sedang mengecek perangkat router.')
            ->assertDontSee('RAHASIA_TEKNISI: Kabel UTP lantai 2 perlu diganti.');

        // JSON response untuk mahasiswa juga tidak boleh memuat catatan internal
        $this->actingAs($student)
            ->getJson(route('tickets.show', $ticket->id))
            ->assertStatus(200)
            ->assertDontSee('RAHASIA_TEKNISI');

        // Petugas divisi terkait boleh melihat catatan internal dan identitas pelapor
        $this->actingAs($staffIt)
            ->get(route('petugas.pengaduan.show', $ticket->kode_tiket))
            ->assertStatus(200)
            ->assertSee('Budi Santoso')
            ->assertSee('Identitas dirahasiakan')
            ->assertSee('RAHASIA_TEKNISI: Kabel UTP lantai 2 perlu diganti.');
    }
}
