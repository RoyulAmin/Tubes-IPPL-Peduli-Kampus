<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Category;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\CategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class]);
    }

    public function test_non_superadmin_cannot_manage_announcements(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $student = User::factory()->create(['role' => 'user']);
        $staff = User::factory()->staff(1)->create();

        $announcement = Announcement::create([
            'category_id' => 1,
            'judul'       => 'Pemeliharaan Lift Gedung A',
            'isi'         => 'Lift akan diperiksa teknisi hari Sabtu pukul 08.00.',
            'is_active'   => true,
            'created_by'  => $admin->id,
        ]);

        foreach ([$student, $staff] as $actor) {
            $this->actingAs($actor)->getJson(route('admin.announcements.index'))->assertForbidden();
            $this->actingAs($actor)->postJson(route('admin.announcements.store'), [
                'judul' => 'Pengumuman Ilegal',
                'isi'   => 'Tidak boleh berhasil dibuat.',
            ])->assertForbidden();
            $this->actingAs($actor)->putJson(route('admin.announcements.update', $announcement), [
                'judul' => 'Ubah Ilegal',
                'isi'   => 'Tidak boleh berhasil diubah.',
            ])->assertForbidden();
            $this->actingAs($actor)->patchJson(route('admin.announcements.toggle-status', $announcement), [
                'is_active' => false,
            ])->assertForbidden();
            $this->actingAs($actor)->deleteJson(route('admin.announcements.destroy', $announcement))->assertForbidden();
        }
    }

    public function test_superadmin_can_crud_and_toggle_announcements(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $itCategory = Category::where('kode', 'IT')->firstOrFail();
        $inactiveCategory = Category::create([
            'kode'      => 'OFF',
            'nama'      => 'Kategori Nonaktif',
            'is_active' => false,
        ]);

        // Kategori nonaktif ditolak 422
        $this->actingAs($admin)
            ->postJson(route('admin.announcements.store'), [
                'category_id' => $inactiveCategory->id,
                'judul'       => 'Pengumuman Kategori Nonaktif',
                'isi'         => 'Seharusnya gagal validasi.',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('category_id');

        // Buat pengumuman sukses via JSON
        $createResp = $this->actingAs($admin)
            ->postJson(route('admin.announcements.store'), [
                'category_id' => $itCategory->id,
                'judul'       => 'Pemeliharaan Jaringan TelU-Secure',
                'isi'         => 'Akan dilakukan peremajaan router di Gedung Kuliah Umum.',
            ]);

        $createResp->assertStatus(201)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.judul', 'Pemeliharaan Jaringan TelU-Secure')
            ->assertJsonPath('data.category.kode', 'IT')
            ->assertJsonPath('data.is_active', true);

        $announcement = Announcement::findOrFail((int) $createResp->json('data.id'));

        // Daftar admin
        $this->actingAs($admin)
            ->getJson(route('admin.announcements.index'))
            ->assertOk()
            ->assertJsonPath('data.0.id', $announcement->id);

        // Update pengumuman
        $this->actingAs($admin)
            ->putJson(route('admin.announcements.update', $announcement), [
                'category_id' => null,
                'judul'       => 'Pemeliharaan Jaringan Kampus Diperpanjang',
                'isi'         => 'Peremajaan router diperpanjang hingga pukul 14.00 WIB.',
            ])
            ->assertOk()
            ->assertJsonPath('data.category_id', null)
            ->assertJsonPath('data.judul', 'Pemeliharaan Jaringan Kampus Diperpanjang');

        // Nonaktifkan dan aktifkan kembali
        $this->actingAs($admin)
            ->patchJson(route('admin.announcements.toggle-status', $announcement), ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->actingAs($admin)
            ->patchJson(route('admin.announcements.toggle-status', $announcement), ['is_active' => true])
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        // Hapus pengumuman
        $this->actingAs($admin)
            ->deleteJson(route('admin.announcements.destroy', $announcement))
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
    }

    public function test_broadcast_notification_is_only_sent_when_kirim_notifikasi_is_true(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $activeStudent = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $activeStaff = User::factory()->staff(2)->create(['is_active' => true]);
        $inactiveStudent = User::factory()->create(['role' => 'user', 'is_active' => false]);

        // Tanpa kirim_notifikasi -> 0 notifikasi dibuat
        $this->actingAs($admin)
            ->postJson(route('admin.announcements.store'), [
                'judul'            => 'Info Rutin Kebersihan',
                'isi'              => 'Jadwal pembersihan taman dilakukan setiap Jumat pagi.',
                'kirim_notifikasi' => false,
            ])
            ->assertStatus(201);

        $this->assertDatabaseCount('notifications', 0);

        // Dengan kirim_notifikasi = true -> hanya user aktif (selain pembuat) yang menerima
        $this->actingAs($admin)
            ->postJson(route('admin.announcements.store'), [
                'judul'            => 'Pemadaman Listrik Terjadwal',
                'isi'              => 'Listrik Gedung A dan B dipadamkan pukul 09.00-11.00 WIB.',
                'kirim_notifikasi' => true,
            ])
            ->assertStatus(201);

        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $activeStudent->id,
            'tipe'    => 'pengumuman',
            'judul'   => 'Pemadaman Listrik Terjadwal',
        ]);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $activeStaff->id,
            'tipe'    => 'pengumuman',
        ]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $inactiveStudent->id]);
        $this->assertDatabaseMissing('notifications', ['user_id' => $admin->id]);
    }

    public function test_public_announcements_api_and_dashboard_only_expose_active_announcements(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $student = User::factory()->create(['role' => 'user']);
        $itCategory = Category::where('kode', 'IT')->firstOrFail();

        $baseTime = Carbon::parse('2026-11-27 05:00:00');
        for ($i = 1; $i <= 4; $i++) {
            $item = Announcement::create([
                'category_id' => $i === 4 ? $itCategory->id : null,
                'judul'       => "Pengumuman Aktif #{$i}",
                'isi'         => "Isi pengumuman aktif ke-{$i} untuk civitas.",
                'is_active'   => true,
                'created_by'  => $admin->id,
            ]);
            $item->timestamps = false;
            $item->forceFill([
                'created_at' => $baseTime->copy()->addMinutes($i),
                'updated_at' => $baseTime->copy()->addMinutes($i),
            ])->saveQuietly();
        }

        Announcement::create([
            'category_id' => null,
            'judul'       => 'Pengumuman Nonaktif Tersembunyi',
            'isi'         => 'Tidak boleh muncul di API publik maupun Dashboard.',
            'is_active'   => false,
            'created_by'  => $admin->id,
        ]);

        // Public API: hanya 4 aktif, terurut terbaru, dukung filter kategori
        $this->getJson('/api/v1/announcements')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.judul', 'Pengumuman Aktif #4')
            ->assertDontSee('Pengumuman Nonaktif Tersembunyi');

        $this->getJson('/api/v1/announcements?kategori=IT')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.judul', 'Pengumuman Aktif #4');

        // Dashboard meneruskan 3 pengumuman aktif terbaru
        $dashResp = $this->actingAs($student)->get(route('dashboard'));
        $dashResp->assertOk()
            ->assertViewHas('announcements', function ($items): bool {
                $titles = $items->pluck('judul')->all();

                return $items->count() === 3
                    && $titles === [
                        'Pengumuman Aktif #4',
                        'Pengumuman Aktif #3',
                        'Pengumuman Aktif #2',
                    ];
            });
    }
}
