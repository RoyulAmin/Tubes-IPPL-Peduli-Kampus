<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AiClassification;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\ComplaintTicket;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class StudentComplaintFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, ServiceSeeder::class]);
    }

    public function test_live_prefill_predicts_category_and_service_in_mock_mode(): void
    {
        config()->set('services.indobert.mock', true);
        $student = User::factory()->create(['role' => 'user']);

        $response = $this->actingAs($student)->postJson(route('pengaduan.predict'), [
            'judul'     => 'Wi-Fi TelU-Secure sering putus di lantai 3',
            'deskripsi' => 'Koneksi internet tidak stabil saat kuliah berlangsung.',
        ]);

        $itCategory = Category::where('kode', 'IT')->firstOrFail();

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.category_id', $itCategory->id);

        // Input anomali diarahkan ke kategori ANM (Lainnya)
        $anmCategory = Category::where('kode', 'ANM')->firstOrFail();
        $anmResponse = $this->actingAs($student)->postJson(route('pengaduan.predict'), [
            'judul'     => 'Suara dengung misterius di lorong barat',
            'deskripsi' => 'Terdengar getaran janggal dari balik dinding koridor malam hari.',
        ]);

        $anmResponse->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.category_id', $anmCategory->id);
    }

    public function test_student_can_submit_anonymous_ticket_with_attachment_and_ai_mock(): void
    {
        Storage::fake('public');
        config()->set('services.indobert.mock', true);

        $student = User::factory()->create(['role' => 'user']);
        $itCategory = Category::where('kode', 'IT')->firstOrFail();
        $wifiService = Service::where('category_id', $itCategory->id)->firstOrFail();

        $file = UploadedFile::fake()->image('bukti_wifi.png', 600, 400);

        $response = $this->actingAs($student)->post(route('pengaduan.store'), [
            'kategori'   => $itCategory->id,
            'service_id' => $wifiService->id,
            'judul'      => 'Wi-Fi ruang kuliah 304 putus terus',
            'lokasi'     => 'Gedung Tokong Nanas Lantai 3',
            'deskripsi'  => 'Setiap 5 menit koneksi Wi-Fi terputus saat mahasiswa mengakses LMS.',
            'anonim'     => '1',
            'konfirmasi' => '1',
            'lampiran'   => [$file],
        ]);

        $ticket = ComplaintTicket::where('user_id', $student->id)->firstOrFail();
        $response->assertRedirect(route('pengaduan.show', $ticket->kode_tiket));

        $this->assertTrue($ticket->is_anonymous);
        $this->assertSame('diajukan', $ticket->status);
        $this->assertSame('Gedung Tokong Nanas Lantai 3', $ticket->detail_lokasi);

        $attachment = Attachment::where('request_id', $ticket->id)->firstOrFail();
        $this->assertSame('pelapor', $attachment->tipe_lampiran);
        Storage::disk('public')->assertExists($attachment->file_path);

        $this->assertDatabaseHas('request_logs', [
            'request_id' => $ticket->id,
            'action'     => 'dibuat',
            'new_status' => 'diajukan',
        ]);

        $this->assertNotNull(AiClassification::where('request_id', $ticket->id)->first());
    }

    public function test_ticket_creation_succeeds_with_failsafe_when_indobert_is_offline(): void
    {
        config()->set('services.indobert.mock', false);
        config()->set('services.indobert.url', 'http://127.0.0.1:8999/api/v1/predict');

        Http::fake([
            '*' => Http::failedConnection(),
        ]);

        $student = User::factory()->create(['role' => 'user']);
        $fasService = Service::where('category_id', 1)->firstOrFail();

        $response = $this->actingAs($student)->post(route('pengaduan.store'), [
            'kategori'   => 1,
            'service_id' => $fasService->id,
            'judul'      => 'AC ruang 102 mati total',
            'lokasi'     => 'Gedung Kuliah Umum Lantai 1',
            'deskripsi'  => 'Pendingin ruangan tidak menyala sama sekali sejak pagi.',
            'konfirmasi' => '1',
        ]);

        $ticket = ComplaintTicket::where('user_id', $student->id)->firstOrFail();
        $response->assertRedirect(route('pengaduan.show', $ticket->kode_tiket));
        $this->assertNull($ticket->aiClassification);

        // Live pre-fill juga tidak crash saat koneksi gagal
        $this->actingAs($student)
            ->postJson(route('pengaduan.predict'), [
                'judul'     => 'AC ruang 102 mati',
                'deskripsi' => 'Pendingin ruangan tidak menyala.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('status', 'fallback');
    }

    public function test_validation_rejects_invalid_file_and_blocks_duplicate_submit(): void
    {
        Storage::fake('public');
        config()->set('services.indobert.mock', true);

        $student = User::factory()->create(['role' => 'user']);
        $itService = Service::where('category_id', 2)->firstOrFail();

        $invalidFile = UploadedFile::fake()->create('script.txt', 100, 'text/plain');

        $this->actingAs($student)->post(route('pengaduan.store'), [
            'kategori'   => 2,
            'service_id' => $itService->id,
            'judul'      => 'Gangguan jaringan lab',
            'lokasi'     => 'Lab Komputer 1',
            'deskripsi'  => 'Komputer laboratorium tidak mendapat koneksi jaringan.',
            'konfirmasi' => '1',
            'lampiran'   => [$invalidFile],
        ])->assertSessionHasErrors('lampiran.0');

        // Pengiriman pertama sukses
        $payload = [
            'kategori'   => 2,
            'service_id' => $itService->id,
            'judul'      => 'Gangguan jaringan lab komputer',
            'lokasi'     => 'Lab Komputer 1',
            'deskripsi'  => 'Komputer laboratorium tidak mendapat koneksi jaringan lokal.',
            'konfirmasi' => '1',
        ];
        $this->actingAs($student)->post(route('pengaduan.store'), $payload)->assertRedirect();

        // Pengiriman duplikat dalam 30 detik ditolak
        $this->actingAs($student)
            ->post(route('pengaduan.store'), $payload)
            ->assertSessionHasErrors('judul');
    }

    public function test_student_can_rate_completed_ticket_only(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $itService = Service::where('category_id', 2)->firstOrFail();

        $diprosesTicket = ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261118-RAT1',
            'user_id'       => $student->id,
            'service_id'    => $itService->id,
            'detail_lokasi' => 'Gedung A',
            'judul'         => 'Wi-Fi masih diproses',
            'deskripsi'     => 'Masih dalam penanganan teknisi jaringan.',
            'prioritas'     => 'sedang',
            'status'        => 'diproses',
            'is_anonymous'  => false,
        ]);

        $this->actingAs($student)
            ->post(route('pengaduan.rate', $diprosesTicket->kode_tiket), ['rating' => 5])
            ->assertStatus(403);

        $selesaiTicket = ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261118-RAT2',
            'user_id'       => $student->id,
            'service_id'    => $itService->id,
            'detail_lokasi' => 'Gedung A',
            'judul'         => 'Wi-Fi sudah lancar',
            'deskripsi'     => 'Sudah diperbaiki oleh teknisi.',
            'prioritas'     => 'sedang',
            'status'        => 'selesai',
            'is_anonymous'  => false,
        ]);

        $this->actingAs($student)
            ->post(route('pengaduan.rate', $selesaiTicket->kode_tiket), [
                'rating' => 5,
                'ulasan' => 'Penanganan cepat dan sangat membantu.',
            ])
            ->assertRedirect(route('pengaduan.show', $selesaiTicket->kode_tiket));

        $selesaiTicket->refresh();
        $this->assertSame(5, $selesaiTicket->rating);
        $this->assertSame('Penanganan cepat dan sangat membantu.', $selesaiTicket->ulasan);
    }
}
