<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ComplaintTicket;
use App\Models\Notification;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class NotificationAndProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, ServiceSeeder::class]);
    }

    private function ticketFor(User $student, string $kode): ComplaintTicket
    {
        return ComplaintTicket::create([
            'kode_tiket' => $kode,
            'user_id' => $student->id,
            'service_id' => Service::where('category_id', 2)->firstOrFail()->id,
            'detail_lokasi' => 'Gedung A',
            'judul' => 'Wi-Fi ruang kelas lambat',
            'deskripsi' => 'Koneksi internet tidak bisa dipakai untuk kuliah.',
            'prioritas' => 'sedang',
            'status' => 'diproses',
            'is_anonymous' => false,
        ]);
    }

    public function test_guests_cannot_open_notifications_or_profile(): void
    {
        $this->get(route('notifikasi.index'))->assertRedirect(route('login'));
        $this->get(route('profil.show'))->assertRedirect(route('login'));
        $this->post(route('notifikasi.read-all'))->assertRedirect(route('login'));
    }

    public function test_user_only_sees_own_notifications_and_real_unread_count(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        Notification::kirim($owner->id, 'status', 'Status diperbarui', 'PESAN_MILIK_PEMILIK');
        Notification::kirim($owner->id, 'tanggapan', 'Tanggapan baru', 'PESAN_KEDUA_PEMILIK');
        Notification::kirim($other->id, 'status', 'Status orang lain', 'PESAN_RAHASIA_ORANG_LAIN');

        $this->actingAs($owner)
            ->get(route('notifikasi.index'))
            ->assertOk()
            ->assertSee('PESAN_MILIK_PEMILIK')
            ->assertSee('PESAN_KEDUA_PEMILIK')
            ->assertDontSee('PESAN_RAHASIA_ORANG_LAIN')
            ->assertSee('2 notifikasi belum dibaca.');
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $notification = Notification::kirim($owner->id, 'status', 'Status diperbarui', 'Pesan');

        $this->actingAs($intruder)
            ->post(route('notifikasi.read', $notification))
            ->assertNotFound();

        $this->assertFalse($notification->fresh()->is_read);
    }

    public function test_user_can_mark_own_notification_as_read(): void
    {
        $owner = User::factory()->create();
        $notification = Notification::kirim($owner->id, 'status', 'Status diperbarui', 'Pesan');

        $this->actingAs($owner)
            ->post(route('notifikasi.read', $notification))
            ->assertRedirect(route('notifikasi.index'));

        $this->assertTrue($notification->fresh()->is_read);
        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_mark_all_as_read_only_affects_current_user(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        Notification::kirim($owner->id, 'status', 'A', 'Pesan A');
        Notification::kirim($owner->id, 'status', 'B', 'Pesan B');
        $othersNotification = Notification::kirim($other->id, 'status', 'C', 'Pesan C');

        $this->actingAs($owner)
            ->post(route('notifikasi.read-all'))
            ->assertRedirect(route('notifikasi.index'));

        $this->assertSame(0, Notification::hitungBelumDibaca($owner->id));
        $this->assertFalse($othersNotification->fresh()->is_read);
    }

    public function test_opening_notification_redirects_to_ticket_route_for_role(): void
    {
        $student = User::factory()->create();
        $ticket = $this->ticketFor($student, 'TKT-20261126-NTF1');
        $notification = Notification::kirim($student->id, 'status', 'Status diperbarui', 'Pesan', $ticket->id);

        $this->actingAs($student)
            ->post(route('notifikasi.read', $notification), ['buka' => '1'])
            ->assertRedirect(route('pengaduan.show', $ticket->kode_tiket));

        $this->assertTrue($notification->fresh()->is_read);
    }

    public function test_read_actions_reject_get_requests(): void
    {
        $owner = User::factory()->create();
        $notification = Notification::kirim($owner->id, 'status', 'Status diperbarui', 'Pesan');

        $this->actingAs($owner)->get('/notifikasi/'.$notification->id.'/baca')->assertMethodNotAllowed();
        $this->actingAs($owner)->get('/notifikasi/baca-semua')->assertMethodNotAllowed();

        $this->assertFalse($notification->fresh()->is_read);
    }

    public function test_officer_opening_notification_redirects_to_officer_ticket_route(): void
    {
        $student = User::factory()->create();
        $staff = User::factory()->staff(2)->create();
        $ticket = $this->ticketFor($student, 'TKT-20261126-NTF2');
        $notification = Notification::kirim($staff->id, 'penugasan', 'Tiket baru', 'Pesan', $ticket->id);

        $this->actingAs($staff)
            ->post(route('notifikasi.read', $notification), ['buka' => '1'])
            ->assertRedirect(route('petugas.pengaduan.show', $ticket->kode_tiket));
    }

    public function test_profile_shows_own_data_without_sensitive_fields(): void
    {
        $student = User::factory()->create(['nama' => 'Mahasiswa Uji Profil']);
        User::factory()->create(['nama' => 'Pengguna Lain Tersembunyi']);

        $response = $this->actingAs($student)->get(route('profil.show'));

        $response->assertOk()
            ->assertSee('Mahasiswa Uji Profil')
            ->assertSee($student->email)
            ->assertSee('Mahasiswa')
            ->assertDontSee('Pengguna Lain Tersembunyi')
            ->assertDontSee($student->password)
            ->assertDontSee((string) $student->remember_token);
    }

    public function test_staff_profile_shows_division(): void
    {
        $staff = User::factory()->staff(2)->create();

        $this->actingAs($staff)
            ->get(route('profil.show'))
            ->assertOk()
            ->assertSee('Petugas')
            ->assertSee('Divisi')
            ->assertSee('Teknologi Informasi dan Jaringan');
    }
}
