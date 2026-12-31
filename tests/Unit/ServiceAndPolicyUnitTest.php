<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\AiClassification;
use App\Models\Category;
use App\Models\ComplaintTicket;
use App\Models\Notification;
use App\Models\Service;
use App\Models\User;
use App\Policies\ComplaintTicketPolicy;
use App\Services\AnalyticsService;
use App\Services\AnnouncementService;
use App\Services\TicketService;
use Carbon\Carbon;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ServiceAndPolicyUnitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, ServiceSeeder::class]);
    }

    public function test_ticket_service_buat_tiket_duplicate_and_failsafe(): void
    {
        Storage::fake('public');
        config(['services.indobert.mock' => true]);

        $student = User::factory()->create(['role' => 'user']);
        $itCategory = Category::where('kode', 'IT')->firstOrFail();
        $itService = Service::where('category_id', $itCategory->id)->firstOrFail();
        $service = app(TicketService::class);

        $ticket = $service->buatTiket($student, [
            'service_id'   => $itService->id,
            'judul'        => 'Wifi Gedung A Mati Total',
            'deskripsi'    => 'Tidak bisa akses internet di lantai 2 sejak pagi.',
            'is_anonymous' => false,
        ], [
            UploadedFile::fake()->image('bukti.png', 300, 300),
        ]);

        $this->assertSame('diajukan', $ticket->status);
        $this->assertCount(1, $ticket->attachments);
        $this->assertNotNull($ticket->aiClassification);

        // Duplikat dalam 30 detik harus ditolak
        $this->expectException(ValidationException::class);
        $service->buatTiket($student, [
            'service_id' => $itService->id,
            'judul'      => 'Wifi Gedung A Mati Total',
            'deskripsi'  => 'Percobaan pengiriman ganda.',
        ]);
    }

    public function test_ticket_service_buat_tiket_succeeds_when_ai_returns_null(): void
    {
        config([
            'services.indobert.mock' => false,
            'services.indobert.url'  => 'http://127.0.0.1:8001/api/v1/predict',
        ]);
        Http::fake(['*' => Http::response([], 500)]);

        $student = User::factory()->create(['role' => 'user']);
        $fasCategory = Category::where('kode', 'FAS')->firstOrFail();
        $fasService = Service::where('category_id', $fasCategory->id)->firstOrFail();

        $ticket = app(TicketService::class)->buatTiket($student, [
            'service_id' => $fasService->id,
            'judul'      => 'Lampu Kelas Redup',
            'deskripsi'  => 'Dua buah lampu neon kelas berkedip terus menerus.',
        ]);

        $this->assertSame('sedang', $ticket->prioritas);
        $this->assertNull($ticket->aiClassification);
    }

    public function test_ticket_service_transfer_review_comment_and_rating(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $fasCategory = Category::where('kode', 'FAS')->firstOrFail();
        $itCategory = Category::where('kode', 'IT')->firstOrFail();
        $fasService = Service::where('category_id', $fasCategory->id)->firstOrFail();
        $itService = Service::where('category_id', $itCategory->id)->firstOrFail();
        $staffFas = User::factory()->staff($fasCategory->id)->create();
        $staffIt = User::factory()->staff($itCategory->id)->create();

        $ticket = ComplaintTicket::create([
            'kode_tiket'  => ComplaintTicket::generateKodeTiket(),
            'user_id'     => $student->id,
            'service_id'  => $fasService->id,
            'judul'       => 'Proyektor dan jaringan error',
            'deskripsi'   => 'Kabel jaringan dan proyektor ruang kelas tidak menyala.',
            'prioritas'   => 'sedang',
            'status'      => 'diproses',
            'assigned_to' => $staffFas->id,
        ]);

        $ticketService = app(TicketService::class);

        // Komentar mahasiswa memicu notifikasi petugas tertugas
        $log = $ticketService->tambahKomentarMahasiswa($ticket, $student, 'Mohon dicek sebelum jam kuliah siang.');
        $this->assertSame('komentar_pemohon', $log->action);
        $this->assertDatabaseHas('notifications', [
            'user_id'    => $staffFas->id,
            'request_id' => $ticket->id,
        ]);

        // Alihkan ke divisi IT -> reset assigned_to & notifikasi petugas IT
        $transferred = $ticketService->alihkanTiket($ticket, $staffFas, $itService->id, 'Terkait infrastruktur jaringan IT.');
        $this->assertNull($transferred->assigned_to);
        $this->assertSame($itService->id, $transferred->service_id);
        $this->assertDatabaseHas('notifications', [
            'user_id'    => $staffIt->id,
            'request_id' => $ticket->id,
            'tipe'       => 'penugasan',
        ]);

        // Review AI
        AiClassification::create([
            'request_id'            => $transferred->id,
            'model_name'            => 'indobert-telkomplain-v1-mock',
            'predicted_category_id' => $fasCategory->id,
            'predicted_service_id'  => $fasService->id,
            'predicted_priority'    => 'sedang',
            'confidence'            => 0.85,
            'review_status'         => 'menunggu',
            'created_at'            => Carbon::now(),
        ]);
        $reviewed = $ticketService->reviewKlasifikasiAi($transferred, $staffIt, ['review_status' => 'sesuai']);
        $this->assertSame('sesuai', $reviewed->review_status);

        // Selesaikan lalu beri rating
        $ticketService->perbaruiPenanganan($transferred, $staffIt, [
            'status'    => 'selesai',
            'tanggapan' => 'Jaringan sudah diperbaiki.',
        ]);
        $rated = $ticketService->beriRating($transferred->fresh(), $student, 5, 'Respon sangat cepat.');
        $this->assertSame(5, $rated->rating);
        $this->assertNotNull($rated->rated_at);
    }

    public function test_complaint_ticket_policy_enforces_rbac_and_department_partition(): void
    {
        $owner = User::factory()->create(['role' => 'user']);
        $otherStudent = User::factory()->create(['role' => 'user']);
        $fasCategory = Category::where('kode', 'FAS')->firstOrFail();
        $itCategory = Category::where('kode', 'IT')->firstOrFail();
        $fasService = Service::where('category_id', $fasCategory->id)->firstOrFail();
        $staffFas = User::factory()->staff($fasCategory->id)->create();
        $staffIt = User::factory()->staff($itCategory->id)->create();
        $admin = User::factory()->superAdmin()->create();

        $ticket = ComplaintTicket::create([
            'kode_tiket' => ComplaintTicket::generateKodeTiket(),
            'user_id'    => $owner->id,
            'service_id' => $fasService->id,
            'judul'      => 'Kursi patah',
            'deskripsi'  => 'Satu kursi kuliah di baris belakang patah.',
            'prioritas'  => 'rendah',
            'status'     => 'selesai',
        ]);

        $policy = new ComplaintTicketPolicy();

        $this->assertTrue($policy->view($owner, $ticket));
        $this->assertFalse($policy->view($otherStudent, $ticket));
        $this->assertTrue($policy->view($staffFas, $ticket));
        $this->assertFalse($policy->view($staffIt, $ticket));
        $this->assertTrue($policy->updateStatus($staffFas, $ticket));
        $this->assertFalse($policy->updateStatus($staffIt, $ticket));
        $this->assertTrue($policy->rate($owner, $ticket));
        $this->assertFalse($policy->comment($owner, $ticket));
        $this->assertTrue($policy->before($admin, 'updateStatus'));
        $this->assertNull($policy->before($admin, 'create'));
        $this->assertFalse($policy->create($admin));
    }

    public function test_analytics_and_announcement_services(): void
    {
        $analytics = app(AnalyticsService::class);
        $empty = $analytics->getExecutiveSummary('2020-01-01', '2020-01-31');
        $this->assertSame(0, $empty['ringkasan']['total_tiket']);
        $this->assertNull($empty['kinerja_ai']['tingkat_akurasi_persen']);

        $admin = User::factory()->superAdmin()->create();
        $student = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $announcementService = app(AnnouncementService::class);

        $announcementService->create($admin, [
            'judul' => 'Pengumuman Tanpa Broadcast',
            'isi'   => 'Konten uji tanpa notifikasi.',
        ], false);
        $this->assertSame(0, Notification::count());

        $announcementService->create($admin, [
            'judul' => 'Pemeliharaan Sistem',
            'isi'   => 'Sistem akan diperbarui malam ini.',
        ], true);
        $this->assertSame(1, Notification::where('user_id', $student->id)->where('tipe', 'pengumuman')->count());
        $this->assertSame(0, Notification::where('user_id', $admin->id)->count());
    }
}
