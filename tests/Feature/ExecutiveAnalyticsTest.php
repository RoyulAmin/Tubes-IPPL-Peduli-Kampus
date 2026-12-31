<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AiClassification;
use App\Models\Category;
use App\Models\ComplaintTicket;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ExecutiveAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, LocationSeeder::class, ServiceSeeder::class]);
    }

    public function test_executive_analytics_calculates_sql_metrics_by_division_and_ai_accuracy(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $student = User::factory()->create(['role' => 'user']);

        $fasCategory = Category::where('kode', 'FAS')->firstOrFail();
        $itCategory = Category::where('kode', 'IT')->firstOrFail();
        $fasService = Service::where('category_id', $fasCategory->id)->firstOrFail();
        $itService = Service::where('category_id', $itCategory->id)->firstOrFail();

        $t1Start = Carbon::parse('2026-11-20 08:00:00');
        $t1 = ComplaintTicket::create([
            'kode_tiket'         => 'TKT-20261120-ANL1',
            'user_id'            => $student->id,
            'service_id'         => $fasService->id,
            'judul'              => 'AC 101 mati',
            'deskripsi'          => 'Unit AC tidak dingin.',
            'prioritas'          => 'tinggi',
            'status'             => 'selesai',
            'rating'             => 5,
            'first_responded_at' => $t1Start->copy()->addMinutes(30),
            'completed_at'       => $t1Start->copy()->addMinutes(120),
        ]);
        $t1->timestamps = false;
        $t1->forceFill(['created_at' => $t1Start, 'updated_at' => $t1Start])->saveQuietly();

        $t2Start = Carbon::parse('2026-11-21 09:00:00');
        $t2 = ComplaintTicket::create([
            'kode_tiket'         => 'TKT-20261121-ANL2',
            'user_id'            => $student->id,
            'service_id'         => $itService->id,
            'judul'              => 'Wi-Fi lantai 2 lambat',
            'deskripsi'          => 'Kecepatan sangat rendah.',
            'prioritas'          => 'sedang',
            'status'             => 'selesai',
            'rating'             => 4,
            'first_responded_at' => $t2Start->copy()->addMinutes(60),
            'completed_at'       => $t2Start->copy()->addMinutes(240),
        ]);
        $t2->timestamps = false;
        $t2->forceFill(['created_at' => $t2Start, 'updated_at' => $t2Start])->saveQuietly();

        $t3Start = Carbon::parse('2026-11-22 10:00:00');
        $t3 = ComplaintTicket::create([
            'kode_tiket' => 'TKT-20261122-ANL3',
            'user_id'    => $student->id,
            'service_id' => $itService->id,
            'judul'      => 'Login SSO gagal',
            'deskripsi'  => 'Muncul galat 500.',
            'prioritas'  => 'tinggi',
            'status'     => 'diajukan',
        ]);
        $t3->timestamps = false;
        $t3->forceFill(['created_at' => $t3Start, 'updated_at' => $t3Start])->saveQuietly();

        AiClassification::create([
            'request_id'            => $t1->id,
            'model_name'            => 'indobert-v1',
            'predicted_category_id' => $fasCategory->id,
            'predicted_service_id'  => $fasService->id,
            'predicted_priority'    => 'tinggi',
            'confidence'            => 0.900,
            'review_status'         => 'sesuai',
            'created_at'            => $t1Start,
        ]);

        AiClassification::create([
            'request_id'            => $t2->id,
            'model_name'            => 'indobert-v1',
            'predicted_category_id' => $itCategory->id,
            'predicted_service_id'  => $itService->id,
            'predicted_priority'    => 'sedang',
            'confidence'            => 0.800,
            'review_status'         => 'dikoreksi',
            'created_at'            => $t2Start,
        ]);

        AiClassification::create([
            'request_id'            => $t3->id,
            'model_name'            => 'indobert-v1',
            'predicted_category_id' => $itCategory->id,
            'predicted_service_id'  => $itService->id,
            'predicted_priority'    => 'tinggi',
            'confidence'            => 0.700,
            'review_status'         => 'menunggu',
            'created_at'            => $t3Start,
        ]);

        $response = $this->actingAs($admin)->getJson(route('admin.analytics'));

        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.ringkasan.total_tiket', 3)
            ->assertJsonPath('data.ringkasan.menunggu', 1)
            ->assertJsonPath('data.ringkasan.selesai', 2)
            ->assertJsonPath('data.ringkasan.total_dirating', 2)
            ->assertJsonPath('data.kinerja_ai.total_klasifikasi', 3)
            ->assertJsonPath('data.kinerja_ai.sesuai', 1)
            ->assertJsonPath('data.kinerja_ai.dikoreksi', 1)
            ->assertJsonPath('data.kinerja_ai.menunggu', 1);

        $data = $response->json('data');
        $this->assertEquals(45.0, $data['ringkasan']['rata_rata_respons_menit']);
        $this->assertEquals(180.0, $data['ringkasan']['rata_rata_penyelesaian_menit']);
        $this->assertEquals(4.5, $data['ringkasan']['rata_rata_rating']);
        $this->assertEquals(50.0, $data['kinerja_ai']['tingkat_akurasi_persen']);
        $this->assertEquals(0.8, $data['kinerja_ai']['rata_rata_confidence']);

        // Seluruh 6 divisi hadir pada ringkasan per_divisi
        $this->assertCount(6, $data['per_divisi']);
        $byKode = collect($data['per_divisi'])->keyBy('kode');

        $this->assertSame(1, $byKode['FAS']['total_tiket']);
        $this->assertEquals(30.0, $byKode['FAS']['rata_rata_respons_menit']);
        $this->assertEquals(120.0, $byKode['FAS']['rata_rata_penyelesaian_menit']);

        $this->assertSame(2, $byKode['IT']['total_tiket']);
        $this->assertEquals(60.0, $byKode['IT']['rata_rata_respons_menit']);
        $this->assertEquals(240.0, $byKode['IT']['rata_rata_penyelesaian_menit']);
        $this->assertSame(0, $byKode['KBR']['total_tiket']);
    }

    public function test_executive_analytics_supports_date_range_filtering(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $student = User::factory()->create(['role' => 'user']);
        $fasService = Service::where('category_id', 1)->firstOrFail();

        $october = Carbon::parse('2026-10-05 10:00:00');
        $tOld = ComplaintTicket::create([
            'kode_tiket' => 'TKT-20261005-OLD1',
            'user_id'    => $student->id,
            'service_id' => $fasService->id,
            'judul'      => 'Tiket bulan Oktober',
            'deskripsi'  => 'Laporan lama.',
            'prioritas'  => 'rendah',
            'status'     => 'selesai',
        ]);
        $tOld->timestamps = false;
        $tOld->forceFill(['created_at' => $october, 'updated_at' => $october])->saveQuietly();

        $november = Carbon::parse('2026-11-20 10:00:00');
        $tNew = ComplaintTicket::create([
            'kode_tiket' => 'TKT-20261120-NEW1',
            'user_id'    => $student->id,
            'service_id' => $fasService->id,
            'judul'      => 'Tiket bulan November',
            'deskripsi'  => 'Laporan baru.',
            'prioritas'  => 'sedang',
            'status'     => 'diproses',
        ]);
        $tNew->timestamps = false;
        $tNew->forceFill(['created_at' => $november, 'updated_at' => $november])->saveQuietly();

        $this->actingAs($admin)
            ->getJson(route('admin.analytics', ['from' => '2026-11-01', 'to' => '2026-11-30']))
            ->assertOk()
            ->assertJsonPath('data.ringkasan.total_tiket', 1)
            ->assertJsonPath('data.ringkasan.diproses', 1);

        $this->actingAs($admin)
            ->getJson(route('admin.analytics', ['from' => '2026-11-30', 'to' => '2026-11-01']))
            ->assertStatus(422)
            ->assertJsonValidationErrors('to');
    }
}
