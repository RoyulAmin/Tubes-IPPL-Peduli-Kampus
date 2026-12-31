<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\Category;
use App\Models\ComplaintTicket;
use App\Models\Service;
use App\Models\User;
use App\Services\IndoBertService;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class IndoBertServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, ServiceSeeder::class]);
    }

    public function test_mock_mengklasifikasikan_prioritas_tinggi(): void
    {
        config(['services.indobert.mock' => true]);

        $hasil = app(IndoBertService::class)->predict(
            'Wifi lab',
            'Jaringan mati total sejak pagi di ruang praktikum'
        );

        $this->assertNotNull($hasil);
        $this->assertSame('indobert-telkomplain-v1-mock', $hasil['model_name']);
        $this->assertSame('tinggi', $hasil['predicted_priority']);
    }

    public function test_confidence_diklamp_dan_prioritas_dinormalisasi(): void
    {
        config([
            'services.indobert.mock' => false,
            'services.indobert.url'  => 'http://127.0.0.1:8001/api/v1/predict',
        ]);

        Http::fake([
            '*' => Http::response([
                'status'                => 'success',
                'confidence'            => 1.7,
                'predicted_priority'    => 'kritis',
                'predicted_category_id' => 1,
                'predicted_service_id'  => 1,
            ], 200),
        ]);

        $hasil = app(IndoBertService::class)->predict('Judul Uji', 'Deskripsi cukup panjang untuk dianalisis');

        $this->assertNotNull($hasil);
        $this->assertSame(1.0, (float) $hasil['confidence']);
        $this->assertSame('sedang', $hasil['predicted_priority']);
    }

    public function test_layanan_gagal_mengembalikan_null(): void
    {
        config([
            'services.indobert.mock' => false,
            'services.indobert.url'  => 'http://127.0.0.1:8001/api/v1/predict',
        ]);

        Http::fake([
            '*' => Http::response([], 500),
        ]);

        $this->assertNull(app(IndoBertService::class)->predict('Judul', 'Deskripsi pengaduan'));
    }

    public function test_save_classification_menghasilkan_baris_menunggu(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $category = Category::where('kode', 'IT')->firstOrFail();
        $service = Service::where('category_id', $category->id)->firstOrFail();

        $ticket = ComplaintTicket::create([
            'kode_tiket' => ComplaintTicket::generateKodeTiket(),
            'user_id'    => $student->id,
            'service_id' => $service->id,
            'judul'      => 'Wi-Fi putus',
            'deskripsi'  => 'Koneksi Wi-Fi sering terputus di gedung TULT.',
            'prioritas'  => 'sedang',
            'status'     => 'diajukan',
        ]);

        $classification = app(IndoBertService::class)->saveClassification($ticket, [
            'model_name'            => 'indobert-telkomplain-v1-mock',
            'predicted_category_id' => $category->id,
            'predicted_service_id'  => $service->id,
            'predicted_priority'    => 'sedang',
            'confidence'            => 0.92,
            'raw_response'          => ['label' => 'IT'],
        ]);

        $this->assertSame('menunggu', $classification->review_status);
        $this->assertSame($ticket->id, $classification->request_id);
    }
}
