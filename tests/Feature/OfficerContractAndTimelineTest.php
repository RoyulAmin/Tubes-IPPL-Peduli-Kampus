<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AiClassification;
use App\Models\Category;
use App\Models\ComplaintTicket;
use App\Models\RequestLog;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Integrasi kontrak OfficerComplaintController@show (raw_status, categories) melalui route nyata,
 * batasan aksi tiket ditutup/ditolak, dan urutan kronologis riwayat pada tiga halaman detail.
 */
final class OfficerContractAndTimelineTest extends TestCase
{
    use RefreshDatabase;

    private User $student;
    private User $officer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, LocationSeeder::class, ServiceSeeder::class]);
        $this->student = User::factory()->create();
        $this->officer = User::factory()->staff($this->categoryId('IT'))->create();
    }

    private function categoryId(string $kode): int
    {
        return (int) Category::where('kode', $kode)->value('id');
    }

    private function serviceIn(string $kode): Service
    {
        return Service::where('category_id', $this->categoryId($kode))->orderBy('id')->firstOrFail();
    }

    private function ticket(string $kode, string $status): ComplaintTicket
    {
        return ComplaintTicket::create([
            'kode_tiket'   => $kode,
            'user_id'      => $this->student->id,
            'service_id'   => $this->serviceIn('IT')->id,
            'judul'        => 'Judul ' . $kode,
            'deskripsi'    => 'Deskripsi ' . $kode,
            'prioritas'    => 'sedang',
            'status'       => $status,
            'is_anonymous' => false,
        ]);
    }

    private function officerPage(ComplaintTicket $ticket): string
    {
        return $this->actingAs($this->officer)
            ->get(route('petugas.pengaduan.show', $ticket->kode_tiket))
            ->assertOk()
            ->getContent();
    }

    public function test_permanent_closure_from_selesai_through_rendered_form_contract(): void
    {
        $ticket = $this->ticket('TKT-CT-CLOSE', 'selesai');
        $this->assertStringContainsString('<option value="ditutup"', $this->officerPage($ticket));

        $this->actingAs($this->officer)
            ->put(route('petugas.pengaduan.update', $ticket->kode_tiket), [
                'status' => 'ditutup', 'tanggapan' => 'Tiket ditutup permanen setelah konfirmasi pelapor.',
            ])
            ->assertRedirect(route('petugas.pengaduan.show', $ticket->kode_tiket));

        $this->assertSame('ditutup', $ticket->fresh()->status);
        $html = $this->officerPage($ticket);

        // Tiket ditutup: hanya status saat ini, tanpa buka kembali dan tanpa pengalihan.
        $this->assertStringContainsString('ditutup permanen sehingga statusnya tidak dapat diubah lagi', $html);
        $this->assertStringNotContainsString('<option value="diproses"', $html);
        $this->assertStringNotContainsString('<option value="selesai"', $html);
        $this->assertStringNotContainsString('id="dialog-alihkan"', $html);
        $this->assertStringNotContainsString(route('petugas.pengaduan.transfer', $ticket->kode_tiket), $html);
    }

    public function test_reopen_from_selesai_through_rendered_form_contract(): void
    {
        $ticket = $this->ticket('TKT-CT-REOPEN', 'selesai');
        $this->assertStringContainsString('Buka kembali (Diproses)', $this->officerPage($ticket));

        $this->actingAs($this->officer)
            ->put(route('petugas.pengaduan.update', $ticket->kode_tiket), [
                'status' => 'diproses', 'tanggapan' => 'Penanganan dilanjutkan kembali.',
            ])
            ->assertRedirect();

        $this->assertSame('diproses', $ticket->fresh()->status);
        $html = $this->officerPage($ticket);
        $this->assertStringContainsString('<option value="selesai"', $html);
        $this->assertStringNotContainsString('<option value="ditutup"', $html);
    }

    public function test_rejected_ticket_has_no_prohibited_actions(): void
    {
        $ticket = $this->ticket('TKT-CT-REJ', 'ditolak');
        $html = $this->officerPage($ticket);

        $this->assertStringContainsString('<option value="ditolak"', $html);
        foreach (['diajukan', 'diverifikasi', 'diproses', 'selesai', 'ditutup'] as $status) {
            $this->assertStringNotContainsString('<option value="' . $status . '"', $html);
        }
        $this->assertStringNotContainsString('id="dialog-alihkan"', $html);

        // Batas server tetap berlaku walau formulir dimanipulasi.
        $this->actingAs($this->officer)
            ->post(route('petugas.pengaduan.transfer', $ticket->kode_tiket), [
                'service_id' => $this->serviceIn('FAS')->id, 'alasan' => 'Percobaan pengalihan tiket ditolak.',
            ])
            ->assertSessionHasErrors('status');
        $this->assertSame($this->serviceIn('IT')->id, (int) $ticket->fresh()->service_id);
    }

    public function test_ai_correction_through_rendered_form_contract(): void
    {
        $ticket = $this->ticket('TKT-CT-AI', 'diproses');
        AiClassification::create([
            'request_id' => $ticket->id, 'model_name' => 'indobert-test', 'predicted_category_id' => $this->categoryId('IT'),
            'predicted_service_id' => $this->serviceIn('IT')->id, 'predicted_priority' => 'rendah', 'confidence' => 0.55,
            'review_status' => 'menunggu', 'created_at' => now(),
        ]);
        $target = $this->serviceIn('FAS');

        $html = $this->officerPage($ticket);
        $this->assertStringContainsString('value="dikoreksi"', $html);
        $this->assertStringContainsString('<option value="' . $target->id . '" data-parent="' . $target->category_id . '"', $html);

        $this->actingAs($this->officer)
            ->patch(route('petugas.pengaduan.ai-review', $ticket->kode_tiket), [
                'review_status' => 'dikoreksi', 'predicted_category_id' => $target->category_id,
                'predicted_service_id' => $target->id, 'predicted_priority' => 'tinggi',
            ])
            ->assertRedirect(route('petugas.pengaduan.show', $ticket->kode_tiket));

        $classification = $ticket->aiClassification()->first();
        $this->assertSame('dikoreksi', $classification->review_status);
        $this->assertSame($target->id, (int) $classification->predicted_service_id);
        $this->assertStringContainsString('Dikoreksi petugas', $this->officerPage($ticket));
    }

    public function test_transfer_through_rendered_form_contract_only_lists_active_services(): void
    {
        $ticket = $this->ticket('TKT-CT-TRF', 'diproses');
        $target = $this->serviceIn('FAS');
        $inactive = Service::where('category_id', $this->categoryId('FAS'))->orderByDesc('id')->firstOrFail();
        $inactive->update(['is_active' => false]);

        $html = $this->officerPage($ticket);
        $this->assertStringContainsString('id="dialog-alihkan"', $html);
        $this->assertStringContainsString('name="service_id"', $html);
        $this->assertStringContainsString('value="' . $target->id . '" data-division=', $html);
        $this->assertStringNotContainsString('value="' . $inactive->id . '" data-division=', $html);

        $this->actingAs($this->officer)
            ->post(route('petugas.pengaduan.transfer', $ticket->kode_tiket), [
                'service_id' => $target->id, 'alasan' => 'Kerusakan fisik ditangani divisi fasilitas.',
            ])
            ->assertRedirect(route('petugas.pengaduan.index'));

        $this->assertSame($target->id, (int) $ticket->fresh()->service_id);
    }

    public function test_officer_cannot_open_other_division_ticket(): void
    {
        $ticket = $this->ticket('TKT-CT-OTH', 'diproses');
        $ticket->update(['service_id' => $this->serviceIn('FAS')->id]);

        $this->actingAs($this->officer)->get(route('petugas.pengaduan.show', $ticket->kode_tiket))->assertForbidden();
    }

    public function test_timelines_are_chronological_and_deterministic_with_visibility_boundaries(): void
    {
        $ticket = $this->ticket('TKT-CT-TIME', 'diproses');
        $base = Carbon::parse('2026-11-20 08:00:00');
        $log = fn (string $pesan, Carbon $at, bool $internal = false): RequestLog => RequestLog::create([
            'request_id' => $ticket->id, 'user_id' => $this->officer->id, 'action' => $internal ? 'catatan_internal' : 'tanggapan_petugas',
            'pesan' => $pesan, 'old_status' => 'diproses', 'new_status' => 'diproses', 'is_internal' => $internal, 'created_at' => $at,
        ]);

        // Disisipkan tidak berurutan; dua log bertimestamp identik harus mengikuti urutan id.
        $log('URUTAN_KETIGA', $base->copy()->addHours(2));
        $log('URUTAN_PERTAMA', $base->copy());
        $log('URUTAN_INTERNAL', $base->copy()->addHour(), true);
        $log('URUTAN_KEDUA_A', $base->copy()->addHour());
        $log('URUTAN_KEDUA_B', $base->copy()->addHour());

        $public = ['URUTAN_PERTAMA', 'URUTAN_KEDUA_A', 'URUTAN_KEDUA_B', 'URUTAN_KETIGA'];

        $student = $this->actingAs($this->student)->get(route('pengaduan.show', $ticket->kode_tiket))->assertOk()->getContent();
        $this->assertOrdered($public, $student);
        $this->assertStringNotContainsString('URUTAN_INTERNAL', $student);

        $officer = $this->officerPage($ticket);
        $this->assertOrdered(['URUTAN_PERTAMA', 'URUTAN_INTERNAL', 'URUTAN_KEDUA_A', 'URUTAN_KEDUA_B', 'URUTAN_KETIGA'], $officer);

        auth()->logout();
        $feed = $this->get(route('feed.show', $ticket->kode_tiket))->assertOk()->getContent();
        $this->assertOrdered($public, $feed);
        $this->assertStringNotContainsString('URUTAN_INTERNAL', $feed);

        $api = $this->getJson('/api/v1/feed/' . $ticket->kode_tiket)->assertOk()->json('data.riwayat_publik');
        $this->assertSame($public, array_column($api, 'pesan'));
    }

    /** @param list<string> $markers */
    private function assertOrdered(array $markers, string $html): void
    {
        $positions = array_map(static fn (string $marker): int|false => strpos($html, $marker), $markers);
        $this->assertNotContains(false, $positions, 'Penanda riwayat tidak ditemukan.');
        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions, 'Riwayat tidak tampil kronologis: ' . implode(', ', $markers));
    }
}
