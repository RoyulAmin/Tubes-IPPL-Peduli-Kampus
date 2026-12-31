<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Category;
use App\Models\ComplaintTicket;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regresi antarmuka Blade untuk Info Kampus (Dashboard), manajemen pengumuman Super Admin,
 * navigasi admin, serta perbaikan tampilan tombol Tangani dan input pencarian feed.
 * Seluruh data dibuat di SQLite in-memory (RefreshDatabase).
 */
final class AnnouncementFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class]);
    }

    private function makeAnnouncement(User $creator, array $overrides = [], ?Carbon $createdAt = null): Announcement
    {
        $announcement = Announcement::create(array_merge([
            'category_id' => null,
            'judul'       => 'Pengumuman Uji',
            'isi'         => 'Isi pengumuman uji untuk civitas akademika.',
            'is_active'   => true,
            'created_by'  => $creator->id,
        ], $overrides));

        if ($createdAt !== null) {
            $announcement->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();
        }

        return $announcement;
    }

    public function test_dashboard_renders_info_kampus_with_category_fallback_and_date_for_every_role(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $itCategory = Category::where('kode', 'IT')->firstOrFail();

        $this->makeAnnouncement($admin, [
            'category_id' => $itCategory->id,
            'judul'       => 'Pemeliharaan Jaringan TelU-Secure',
            'isi'         => "Akses WiFi terputus sementara.\nMohon maaf atas ketidaknyamanannya.",
        ], Carbon::parse('2026-11-20 08:00:00'));
        $this->makeAnnouncement($admin, [
            'judul' => 'Libur Nasional Akhir Tahun',
            'isi'   => 'Perkuliahan ditiadakan pada 25 Desember.',
        ], Carbon::parse('2026-11-21 08:00:00'));
        $this->makeAnnouncement($admin, [
            'judul'     => 'Pengumuman Draf Tersembunyi',
            'is_active' => false,
        ]);

        $actors = [
            User::factory()->create(['role' => 'user']),
            User::factory()->staff($itCategory->id)->create(),
            $admin,
        ];

        foreach ($actors as $actor) {
            $response = $this->actingAs($actor)->get(route('dashboard'));

            $response->assertOk()
                ->assertSee('Info Kampus')
                ->assertSee('id="judul-info-kampus"', false)
                ->assertSee('Pemeliharaan Jaringan TelU-Secure')
                ->assertSee('Libur Nasional Akhir Tahun')
                ->assertSee($itCategory->nama)
                ->assertSee('>Umum</span>', false)
                ->assertSee('20 Nov 2026')
                ->assertSee('datetime="2026-11-21"', false)
                ->assertSee('data-expand-toggle', false)
                ->assertSee('whitespace-pre-line', false)
                ->assertDontSee('Pengumuman Draf Tersembunyi');

            // Urutan dari backend (terbaru lebih dulu) dipertahankan.
            $response->assertSeeInOrder(['Libur Nasional Akhir Tahun', 'Pemeliharaan Jaringan TelU-Secure']);
        }
    }

    public function test_dashboard_hides_info_kampus_when_no_active_announcement_exists(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $student = User::factory()->create(['role' => 'user']);
        $this->makeAnnouncement($admin, ['judul' => 'Hanya Nonaktif', 'is_active' => false]);

        $this->actingAs($student)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Info Kampus')
            ->assertDontSee('Hanya Nonaktif')
            ->assertSee('Pengaduan terbaru Anda');
    }

    public function test_dashboard_escapes_announcement_content(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $student = User::factory()->create(['role' => 'user']);

        // Disimpan langsung (melewati strip_tags pada Form Request) untuk menguji escaping tampilan.
        $this->makeAnnouncement($admin, [
            'judul' => 'Judul <b>Tebal</b>',
            'isi'   => 'Isi <script>alert("xss")</script> berbahaya',
        ]);

        $this->actingAs($student)->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertDontSee('<b>Tebal</b>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false)
            ->assertSee('Judul &lt;b&gt;Tebal&lt;/b&gt;', false);
    }

    public function test_announcement_management_page_renders_controller_data_and_form_contracts(): void
    {
        $admin = User::factory()->superAdmin()->create(['nama' => 'Admin Pengumuman Uji']);
        $itCategory = Category::where('kode', 'IT')->firstOrFail();
        $retiredCategory = Category::where('kode', '!=', 'IT')->orderBy('id')->firstOrFail();
        $retiredCategory->update(['is_active' => false]);

        $general = $this->makeAnnouncement($admin, ['judul' => 'Pengumuman Umum Kampus', 'isi' => 'Isi <i>miring</i> umum.']);
        $legacy = $this->makeAnnouncement($admin, [
            'judul'       => 'Pengumuman Kategori Lama',
            'category_id' => $retiredCategory->id,
            'is_active'   => false,
        ]);
        $this->makeAnnouncement($admin, ['judul' => 'Pengumuman IT Aktif', 'category_id' => $itCategory->id]);

        $response = $this->actingAs($admin)->get(route('admin.announcements.index'));

        $response->assertOk()
            ->assertViewIs('admin.announcements.index')
            ->assertSee('Pengumuman Kampus')
            ->assertSee('Pengumuman Umum Kampus')
            ->assertSee('Pengumuman Kategori Lama')
            ->assertSee('Admin Pengumuman Uji')
            ->assertSee('>Umum</span>', false)
            ->assertSee('Kategori nonaktif')
            ->assertSee('Isi &lt;i&gt;miring&lt;/i&gt; umum.', false)
            ->assertDontSee('Isi <i>miring</i>', false)
            // Tambah: POST store, csrf, field sesuai kontrak, checkbox notifikasi tidak tercentang.
            ->assertSee('action="' . route('admin.announcements.store') . '"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="judul"', false)
            ->assertSee('name="category_id"', false)
            ->assertSee('name="isi"', false)
            ->assertSee('maxlength="5000"', false)
            ->assertSee('Kirim juga sebagai notifikasi lonceng ke seluruh pengguna aktif')
            // Ubah: PUT update, kategori nonaktif tetap terpilih dengan penanda.
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('data-dialog-action="' . route('admin.announcements.update', $general) . '"', false)
            ->assertSee($retiredCategory->nama . ' (nonaktif)')
            // Status: PATCH dengan nilai kebalikan.
            ->assertSee('action="' . route('admin.announcements.toggle-status', $general) . '"', false)
            ->assertSee('action="' . route('admin.announcements.toggle-status', $legacy) . '"', false)
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('name="is_active" value="0"', false)
            ->assertSee('name="is_active" value="1"', false)
            // Hapus: DELETE lewat dialog konfirmasi.
            ->assertSee('id="dialog-hapus-pengumuman"', false)
            ->assertSee('name="_method" value="DELETE"', false)
            ->assertSee('data-dialog-action="' . route('admin.announcements.destroy', $general) . '"', false);

        $html = $response->getContent();

        // Checkbox notifikasi hanya ada satu (formulir tambah), bernilai 1, dan tidak tercentang.
        $this->assertSame(1, substr_count($html, 'name="kirim_notifikasi"'));
        $this->assertMatchesRegularExpression('/<input type="checkbox" id="pengumuman-kirim-notifikasi" name="kirim_notifikasi" value="1"[^>]*>/', $html);
        preg_match('/<input type="checkbox" id="pengumuman-kirim-notifikasi"[^>]*>/', $html, $checkbox);
        $this->assertStringNotContainsString('checked', $checkbox[0]);

        // Formulir ubah tidak memuat checkbox notifikasi.
        $editDialog = substr($html, (int) strpos($html, 'id="dialog-ubah-pengumuman"'));
        $editDialog = substr($editDialog, 0, (int) strpos($editDialog, '</dialog>'));
        $this->assertStringNotContainsString('kirim_notifikasi', $editDialog);
    }

    public function test_management_page_shows_empty_state_and_filter_empty_state(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->get(route('admin.announcements.index'))
            ->assertOk()
            ->assertSee('Belum ada pengumuman');

        $this->makeAnnouncement($admin, ['judul' => 'Pengumuman Jadwal Ujian']);

        $this->actingAs($admin)->get(route('admin.announcements.index', ['q' => 'tidak-ada-yang-cocok']))
            ->assertOk()
            ->assertSee('Tidak ada pengumuman yang cocok')
            ->assertDontSee('Pengumuman Jadwal Ujian');
    }

    public function test_superadmin_navigation_shows_pengumuman_with_active_state_only_for_superadmin(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $student = User::factory()->create(['role' => 'user']);
        $staff = User::factory()->staff(1)->create();
        $link = 'href="' . route('admin.announcements.index') . '"';

        $page = $this->actingAs($admin)->get(route('admin.announcements.index'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<a href="' . preg_quote(route('admin.announcements.index'), '/') . '"\s+aria-current="page"/', $page);
        // Sidebar desktop dan menu "Lainnya" mobile.
        $this->assertGreaterThanOrEqual(2, substr_count($page, $link));

        $dashboard = $this->actingAs($admin)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString($link, $dashboard);
        $this->assertDoesNotMatchRegularExpression('/<a href="' . preg_quote(route('admin.announcements.index'), '/') . '"\s+aria-current="page"/', $dashboard);

        foreach ([$student, $staff] as $actor) {
            $this->actingAs($actor)->get(route('dashboard'))
                ->assertOk()
                ->assertDontSee($link, false);
        }
    }

    public function test_non_superadmin_cannot_open_or_submit_announcement_management_via_web(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $announcement = $this->makeAnnouncement($admin);
        $student = User::factory()->create(['role' => 'user']);
        $staff = User::factory()->staff(1)->create();

        foreach ([$student, $staff] as $actor) {
            $this->actingAs($actor)->get(route('admin.announcements.index'))->assertForbidden();
            $this->actingAs($actor)->post(route('admin.announcements.store'), [
                'judul' => 'Pengumuman Ilegal', 'isi' => 'Tidak boleh tersimpan.', 'kirim_notifikasi' => '1',
            ])->assertForbidden();
            $this->actingAs($actor)->put(route('admin.announcements.update', $announcement), [
                'judul' => 'Diubah Ilegal', 'isi' => 'Tidak boleh tersimpan.',
            ])->assertForbidden();
            $this->actingAs($actor)->patch(route('admin.announcements.toggle-status', $announcement), ['is_active' => '0'])->assertForbidden();
            $this->actingAs($actor)->delete(route('admin.announcements.destroy', $announcement))->assertForbidden();
        }

        auth()->logout();
        $this->get(route('admin.announcements.index'))->assertRedirect(route('login'));

        $this->assertDatabaseCount('announcements', 1);
        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseHas('announcements', ['id' => $announcement->id, 'judul' => 'Pengumuman Uji', 'is_active' => true]);
    }

    public function test_web_create_sends_notifications_only_when_checkbox_value_is_submitted(): void
    {
        $admin = User::factory()->superAdmin()->create();
        User::factory()->count(2)->create(['role' => 'user']);
        $itCategory = Category::where('kode', 'IT')->firstOrFail();

        // Checkbox tidak dicentang: field tidak terkirim sama sekali.
        $this->actingAs($admin)->post(route('admin.announcements.store'), [
            '_dialog'     => 'create-announcement',
            'judul'       => 'Tanpa Notifikasi Lonceng',
            'category_id' => '',
            'isi'         => 'Hanya tampil di Info Kampus.',
        ])->assertRedirect(route('admin.announcements.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('announcements', ['judul' => 'Tanpa Notifikasi Lonceng', 'category_id' => null, 'is_active' => true]);
        $this->assertDatabaseCount('notifications', 0);

        // Checkbox dicentang: nilai "1".
        $this->actingAs($admin)->post(route('admin.announcements.store'), [
            '_dialog'          => 'create-announcement',
            'judul'            => 'Dengan Notifikasi Lonceng',
            'category_id'      => (string) $itCategory->id,
            'isi'              => 'Disebarkan ke seluruh pengguna aktif.',
            'kirim_notifikasi' => '1',
        ])->assertRedirect(route('admin.announcements.index'));

        $this->assertDatabaseHas('announcements', ['judul' => 'Dengan Notifikasi Lonceng', 'category_id' => $itCategory->id]);
        $this->assertDatabaseCount('notifications', 2);
        $this->assertDatabaseMissing('notifications', ['user_id' => $admin->id]);

        $this->actingAs($admin)->get(route('admin.announcements.index'))
            ->assertOk()
            ->assertSee('Pengumuman berhasil diterbitkan.');
    }

    public function test_failed_create_reopens_create_dialog_with_errors_and_old_input_only(): void
    {
        $admin = User::factory()->superAdmin()->create();
        User::factory()->create(['role' => 'user']);

        // Alur nyata: halaman dibuka lebih dulu, lalu formulir dikirim.
        $this->actingAs($admin)->get(route('admin.announcements.index'))->assertOk();
        $this->actingAs($admin)
            ->from(route('admin.announcements.index'))
            ->post(route('admin.announcements.store'), [
                '_dialog'          => 'create-announcement',
                'judul'            => 'Ab',
                'isi'              => 'Isi yang tetap dipertahankan.',
                'kirim_notifikasi' => '1',
            ])
            // Galat diverifikasi pada halaman berikutnya (assertSessionHasErrors mengonsumsi flash galat).
            ->assertRedirect(route('admin.announcements.index'));

        $this->assertDatabaseCount('announcements', 0);
        $this->assertDatabaseCount('notifications', 0);

        $html = $this->actingAs($admin)->get(route('admin.announcements.index'))
            ->assertOk()
            ->assertSee('Judul pengumuman minimal 3 karakter.')
            ->assertSee('Pengumuman belum tersimpan. Periksa isian yang ditandai.')
            ->assertSee('Isi yang tetap dipertahankan.')
            ->getContent();

        $this->assertMatchesRegularExpression('/<dialog id="dialog-tambah-pengumuman"[^>]*data-dialog-autoopen/', $html);
        $this->assertDoesNotMatchRegularExpression('/<dialog id="dialog-ubah-pengumuman"[^>]*data-dialog-autoopen/', $html);
        // Pilihan notifikasi yang sudah dicentang dipertahankan setelah gagal validasi.
        preg_match('/<input type="checkbox" id="pengumuman-kirim-notifikasi"[^>]*>/', $html, $checkbox);
        $this->assertStringContainsString('checked', $checkbox[0]);
    }

    public function test_failed_edit_reopens_edit_dialog_for_the_target_and_rejects_inactive_category(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $retiredCategory = Category::where('kode', 'IT')->firstOrFail();
        $announcement = $this->makeAnnouncement($admin, ['judul' => 'Pengumuman Kategori Pensiun', 'category_id' => $retiredCategory->id]);
        $retiredCategory->update(['is_active' => false]);

        $this->actingAs($admin)->get(route('admin.announcements.index'))->assertOk();

        // Menyimpan ulang dengan kategori nonaktif ditolak server; kategori lama tidak tertimpa.
        $this->actingAs($admin)
            ->from(route('admin.announcements.index'))
            ->put(route('admin.announcements.update', $announcement), [
                '_dialog'     => 'edit-announcement',
                '_target'     => (string) $announcement->id,
                'judul'       => 'Pengumuman Kategori Pensiun',
                'category_id' => (string) $retiredCategory->id,
                'isi'         => 'Isi pengumuman uji untuk civitas akademika.',
            ])
            // Galat diverifikasi pada halaman berikutnya (assertSessionHasErrors mengonsumsi flash galat).
            ->assertRedirect(route('admin.announcements.index'));

        $this->assertDatabaseHas('announcements', ['id' => $announcement->id, 'category_id' => $retiredCategory->id]);

        $html = $this->actingAs($admin)->get(route('admin.announcements.index'))
            ->assertOk()
            ->assertSee('Kategori pengumuman tidak aktif atau tidak ditemukan.')
            ->getContent();

        $this->assertMatchesRegularExpression('/<dialog id="dialog-ubah-pengumuman"[^>]*data-dialog-autoopen/', $html);
        $this->assertDoesNotMatchRegularExpression('/<dialog id="dialog-tambah-pengumuman"[^>]*data-dialog-autoopen/', $html);
        $this->assertStringContainsString('action="' . route('admin.announcements.update', $announcement) . '"', $html);
        $this->assertMatchesRegularExpression('/<option value="' . $retiredCategory->id . '" selected>[^<]*\(nonaktif\)/', $html);

        // Perubahan sah ke kategori Umum.
        $this->actingAs($admin)->put(route('admin.announcements.update', $announcement), [
            'judul'       => 'Pengumuman Kategori Diperbarui',
            'category_id' => '',
            'isi'         => 'Isi pengumuman setelah diperbarui.',
        ])->assertRedirect(route('admin.announcements.index'))->assertSessionHas('success', 'Pengumuman berhasil diperbarui.');

        $this->assertDatabaseHas('announcements', ['id' => $announcement->id, 'judul' => 'Pengumuman Kategori Diperbarui', 'category_id' => null]);
    }

    public function test_web_toggle_and_delete_follow_form_contracts(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $announcement = $this->makeAnnouncement($admin, ['judul' => 'Pengumuman Siklus Hidup']);

        $this->actingAs($admin)->patch(route('admin.announcements.toggle-status', $announcement), ['is_active' => '0'])
            ->assertRedirect(route('admin.announcements.index'))
            ->assertSessionHas('success', 'Status pengumuman berhasil diperbarui.');
        $this->assertDatabaseHas('announcements', ['id' => $announcement->id, 'is_active' => false]);

        $this->actingAs($admin)->get(route('admin.announcements.index'))
            ->assertOk()
            ->assertSee('Aktifkan Pengumuman Siklus Hidup');

        $this->actingAs($admin)->patch(route('admin.announcements.toggle-status', $announcement), ['is_active' => '1'])
            ->assertRedirect(route('admin.announcements.index'));
        $this->assertDatabaseHas('announcements', ['id' => $announcement->id, 'is_active' => true]);

        $this->actingAs($admin)->delete(route('admin.announcements.destroy', $announcement))
            ->assertRedirect(route('admin.announcements.index'))
            ->assertSessionHas('success', 'Pengumuman berhasil dihapus.');
        $this->assertDatabaseMissing('announcements', ['id' => $announcement->id]);
    }

    public function test_officer_action_column_and_feed_search_input_spacing(): void
    {
        $this->seed([ServiceSeeder::class]);
        $staff = User::factory()->staff(2)->create();
        $student = User::factory()->create(['role' => 'user']);
        ComplaintTicket::create([
            'kode_tiket'    => 'TKT-20261127-UIX1',
            'user_id'       => $student->id,
            'service_id'    => Service::where('category_id', 2)->firstOrFail()->id,
            'detail_lokasi' => 'Gedung A Lantai 2',
            'judul'         => 'Proyektor ruang kelas tidak menyala',
            'deskripsi'     => 'Proyektor tidak menampilkan gambar sejak pagi.',
            'prioritas'     => 'sedang',
            'status'        => 'diproses',
            'is_anonymous'  => false,
        ]);

        // Kolom aksi tabel petugas memiliki ruang yang cukup untuk "Tangani" + chevron tanpa terpotong,
        // dan tabel dapat digulir horizontal alih-alih menekan kolom judul pada layar sempit.
        $officer = $this->actingAs($staff)->get(route('petugas.pengaduan.index'))
            ->assertOk()
            ->assertSee('Tangani pengaduan TKT-20261127-UIX1')
            ->getContent();
        $this->assertStringContainsString('<th scope="col" class="w-36 px-5 py-3"><span class="sr-only">Aksi</span></th>', $officer);
        $this->assertStringContainsString('overflow-x-auto rounded-2xl border border-line bg-surface shadow-card lg:block', $officer);
        $this->assertMatchesRegularExpression('/aria-label="Tangani pengaduan TKT-20261127-UIX1"/', $officer);
        $this->assertMatchesRegularExpression('/class="inline-flex min-h-9 items-center gap-1 whitespace-nowrap rounded-lg px-2\.5[^"]*"\s+aria-label="Tangani pengaduan/', $officer);

        // Input pencarian feed: tampilan native search dinetralkan dan ruang kiri untuk ikon.
        foreach ([null, $staff] as $actor) {
            if ($actor === null) {
                auth()->logout();
            }
            $request = $actor ? $this->actingAs($actor) : $this;
            $html = $request->get(route('feed.index', ['q' => 'Judul atau kode tiket']))->assertOk()->getContent();
            $this->assertMatchesRegularExpression('/<input type="search" id="q" name="q" value="Judul atau kode tiket"[^>]*class="[^"]*appearance-none[^"]*pl-10[^"]*"/', $html);
            $this->assertMatchesRegularExpression('/<svg[^>]*class="[^"]*pointer-events-none absolute left-3 top-1\/2[^"]*-translate-y-1\/2/', $html);
        }
    }
}
