<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ComplaintTicket;
use App\Models\Location;
use App\Models\RequestLog;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AnonymousPrivacyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, LocationSeeder::class, ServiceSeeder::class]);
    }

    public function test_anonymous_ticket_masks_reporter_identity_in_public_feed_api_and_web(): void
    {
        $reporter = User::factory()->create([
            'nama'    => 'Rahasia Mahasiswa Anonim',
            'email'   => 'rahasia.anonim@student.telkomuniversity.ac.id',
            'nim_nip' => '1301229876',
            'no_hp'   => '081987654321',
            'role'    => 'user',
        ]);
        $otherStudent = User::factory()->create(['role' => 'user']);
        $service = Service::where('category_id', 1)->firstOrFail();
        $location = Location::firstOrFail();

        ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261126-ANON',
            'user_id'       => $reporter->id,
            'service_id'    => $service->id,
            'location_id'   => $location->id,
            'detail_lokasi' => 'Dekat tangga barat',
            'judul'         => 'AC ruang kelas bocor deras',
            'deskripsi'     => 'Air menetes membasahi meja mahasiswa.',
            'prioritas'     => 'tinggi',
            'status'        => 'diproses',
            'is_anonymous'  => true,
        ]);

        foreach (['/api/v1/feed', route('feed.index')] as $endpoint) {
            $guestResponse = $this->getJson($endpoint);
            $guestResponse->assertOk()
                ->assertJsonPath('data.0.kode_tiket', 'TKT-20261126-ANON')
                ->assertJsonPath('data.0.pelapor', 'Anonim')
                ->assertJsonPath('data.0.is_anonymous', true);

            $raw = $guestResponse->getContent();
            $this->assertIsString($raw);
            $this->assertStringNotContainsString('Rahasia Mahasiswa Anonim', $raw);
            $this->assertStringNotContainsString('rahasia.anonim@student.telkomuniversity.ac.id', $raw);
            $this->assertStringNotContainsString('1301229876', $raw);
            $this->assertStringNotContainsString('081987654321', $raw);
            $this->assertStringNotContainsString('"user_id"', $raw);
            $this->assertStringNotContainsString('"password"', $raw);
            $this->assertStringNotContainsString('"remember_token"', $raw);

            $this->actingAs($otherStudent)
                ->getJson($endpoint)
                ->assertOk()
                ->assertJsonPath('data.0.pelapor', 'Anonim');
        }
    }

    public function test_non_anonymous_ticket_shows_name_without_leaking_contact_or_id_in_public_feed(): void
    {
        $reporter = User::factory()->create([
            'nama'    => 'Siti Aisyah Terbuka',
            'email'   => 'sitiaisyah@student.telkomuniversity.ac.id',
            'nim_nip' => '1301224455',
            'no_hp'   => '081233445566',
            'role'    => 'user',
        ]);
        $service = Service::where('category_id', 2)->firstOrFail();

        ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261126-OPEN',
            'user_id'       => $reporter->id,
            'service_id'    => $service->id,
            'detail_lokasi' => 'Gedung B Lantai 2',
            'judul'         => 'Wi-Fi lab terputus',
            'deskripsi'     => 'Koneksi jaringan tidak stabil sejak pagi.',
            'prioritas'     => 'sedang',
            'status'        => 'selesai',
            'is_anonymous'  => false,
        ]);

        $response = $this->getJson('/api/v1/feed');
        $response->assertOk()
            ->assertJsonPath('data.0.pelapor', 'Siti Aisyah Terbuka');

        $raw = (string) $response->getContent();
        $this->assertStringNotContainsString('sitiaisyah@student.telkomuniversity.ac.id', $raw);
        $this->assertStringNotContainsString('1301224455', $raw);
        $this->assertStringNotContainsString('081233445566', $raw);
        $this->assertStringNotContainsString('"user_id"', $raw);
    }

    public function test_public_feed_detail_hides_internal_notes_and_masks_anonymous_reporter(): void
    {
        $reporter = User::factory()->create([
            'nama'    => 'Pelapor Detail Anonim',
            'email'   => 'detail.anonim@student.telkomuniversity.ac.id',
            'nim_nip' => '1301227788',
            'role'    => 'user',
        ]);
        $staff = User::factory()->staff(2)->create();
        $service = Service::where('category_id', 2)->firstOrFail();

        $ticket = ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261126-DET1',
            'user_id'       => $reporter->id,
            'service_id'    => $service->id,
            'detail_lokasi' => 'Gedung A',
            'judul'         => 'Switch lantai 3 mati',
            'deskripsi'     => 'Port LAN tidak mendapat sinyal sama sekali.',
            'prioritas'     => 'tinggi',
            'status'        => 'diproses',
            'is_anonymous'  => true,
        ]);

        RequestLog::catat(
            requestId: $ticket->id,
            userId: $staff->id,
            action: 'tanggapan_petugas',
            pesan: 'PUBLIK_OK: Teknisi sedang mengganti switch.',
            oldStatus: 'diverifikasi',
            newStatus: 'diproses',
            isInternal: false,
        );

        RequestLog::catat(
            requestId: $ticket->id,
            userId: $staff->id,
            action: 'catatan_internal',
            pesan: 'RAHASIA_INTERNAL: Kunci panel server ada di pos satpam.',
            oldStatus: 'diproses',
            newStatus: 'diproses',
            isInternal: true,
        );

        foreach (["/api/v1/feed/{$ticket->kode_tiket}", route('feed.show', $ticket->kode_tiket)] as $endpoint) {
            $response = $this->getJson($endpoint);
            $response->assertOk()
                ->assertJsonPath('data.pelapor', 'Anonim')
                ->assertJsonFragment(['pesan' => 'PUBLIK_OK: Teknisi sedang mengganti switch.']);

            $raw = (string) $response->getContent();
            $this->assertStringNotContainsString('Pelapor Detail Anonim', $raw);
            $this->assertStringNotContainsString('detail.anonim@student.telkomuniversity.ac.id', $raw);
            $this->assertStringNotContainsString('1301227788', $raw);
            $this->assertStringNotContainsString('RAHASIA_INTERNAL', $raw);
        }
    }

    public function test_location_show_uses_resource_and_does_not_leak_anonymous_tickets(): void
    {
        $student = User::factory()->create([
            'nama' => 'Nama Rahasia Lokasi',
            'role' => 'user',
        ]);
        $service = Service::where('category_id', 1)->firstOrFail();
        $location = Location::firstOrFail();

        ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261126-LOC1',
            'user_id'       => $student->id,
            'service_id'    => $service->id,
            'location_id'   => $location->id,
            'judul'         => 'Lampu kelas mati',
            'deskripsi'     => 'Lampu ruang kelas padam sejak pagi hari.',
            'prioritas'     => 'sedang',
            'status'        => 'diproses',
            'is_anonymous'  => true,
        ]);

        $response = $this->actingAs($student)->getJson(route('locations.show', $location->id));
        $response->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.id', $location->id)
            ->assertJsonPath('data.tickets_count', 1)
            ->assertJsonMissingPath('data.tickets');

        $raw = (string) $response->getContent();
        $this->assertStringNotContainsString('TKT-20261126-LOC1', $raw);
        $this->assertStringNotContainsString('Nama Rahasia Lokasi', $raw);
    }
}
