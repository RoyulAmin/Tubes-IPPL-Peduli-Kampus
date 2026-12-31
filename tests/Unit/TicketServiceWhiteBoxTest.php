<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Category;
use App\Models\ComplaintTicket;
use App\Models\Notification;
use App\Models\RequestLog;
use App\Models\Service;
use App\Models\User;
use App\Services\TicketService;
use Carbon\Carbon;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Pengujian White Box Basis Path (P1-P10) untuk TicketService::perbaruiPenanganan (K-08).
 */
final class TicketServiceWhiteBoxTest extends TestCase
{
    use RefreshDatabase;

    private TicketService $ticketService;
    private User $student;
    private User $staff;
    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, ServiceSeeder::class]);

        $this->ticketService = app(TicketService::class);
        $category = Category::where('kode', 'FAS')->firstOrFail();
        $this->service = Service::where('category_id', $category->id)->firstOrFail();
        $this->student = User::factory()->create(['role' => 'user']);
        $this->staff = User::factory()->staff($category->id)->create();
    }

    private function makeTicket(array $overrides = []): ComplaintTicket
    {
        return ComplaintTicket::create(array_merge([
            'kode_tiket'         => ComplaintTicket::generateKodeTiket(),
            'user_id'            => $this->student->id,
            'service_id'         => $this->service->id,
            'judul'              => 'AC Ruang 302 Bermasalah',
            'deskripsi'          => 'Air menetes dari unit AC bagian depan kelas.',
            'prioritas'          => 'sedang',
            'status'             => 'diproses',
            'is_anonymous'       => false,
            'assigned_to'        => $this->staff->id,
            'first_responded_at' => Carbon::now()->subHour(),
        ], $overrides));
    }

    public function test_p1_illegal_transition_throws_validation_exception(): void
    {
        $ticket = $this->makeTicket([
            'status'             => 'diajukan',
            'assigned_to'        => null,
            'first_responded_at' => null,
        ]);

        try {
            $this->ticketService->perbaruiPenanganan($ticket, $this->staff, [
                'status'    => 'selesai',
                'tanggapan' => 'Langsung diselesaikan.',
            ]);
            $this->fail('ValidationException harus dilempar untuk transisi ilegal.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('status', $e->errors());
        }

        $this->assertSame('diajukan', $ticket->fresh()->status);
    }

    public function test_p2_same_status_response_only_logs_and_notifies_tanggapan(): void
    {
        $respondedAt = Carbon::now()->subHours(2)->startOfSecond();
        $ticket = $this->makeTicket([
            'status'             => 'diproses',
            'assigned_to'        => $this->staff->id,
            'first_responded_at' => $respondedAt,
        ]);

        $updated = $this->ticketService->perbaruiPenanganan($ticket, $this->staff, [
            'status'    => 'diproses',
            'tanggapan' => 'Teknisi sedang memeriksa komponen indoor.',
        ]);

        $this->assertSame('diproses', $updated->status);
        $this->assertTrue($respondedAt->equalTo($updated->first_responded_at));
        $this->assertDatabaseHas('request_logs', [
            'request_id'  => $ticket->id,
            'action'      => 'tanggapan_petugas',
            'is_internal' => false,
        ]);
        $this->assertDatabaseHas('notifications', [
            'request_id' => $ticket->id,
            'user_id'    => $this->student->id,
            'tipe'       => 'tanggapan',
        ]);
    }

    public function test_p3_assigns_staff_when_assigned_to_is_null(): void
    {
        $ticket = $this->makeTicket([
            'status'             => 'diproses',
            'assigned_to'        => null,
            'first_responded_at' => Carbon::now()->subMinutes(30),
        ]);

        $updated = $this->ticketService->perbaruiPenanganan($ticket, $this->staff, [
            'status'    => 'diproses',
            'tanggapan' => 'Tiket diambil alih untuk ditangani.',
        ]);

        $this->assertSame($this->staff->id, $updated->assigned_to);
    }

    public function test_p4_sets_first_responded_at_when_null(): void
    {
        $ticket = $this->makeTicket([
            'status'             => 'diproses',
            'assigned_to'        => $this->staff->id,
            'first_responded_at' => null,
        ]);

        $updated = $this->ticketService->perbaruiPenanganan($ticket, $this->staff, [
            'status'    => 'diproses',
            'tanggapan' => 'Respon awal petugas dicatat.',
        ]);

        $this->assertNotNull($updated->first_responded_at);
    }

    public function test_p5_updates_priority_when_provided(): void
    {
        $ticket = $this->makeTicket([
            'status'    => 'diproses',
            'prioritas' => 'sedang',
        ]);

        $updated = $this->ticketService->perbaruiPenanganan($ticket, $this->staff, [
            'status'    => 'diproses',
            'prioritas' => 'tinggi',
            'tanggapan' => 'Prioritas dinaikkan karena kebocoran meluas.',
        ]);

        $this->assertSame('tinggi', $updated->prioritas);
    }

    public function test_p6_transition_diproses_to_selesai_sets_completed_at(): void
    {
        $ticket = $this->makeTicket(['status' => 'diproses']);

        $updated = $this->ticketService->perbaruiPenanganan($ticket, $this->staff, [
            'status'    => 'selesai',
            'tanggapan' => 'Perbaikan selesai dilakukan.',
        ]);

        $this->assertSame('selesai', $updated->status);
        $this->assertNotNull($updated->completed_at);
        $this->assertDatabaseHas('request_logs', [
            'request_id' => $ticket->id,
            'action'     => 'diselesaikan',
        ]);
        $this->assertDatabaseHas('notifications', [
            'request_id' => $ticket->id,
            'tipe'       => 'status',
        ]);
    }

    public function test_p7_reopen_selesai_to_diproses_clears_completed_at(): void
    {
        $ticket = $this->makeTicket([
            'status'       => 'selesai',
            'completed_at' => Carbon::now()->subHour(),
        ]);

        $updated = $this->ticketService->perbaruiPenanganan($ticket, $this->staff, [
            'status'    => 'diproses',
            'tanggapan' => 'Tiket dibuka kembali untuk pengecekan ulang.',
        ]);

        $this->assertSame('diproses', $updated->status);
        $this->assertNull($updated->completed_at);
        $this->assertDatabaseHas('request_logs', [
            'request_id' => $ticket->id,
            'action'     => 'dibuka_kembali',
        ]);
    }

    public function test_p8_close_selesai_to_ditutup_sets_closed_at(): void
    {
        $ticket = $this->makeTicket([
            'status'       => 'selesai',
            'completed_at' => Carbon::now()->subHour(),
        ]);

        $updated = $this->ticketService->perbaruiPenanganan($ticket, $this->staff, [
            'status'    => 'ditutup',
            'tanggapan' => 'Penanganan dinyatakan tuntas dan ditutup permanen.',
        ]);

        $this->assertSame('ditutup', $updated->status);
        $this->assertNotNull($updated->closed_at);
        $this->assertDatabaseHas('request_logs', [
            'request_id' => $ticket->id,
            'action'     => 'ditutup',
        ]);
    }

    public function test_p9_stores_internal_note_when_catatan_internal_provided(): void
    {
        $ticket = $this->makeTicket(['status' => 'diproses']);

        $this->ticketService->perbaruiPenanganan($ticket, $this->staff, [
            'status'           => 'diproses',
            'tanggapan'        => 'Pengecekan berjalan.',
            'catatan_internal' => 'Kompresor perlu penggantian minggu depan.',
        ]);

        $this->assertDatabaseHas('request_logs', [
            'request_id'  => $ticket->id,
            'action'      => 'catatan_internal',
            'is_internal' => true,
            'pesan'       => 'Kompresor perlu penggantian minggu depan.',
        ]);
    }

    public function test_p10_transition_diajukan_to_diverifikasi_logs_and_notifies_status(): void
    {
        $ticket = $this->makeTicket([
            'status' => 'diajukan',
        ]);

        $updated = $this->ticketService->perbaruiPenanganan($ticket, $this->staff, [
            'status'    => 'diverifikasi',
            'tanggapan' => 'Laporan telah diverifikasi oleh tim fasilitas.',
        ]);

        $this->assertSame('diverifikasi', $updated->status);
        $this->assertDatabaseHas('request_logs', [
            'request_id' => $ticket->id,
            'action'     => 'diverifikasi',
            'old_status' => 'diajukan',
            'new_status' => 'diverifikasi',
        ]);
        $this->assertSame(1, Notification::where('request_id', $ticket->id)->where('tipe', 'status')->count());
        $this->assertSame(1, RequestLog::where('request_id', $ticket->id)->count());
    }
}
