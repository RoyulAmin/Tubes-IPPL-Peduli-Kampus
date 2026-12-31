<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\ComplaintTicket;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class OfficerComplaintFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, ServiceSeeder::class]);
    }

    public function test_officer_can_follow_valid_state_machine_and_upload_handling_attachment(): void
    {
        Storage::fake('public');

        $student = User::factory()->create(['role' => 'user']);
        $staffIt = User::factory()->staff(2)->create();
        $itService = Service::where('category_id', 2)->firstOrFail();

        $ticket = ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261118-OFC1',
            'user_id'       => $student->id,
            'service_id'    => $itService->id,
            'detail_lokasi' => 'Gedung Tokong Nanas Lantai 3',
            'judul'         => 'Wi-Fi lantai 3 terputus',
            'deskripsi'     => 'Koneksi terputus berulang kali selama perkuliahan.',
            'prioritas'     => 'sedang',
            'status'        => 'diajukan',
            'is_anonymous'  => true,
        ]);

        // 1. diajukan -> ditinjau (diverifikasi)
        $this->actingAs($staffIt)
            ->put(route('petugas.pengaduan.update', $ticket->kode_tiket), [
                'status'           => 'ditinjau',
                'tanggapan'        => 'Laporan diterima dan sedang dijadwalkan pemeriksaan.',
                'catatan_internal' => 'Cek access point AP-304.',
            ])
            ->assertRedirect(route('petugas.pengaduan.show', $ticket->kode_tiket));

        $ticket->refresh();
        $this->assertSame('diverifikasi', $ticket->status);
        $this->assertSame($staffIt->id, $ticket->assigned_to);
        $this->assertNotNull($ticket->first_responded_at);

        // 2. diverifikasi -> diproses
        $this->actingAs($staffIt)
            ->put(route('petugas.pengaduan.update', $ticket->kode_tiket), [
                'status'    => 'diproses',
                'tanggapan' => 'Teknisi sedang mengkonfigurasi ulang access point.',
            ])
            ->assertRedirect(route('petugas.pengaduan.show', $ticket->kode_tiket));

        $ticket->refresh();
        $this->assertSame('diproses', $ticket->status);

        // 3. diproses -> selesai + lampiran penanganan
        $bukti = UploadedFile::fake()->image('hasil_perbaikan.png', 400, 300);

        $this->actingAs($staffIt)
            ->put(route('petugas.pengaduan.update', $ticket->kode_tiket), [
                'status'    => 'selesai',
                'tanggapan' => 'Access point sudah direset dan koneksi stabil.',
                'lampiran'  => [$bukti],
            ])
            ->assertRedirect(route('petugas.pengaduan.show', $ticket->kode_tiket));

        $ticket->refresh();
        $this->assertSame('selesai', $ticket->status);
        $this->assertNotNull($ticket->completed_at);

        $attachment = Attachment::where('request_id', $ticket->id)->firstOrFail();
        $this->assertSame('penanganan', $attachment->tipe_lampiran);
        Storage::disk('public')->assertExists($attachment->file_path);

        $this->assertDatabaseHas('request_logs', [
            'request_id'  => $ticket->id,
            'action'      => 'catatan_internal',
            'is_internal' => true,
        ]);

        $this->assertDatabaseHas('request_logs', [
            'request_id' => $ticket->id,
            'action'     => 'diselesaikan',
            'new_status' => 'selesai',
        ]);

        $this->assertDatabaseHas('notifications', [
            'user_id'    => $student->id,
            'request_id' => $ticket->id,
        ]);
    }

    public function test_state_machine_rejects_illegal_jump_from_diajukan_to_selesai(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $staffIt = User::factory()->staff(2)->create();
        $itService = Service::where('category_id', 2)->firstOrFail();

        $ticket = ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261118-OFC2',
            'user_id'       => $student->id,
            'service_id'    => $itService->id,
            'detail_lokasi' => 'Gedung B',
            'judul'         => 'Kendala login SSO',
            'deskripsi'     => 'Tidak bisa login ke portal i-Gracias sejak kemarin.',
            'prioritas'     => 'sedang',
            'status'        => 'diajukan',
            'is_anonymous'  => false,
        ]);

        $this->actingAs($staffIt)
            ->put(route('petugas.pengaduan.update', $ticket->kode_tiket), [
                'status'    => 'selesai',
                'tanggapan' => 'Mencoba lompat langsung ke selesai.',
            ])
            ->assertSessionHasErrors('status');

        $ticket->refresh();
        $this->assertSame('diajukan', $ticket->status);
    }
}
