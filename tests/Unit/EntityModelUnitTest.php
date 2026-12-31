<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\AiClassification;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\ComplaintTicket;
use App\Models\Location;
use App\Models\Notification;
use App\Models\RequestLog;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian Unit Kelas Entitas Domain (K-11 s.d. K-19).
 */
final class EntityModelUnitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, ServiceSeeder::class]);
    }

    public function test_complaint_ticket_beri_rating_and_kode_tiket(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $service = Service::firstOrFail();

        $ticket = ComplaintTicket::create([
            'kode_tiket' => ComplaintTicket::generateKodeTiket(),
            'user_id'    => $student->id,
            'service_id' => $service->id,
            'judul'      => 'Uji Entitas Tiket',
            'deskripsi'  => 'Menguji method beriRating pada model ComplaintTicket.',
            'prioritas'  => 'sedang',
            'status'     => 'selesai',
        ]);

        $this->assertMatchesRegularExpression('/^TKT-\d{8}-[A-Z0-9]{4}$/', $ticket->kode_tiket);

        $saved = $ticket->beriRating(5, 'Sangat baik');
        $this->assertTrue($saved);
        $this->assertSame(5, $ticket->fresh()->rating);
        $this->assertSame('Sangat baik', $ticket->fresh()->ulasan);
        $this->assertNotNull($ticket->fresh()->rated_at);
    }

    public function test_request_log_catat_and_scope_publik(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $service = Service::firstOrFail();

        $ticket = ComplaintTicket::create([
            'kode_tiket' => ComplaintTicket::generateKodeTiket(),
            'user_id'    => $student->id,
            'service_id' => $service->id,
            'judul'      => 'Uji Entitas Log',
            'deskripsi'  => 'Menguji pemisahan log publik dan catatan internal.',
            'prioritas'  => 'sedang',
            'status'     => 'diproses',
        ]);

        RequestLog::catat($ticket->id, $student->id, 'dibuat', 'Log publik', null, 'diajukan', null, false);
        RequestLog::catat($ticket->id, $student->id, 'catatan_internal', 'Log rahasia', 'diproses', 'diproses', null, true);

        $publik = RequestLog::where('request_id', $ticket->id)->publik()->get();
        $this->assertCount(1, $publik);
        $this->assertFalse($publik->first()->is_internal);
    }

    public function test_ai_classification_review_and_koreksi(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $staff = User::factory()->staff(1)->create();
        $fasCategory = Category::where('kode', 'FAS')->firstOrFail();
        $itCategory = Category::where('kode', 'IT')->firstOrFail();
        $fasService = Service::where('category_id', $fasCategory->id)->firstOrFail();
        $itService = Service::where('category_id', $itCategory->id)->firstOrFail();

        $ticket = ComplaintTicket::create([
            'kode_tiket' => ComplaintTicket::generateKodeTiket(),
            'user_id'    => $student->id,
            'service_id' => $fasService->id,
            'judul'      => 'Uji Entitas AI',
            'deskripsi'  => 'Menguji method review dan koreksi pada AiClassification.',
            'prioritas'  => 'sedang',
            'status'     => 'diajukan',
        ]);

        $ai = AiClassification::create([
            'request_id'            => $ticket->id,
            'model_name'            => 'indobert-telkomplain-v1-mock',
            'predicted_category_id' => $fasCategory->id,
            'predicted_service_id'  => $fasService->id,
            'predicted_priority'    => 'sedang',
            'confidence'            => 0.89,
            'review_status'         => 'menunggu',
            'created_at'            => Carbon::now(),
        ]);

        $ai->review('sesuai', $staff->id);
        $this->assertSame('sesuai', $ai->fresh()->review_status);
        $this->assertSame($staff->id, $ai->fresh()->reviewed_by);

        $ai->koreksi($itCategory->id, 'tinggi', $staff->id, $itService->id);
        $this->assertSame('dikoreksi', $ai->fresh()->review_status);
        $this->assertSame($itCategory->id, $ai->fresh()->predicted_category_id);
        $this->assertSame('tinggi', $ai->fresh()->predicted_priority);
    }

    public function test_notification_kirim_and_tandai_dibaca(): void
    {
        $student = User::factory()->create(['role' => 'user']);

        $notif = Notification::kirim($student->id, 'sistem', 'Notif Uji', 'Pesan uji entitas.');
        $this->assertSame(1, Notification::hitungBelumDibaca($student->id));

        $notif->tandaiDibaca();
        $this->assertTrue($notif->fresh()->is_read);
        $this->assertNotNull($notif->fresh()->read_at);
        $this->assertSame(0, Notification::hitungBelumDibaca($student->id));
    }

    public function test_user_role_helpers_and_location_accessor(): void
    {
        $student = User::factory()->make(['role' => 'user']);
        $staff = User::factory()->make(['role' => 'petugas']);
        $admin = User::factory()->make(['role' => 'superadmin']);

        $this->assertTrue($student->isStudent());
        $this->assertFalse($student->isStaff());
        $this->assertTrue($staff->isStaff());
        $this->assertFalse($admin->isStaff());
        $this->assertTrue($admin->isSuperAdmin());

        $locationPartial = new Location([
            'gedung'  => 'Gedung Kuliah Umum',
            'lantai'  => null,
            'ruangan' => 'R. 201',
        ]);
        $this->assertSame('Gedung Kuliah Umum - R. 201', $locationPartial->nama_lengkap);

        $locationFull = new Location([
            'gedung'  => 'Gedung TULT',
            'lantai'  => '3',
            'ruangan' => 'Lab Jaringan',
        ]);
        $this->assertSame('Gedung TULT - Lantai 3 - Lab Jaringan', $locationFull->nama_lengkap);

        $this->assertGreaterThan(0, Category::aktif()->count());
        $this->assertSame(0, Announcement::aktif()->count());
    }
}
