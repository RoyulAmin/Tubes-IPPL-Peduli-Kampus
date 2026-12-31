<?php

declare(strict_types=1);

namespace Tests\Feature;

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

final class PublicFeedTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, LocationSeeder::class, ServiceSeeder::class]);
    }

    public function test_public_feed_only_exposes_diproses_selesai_and_ditutup_statuses(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $service = Service::where('category_id', 1)->firstOrFail();

        $tickets = [];
        foreach (['diajukan', 'diverifikasi', 'diproses', 'selesai', 'ditutup', 'ditolak'] as $index => $status) {
            $tickets[$status] = ComplaintTicket::create([
                'kode_tiket'    => "TKT-20261126-ST{$index}",
                'user_id'       => $student->id,
                'service_id'    => $service->id,
                'detail_lokasi' => 'Gedung Utama',
                'judul'         => "Tiket status {$status}",
                'deskripsi'     => 'Deskripsi uji visibilitas status di feed publik.',
                'prioritas'     => 'sedang',
                'status'        => $status,
                'is_anonymous'  => false,
            ]);
        }

        $response = $this->getJson('/api/v1/feed');
        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(3, 'data');

        $returnedCodes = collect($response->json('data'))->pluck('kode_tiket')->all();
        $this->assertContains($tickets['diproses']->kode_tiket, $returnedCodes);
        $this->assertContains($tickets['selesai']->kode_tiket, $returnedCodes);
        $this->assertContains($tickets['ditutup']->kode_tiket, $returnedCodes);
        $this->assertNotContains($tickets['diajukan']->kode_tiket, $returnedCodes);
        $this->assertNotContains($tickets['diverifikasi']->kode_tiket, $returnedCodes);
        $this->assertNotContains($tickets['ditolak']->kode_tiket, $returnedCodes);

        // Detail endpoint rejects private/non-public statuses with 404
        $this->getJson("/api/v1/feed/{$tickets['diajukan']->kode_tiket}")->assertNotFound();
        $this->getJson("/api/v1/feed/{$tickets['diverifikasi']->kode_tiket}")->assertNotFound();
        $this->getJson("/api/v1/feed/{$tickets['ditolak']->kode_tiket}")->assertNotFound();
    }

    public function test_public_feed_supports_status_category_and_search_filters(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $fasCategory = Category::where('kode', 'FAS')->firstOrFail();
        $itCategory = Category::where('kode', 'IT')->firstOrFail();
        $fasService = Service::where('category_id', $fasCategory->id)->firstOrFail();
        $itService = Service::where('category_id', $itCategory->id)->firstOrFail();

        ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261126-FLT1',
            'user_id'       => $student->id,
            'service_id'    => $fasService->id,
            'detail_lokasi' => 'Gedung A',
            'judul'         => 'Proyektor A101 buram',
            'deskripsi'     => 'Tampilan proyektor sangat redup.',
            'prioritas'     => 'sedang',
            'status'        => 'diproses',
            'is_anonymous'  => false,
        ]);

        ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261126-FLT2',
            'user_id'       => $student->id,
            'service_id'    => $itService->id,
            'detail_lokasi' => 'Gedung B',
            'judul'         => 'Access Point B202 mati',
            'deskripsi'     => 'Sinyal Wi-Fi tidak terdeteksi.',
            'prioritas'     => 'tinggi',
            'status'        => 'selesai',
            'is_anonymous'  => false,
        ]);

        $this->getJson('/api/v1/feed?status=selesai')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kode_tiket', 'TKT-20261126-FLT2');

        // Filtering by non-public status yields zero rows
        $this->getJson('/api/v1/feed?status=diajukan')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson('/api/v1/feed?kategori=IT')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kode_tiket', 'TKT-20261126-FLT2');

        $this->getJson("/api/v1/feed?category_id={$fasCategory->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kode_tiket', 'TKT-20261126-FLT1');

        $this->getJson('/api/v1/feed?q=Proyektor')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.kode_tiket', 'TKT-20261126-FLT1');
    }

    public function test_public_feed_is_paginated_and_ordered_newest_first(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $service = Service::where('category_id', 1)->firstOrFail();

        $baseTime = Carbon::parse('2026-11-26 10:00:00');
        for ($i = 1; $i <= 12; $i++) {
            $ticket = ComplaintTicket::create([
                'kode_tiket'    => sprintf('TKT-20261126-P%02d', $i),
                'user_id'       => $student->id,
                'service_id'    => $service->id,
                'detail_lokasi' => 'Gedung Kampus',
                'judul'         => "Laporan Publik #{$i}",
                'deskripsi'     => 'Deskripsi laporan publik untuk pengujian paginasi.',
                'prioritas'     => 'sedang',
                'status'        => 'diproses',
                'is_anonymous'  => false,
            ]);
            $ticket->timestamps = false;
            $ticket->forceFill([
                'created_at' => $baseTime->copy()->addMinutes($i),
                'updated_at' => $baseTime->copy()->addMinutes($i),
            ])->saveQuietly();
        }

        $page1 = $this->getJson('/api/v1/feed');
        $page1->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('data.0.kode_tiket', 'TKT-20261126-P12')
            ->assertJsonStructure(['data', 'links', 'meta', 'status', 'message']);

        $this->getJson('/api/v1/feed?page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.kode_tiket', 'TKT-20261126-P02');
    }

    public function test_tickets_index_json_uses_complaint_ticket_resource_with_pagination(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $service = Service::where('category_id', 2)->firstOrFail();

        ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261126-RES1',
            'user_id'       => $student->id,
            'service_id'    => $service->id,
            'detail_lokasi' => 'Lab Terpadu',
            'judul'         => 'Komputer lab gagal boot',
            'deskripsi'     => 'PC nomor 7 tidak mau masuk sistem operasi.',
            'prioritas'     => 'sedang',
            'status'        => 'diajukan',
            'is_anonymous'  => true,
        ]);

        $response = $this->actingAs($student)->getJson(route('tickets.index'));
        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.0.kode_tiket', 'TKT-20261126-RES1')
            ->assertJsonPath('data.0.pelapor', $student->nama)
            ->assertJsonStructure(['data', 'links', 'meta', 'status', 'message']);

        $raw = (string) $response->getContent();
        $this->assertStringNotContainsString('"password"', $raw);
        $this->assertStringNotContainsString('"remember_token"', $raw);
    }
}
