<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AiClassification;
use App\Models\Category;
use App\Models\ComplaintTicket;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class TicketAdvancedWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, LocationSeeder::class, ServiceSeeder::class]);
    }

    public function test_officer_can_transfer_ticket_to_another_division_resetting_assignment_and_notifying_parties(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $itCategory = Category::where('kode', 'IT')->firstOrFail();
        $fasCategory = Category::where('kode', 'FAS')->firstOrFail();
        $kbrCategory = Category::where('kode', 'KBR')->firstOrFail();

        $staffIt = User::factory()->staff($itCategory->id)->create();
        $staffFas = User::factory()->staff($fasCategory->id)->create();
        $staffKbr = User::factory()->staff($kbrCategory->id)->create();

        $itService = Service::where('category_id', $itCategory->id)->firstOrFail();
        $fasService = Service::where('category_id', $fasCategory->id)->firstOrFail();

        $ticket = ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261126-TRF1',
            'user_id'       => $student->id,
            'service_id'    => $itService->id,
            'detail_lokasi' => 'Gedung A Lantai 2',
            'judul'         => 'Stopkontak dan kabel LAN rusak',
            'deskripsi'     => 'Kabel listrik dan stopkontak di dekat meja dosen konslet.',
            'prioritas'     => 'tinggi',
            'status'        => 'diproses',
            'assigned_to'   => $staffIt->id,
            'is_anonymous'  => false,
        ]);

        // Petugas divisi lain ditolak 403
        $this->actingAs($staffKbr)
            ->post(route('petugas.pengaduan.transfer', $ticket->kode_tiket), [
                'service_id' => $fasService->id,
                'alasan'     => 'Mencoba mengalihkan tiket divisi lain.',
            ])
            ->assertForbidden();

        // Petugas IT mengalihkan tiket ke layanan FAS
        $this->actingAs($staffIt)
            ->post(route('petugas.pengaduan.transfer', $ticket->kode_tiket), [
                'service_id' => $fasService->id,
                'alasan'     => 'Kendala berasal dari instalasi listrik gedung (divisi Fasilitas).',
            ])
            ->assertRedirect(route('petugas.pengaduan.index'));

        $ticket->refresh();
        $this->assertSame($fasService->id, $ticket->service_id);
        $this->assertNull($ticket->assigned_to);
        $this->assertNotNull($ticket->first_responded_at);

        $this->assertDatabaseHas('request_logs', [
            'request_id'  => $ticket->id,
            'user_id'     => $staffIt->id,
            'action'      => 'dialihkan',
            'is_internal' => false,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id'    => $student->id,
            'request_id' => $ticket->id,
            'tipe'       => 'status',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id'    => $staffFas->id,
            'request_id' => $ticket->id,
            'tipe'       => 'penugasan',
        ]);

        // Tiket berstatus ditutup/ditolak tidak boleh dialihkan
        $closedTicket = ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261126-TRF2',
            'user_id'       => $student->id,
            'service_id'    => $fasService->id,
            'detail_lokasi' => 'Gedung B',
            'judul'         => 'Tiket sudah ditutup',
            'deskripsi'     => 'Penanganan telah selesai dan ditutup.',
            'prioritas'     => 'rendah',
            'status'        => 'ditutup',
            'is_anonymous'  => false,
        ]);

        $this->actingAs($staffFas)
            ->postJson(route('petugas.pengaduan.transfer', $closedTicket->kode_tiket), [
                'service_id' => $itService->id,
                'alasan'     => 'Mencoba alihkan tiket yang sudah ditutup.',
            ])
            ->assertStatus(422);
    }

    public function test_officer_can_confirm_or_correct_ai_classification_and_cross_division_is_forbidden(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $itCategory = Category::where('kode', 'IT')->firstOrFail();
        $fasCategory = Category::where('kode', 'FAS')->firstOrFail();
        $staffIt = User::factory()->staff($itCategory->id)->create();
        $staffFas = User::factory()->staff($fasCategory->id)->create();

        $itService = Service::where('category_id', $itCategory->id)->firstOrFail();
        $fasService = Service::where('category_id', $fasCategory->id)->firstOrFail();

        $ticket = ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261126-AIR1',
            'user_id'       => $student->id,
            'service_id'    => $itService->id,
            'detail_lokasi' => 'Gedung C',
            'judul'         => 'Proyektor atau koneksi HDMI bermasalah',
            'deskripsi'     => 'Tampilan tidak muncul ke layar kelas.',
            'prioritas'     => 'sedang',
            'status'        => 'diajukan',
            'is_anonymous'  => false,
        ]);

        AiClassification::create([
            'request_id'            => $ticket->id,
            'model_name'            => 'indobert-telkomplain-v1-mock',
            'predicted_category_id' => $itCategory->id,
            'predicted_service_id'  => $itService->id,
            'predicted_priority'    => 'sedang',
            'confidence'            => 0.875,
            'review_status'         => 'menunggu',
        ]);

        // Petugas divisi lain ditolak 403
        $this->actingAs($staffFas)
            ->patchJson(route('petugas.pengaduan.ai-review', $ticket->kode_tiket), [
                'review_status' => 'sesuai',
            ])
            ->assertForbidden();

        // Petugas IT menyetujui rekomendasi AI ('sesuai')
        $this->actingAs($staffIt)
            ->patchJson(route('petugas.pengaduan.ai-review', $ticket->kode_tiket), [
                'review_status' => 'sesuai',
            ])
            ->assertOk()
            ->assertJsonPath('data.review_status', 'sesuai')
            ->assertJsonPath('data.reviewed_by', $staffIt->id);

        // Log internal klasifikasi_ai tercatat dan tidak terlihat oleh mahasiswa
        $this->assertDatabaseHas('request_logs', [
            'request_id'  => $ticket->id,
            'user_id'     => $staffIt->id,
            'action'      => 'klasifikasi_ai',
            'is_internal' => true,
        ]);

        // Koreksi dengan layanan yang tidak cocok dengan kategori ditolak 422
        $this->actingAs($staffIt)
            ->patchJson(route('petugas.pengaduan.ai-review', $ticket->kode_tiket), [
                'review_status'         => 'dikoreksi',
                'predicted_category_id' => $fasCategory->id,
                'predicted_service_id'  => $itService->id,
                'predicted_priority'    => 'tinggi',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('predicted_service_id');

        // Koreksi valid oleh petugas IT
        $this->actingAs($staffIt)
            ->patchJson(route('petugas.pengaduan.ai-review', $ticket->kode_tiket), [
                'review_status'         => 'dikoreksi',
                'predicted_category_id' => $fasCategory->id,
                'predicted_service_id'  => $fasService->id,
                'predicted_priority'    => 'tinggi',
            ])
            ->assertOk()
            ->assertJsonPath('data.review_status', 'dikoreksi')
            ->assertJsonPath('data.predicted_category_id', $fasCategory->id)
            ->assertJsonPath('data.predicted_service_id', $fasService->id)
            ->assertJsonPath('data.predicted_priority', 'tinggi');

        // Tiket tanpa data AI mengembalikan 422
        $ticketWithoutAi = ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261126-AIR2',
            'user_id'       => $student->id,
            'service_id'    => $itService->id,
            'detail_lokasi' => 'Gedung D',
            'judul'         => 'Tiket tanpa AI',
            'deskripsi'     => 'Tiket dibuat saat AI offline.',
            'prioritas'     => 'sedang',
            'status'        => 'diajukan',
            'is_anonymous'  => false,
        ]);

        $this->actingAs($staffIt)
            ->patchJson(route('petugas.pengaduan.ai-review', $ticketWithoutAi->kode_tiket), [
                'review_status' => 'sesuai',
            ])
            ->assertStatus(422);
    }

    public function test_student_owner_can_comment_on_active_ticket_and_assigned_staff_is_notified(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $otherStudent = User::factory()->create(['role' => 'user']);
        $admin = User::factory()->superAdmin()->create();
        $staffIt = User::factory()->staff(2)->create();
        $itService = Service::where('category_id', 2)->firstOrFail();

        $activeTicket = ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261126-CMT1',
            'user_id'       => $owner->id,
            'service_id'    => $itService->id,
            'detail_lokasi' => 'Gedung B Lantai 4',
            'judul'         => 'Koneksi LMS lambat',
            'deskripsi'     => 'Halaman kuis sering timeout saat jam kuliah.',
            'prioritas'     => 'sedang',
            'status'        => 'diproses',
            'assigned_to'   => $staffIt->id,
            'is_anonymous'  => false,
        ]);

        // Mahasiswa lain dan Super Admin dilarang mengirim komentar di portal mahasiswa
        $this->actingAs($otherStudent)
            ->post(route('pengaduan.comment', $activeTicket->kode_tiket), ['pesan' => 'Ikut komentar.'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('pengaduan.comment', $activeTicket->kode_tiket), ['pesan' => 'Komentar admin.'])
            ->assertForbidden();

        // Pemilik mengirim komentar via JSON
        $this->actingAs($owner)
            ->postJson(route('pengaduan.comment', $activeTicket->kode_tiket), [
                'pesan' => 'Kendala masih muncul di ruang 402 siang ini.',
            ])
            ->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.action', 'komentar_pemohon')
            ->assertJsonPath('data.is_internal', false);

        $this->assertDatabaseHas('request_logs', [
            'request_id'  => $activeTicket->id,
            'user_id'     => $owner->id,
            'action'      => 'komentar_pemohon',
            'is_internal' => false,
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id'    => $staffIt->id,
            'request_id' => $activeTicket->id,
            'tipe'       => 'tanggapan',
        ]);

        // Tidak boleh berkomentar pada tiket yang sudah selesai/ditutup/ditolak
        foreach (['selesai', 'ditutup', 'ditolak'] as $index => $status) {
            $inactiveTicket = ComplaintTicket::create([
                'kode_tiket'    => "TKT-20261126-CMX{$index}",
                'user_id'       => $owner->id,
                'service_id'    => $itService->id,
                'detail_lokasi' => 'Gedung B',
                'judul'         => "Tiket {$status}",
                'deskripsi'     => 'Tiket sudah tidak aktif.',
                'prioritas'     => 'rendah',
                'status'        => $status,
                'is_anonymous'  => false,
            ]);

            $this->actingAs($owner)
                ->post(route('pengaduan.comment', $inactiveTicket->kode_tiket), [
                    'pesan' => 'Komentar tambahan.',
                ])
                ->assertForbidden();
        }
    }

    public function test_officer_can_reopen_and_permanently_close_completed_ticket(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $staffIt = User::factory()->staff(2)->create();
        $itService = Service::where('category_id', 2)->firstOrFail();

        $ticket = ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261126-CLS1',
            'user_id'       => $student->id,
            'service_id'    => $itService->id,
            'detail_lokasi' => 'Gedung A',
            'judul'         => 'Router lab bermasalah',
            'deskripsi'     => 'Koneksi putus nyambung.',
            'prioritas'     => 'sedang',
            'status'        => 'selesai',
            'completed_at'  => now()->subHour(),
            'is_anonymous'  => false,
        ]);

        // 1. Reopen oleh petugas: selesai -> diproses
        $this->actingAs($staffIt)
            ->put(route('petugas.pengaduan.update', $ticket->kode_tiket), [
                'status'    => 'diproses',
                'tanggapan' => 'Tiket dibuka kembali untuk pengecekan ulang.',
            ])
            ->assertRedirect(route('petugas.pengaduan.show', $ticket->kode_tiket));

        $ticket->refresh();
        $this->assertSame('diproses', $ticket->status);
        $this->assertNull($ticket->completed_at);
        $this->assertDatabaseHas('request_logs', [
            'request_id' => $ticket->id,
            'action'     => 'dibuka_kembali',
            'old_status' => 'selesai',
            'new_status' => 'diproses',
        ]);

        // 2. Selesaikan kembali: diproses -> selesai -> ditutup
        $this->actingAs($staffIt)
            ->put(route('petugas.pengaduan.update', $ticket->kode_tiket), [
                'status'    => 'selesai',
                'tanggapan' => 'Router sudah diganti unit baru.',
            ])
            ->assertRedirect();

        $this->actingAs($staffIt)
            ->put(route('petugas.pengaduan.update', $ticket->kode_tiket), [
                'status'    => 'ditutup',
                'tanggapan' => 'Penanganan dikonfirmasi tuntas dan tiket ditutup.',
            ])
            ->assertRedirect();

        $ticket->refresh();
        $this->assertSame('ditutup', $ticket->status);
        $this->assertNotNull($ticket->closed_at);
        $this->assertDatabaseHas('request_logs', [
            'request_id' => $ticket->id,
            'action'     => 'ditutup',
            'new_status' => 'ditutup',
        ]);

        // 3. Tiket yang sudah ditutup tidak dapat dibuka kembali
        $this->actingAs($staffIt)
            ->put(route('petugas.pengaduan.update', $ticket->kode_tiket), [
                'status'    => 'diproses',
                'tanggapan' => 'Mencoba buka tiket yang sudah ditutup.',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame('ditutup', $ticket->fresh()->status);
    }
}
