<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AiClassification;
use App\Models\Category;
use App\Models\ComplaintTicket;
use App\Models\Location;
use App\Models\RequestLog;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Integrasi Blade fase 2: registrasi, profil, feed publik, navigasi, komentar mahasiswa,
 * aksi lanjutan petugas, dan portal Super Admin. Berjalan di SQLite in-memory (phpunit.xml).
 */
final class FrontendFeatureIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, LocationSeeder::class, ServiceSeeder::class]);
    }

    private function serviceIn(string $kode): Service
    {
        return Service::whereHas('category', static fn ($q) => $q->where('kode', $kode))->orderBy('id')->firstOrFail();
    }

    private function ticket(User $owner, string $kode, string $status, array $extra = []): ComplaintTicket
    {
        return ComplaintTicket::create(array_merge([
            'kode_tiket'    => $kode,
            'user_id'       => $owner->id,
            'service_id'    => $this->serviceIn('IT')->id,
            'location_id'   => Location::query()->value('id'),
            'detail_lokasi' => 'Dekat tangga',
            'judul'         => 'Judul ' . $kode,
            'deskripsi'     => 'Deskripsi publik ' . $kode,
            'prioritas'     => 'sedang',
            'status'        => $status,
            'is_anonymous'  => false,
        ], $extra));
    }

    /**
     * Data detail petugas sesuai bentuk OfficerComplaintController@show, ditambah kontrak yang diusulkan
     * (raw_status dan $categories) untuk memverifikasi tampilan saat backend menyediakannya.
     */
    private function officerViewData(string $kode, string $status, ?string $rawStatus, bool $withCategories, bool $withAi = true): array
    {
        $pengaduan = (object) [
            'kode'        => $kode,
            'judul'       => 'Proyektor rusak',
            'kategori'    => Category::where('kode', 'IT')->value('nama'),
            'subkategori' => $this->serviceIn('IT')->nama,
            'waktu'       => '26 Nov 2026, 10.00 WIB',
            'status'      => $status,
            'pelapor'     => 'Mahasiswa Uji',
            'anonim'      => false,
            'lokasi'      => 'Gedung A',
            'deskripsi'   => 'Deskripsi',
            'ai'          => $withAi ? (object) [
                'kategori' => 'Teknologi Informasi', 'layanan' => 'Jaringan', 'prioritas' => 'tinggi',
                'review_status' => 'menunggu', 'confidence' => 87,
            ] : null,
            'lampiran'    => [],
            'riwayat'     => [],
        ];
        if ($rawStatus !== null) {
            $pengaduan->raw_status = $rawStatus;
        }

        $data = ['pengaduan' => $pengaduan];
        if ($withCategories) {
            $data['categories'] = Category::aktif()
                ->with(['services' => static fn ($q) => $q->aktif()->orderBy('id')])
                ->orderBy('id')
                ->get();
        }

        return $data;
    }

    // ---------------------------------------------------------------- Registrasi

    public function test_register_page_renders_form_contract_and_login_links_to_it(): void
    {
        $this->get(route('login'))->assertOk()->assertSee(route('register'), false);

        $this->get(route('register'))
            ->assertOk()
            ->assertViewIs('login.register')
            ->assertSee('action="' . route('register.process') . '"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="nama"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="nim_nip"', false)
            ->assertSee('name="no_hp"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('autocomplete="new-password"', false)
            ->assertSee('@student.telkomuniversity.ac.id')
            ->assertSee(route('login'), false);
    }

    public function test_failed_registration_keeps_safe_old_input_and_never_repopulates_password(): void
    {
        $this->from(route('register'))
            ->post(route('register.process'), [
                'nama'                  => 'Calon Mahasiswa',
                'email'                 => 'calon@gmail.com',
                'nim_nip'               => '1301229999',
                'password'              => 'RahasiaSekali123',
                'password_confirmation' => 'RahasiaSekali123',
            ])
            ->assertRedirect(route('register'));

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('value="Calon Mahasiswa"', false)
            ->assertSee('value="calon@gmail.com"', false)
            ->assertSee('Registrasi wajib menggunakan email mahasiswa @student.telkomuniversity.ac.id.')
            ->assertDontSee('RahasiaSekali123');

        $this->assertDatabaseMissing('users', ['email' => 'calon@gmail.com']);
    }

    // ---------------------------------------------------------------- Profil

    public function test_profile_page_has_independent_profile_and_password_forms_for_every_role(): void
    {
        $users = [
            User::factory()->create(),
            User::factory()->staff(Category::where('kode', 'IT')->value('id'))->create(),
            User::factory()->superAdmin()->create(),
        ];

        foreach ($users as $user) {
            $response = $this->actingAs($user)->get(route('profil.show'))->assertOk();
            $html = $response->getContent();

            $response->assertSee('action="' . route('profil.update') . '"', false)
                ->assertSee('action="' . route('profil.password.update') . '"', false)
                ->assertSee('name="nama"', false)
                ->assertSee('name="no_hp"', false)
                ->assertSee('name="current_password"', false)
                ->assertSee('name="password_confirmation"', false)
                ->assertSee($user->email)
                ->assertDontSee($user->password);

            $this->assertSame(2, substr_count($html, 'name="_method" value="PUT"'));
            // Email, NIM/NIP, peran, dan divisi hanya baca: tidak ada input yang dapat dikirim.
            $this->assertStringNotContainsString('name="email"', $html);
            $this->assertStringNotContainsString('name="nim_nip"', $html);
            $this->assertStringNotContainsString('name="role"', $html);
            $this->assertStringNotContainsString('name="category_id"', $html);
        }
    }

    public function test_profile_validation_errors_are_shown_without_password_leakage(): void
    {
        $student = User::factory()->create(['nama' => 'Nama Lama']);

        $this->actingAs($student)->from(route('profil.show'))
            ->put(route('profil.password.update'), [
                'current_password'      => 'SalahTotal999',
                'password'              => 'BaruSekali123',
                'password_confirmation' => 'BaruSekali123',
            ])
            ->assertRedirect(route('profil.show'));

        $this->actingAs($student)->get(route('profil.show'))
            ->assertOk()
            ->assertSee('Password saat ini tidak sesuai.')
            ->assertSee('Password belum diperbarui.')
            ->assertDontSee('Profil belum tersimpan.')
            ->assertDontSee('SalahTotal999')
            ->assertDontSee('BaruSekali123');

        $this->actingAs($student)->from(route('profil.show'))
            ->put(route('profil.update'), ['nama' => 'Nama Baru Mahasiswa', 'no_hp' => '081234567890'])
            ->assertRedirect(route('profil.show'));

        $this->actingAs($student)->get(route('profil.show'))
            ->assertSee('Profil Anda berhasil diperbarui.')
            ->assertSee('value="Nama Baru Mahasiswa"', false);
    }

    // ---------------------------------------------------------------- Feed publik & privasi

    public function test_guest_can_browse_public_feed_with_anonymous_privacy_and_guest_navigation(): void
    {
        $reporter = User::factory()->create([
            'nama'    => 'Rahasia Pelapor Anonim',
            'email'   => 'rahasia.anon@student.telkomuniversity.ac.id',
            'nim_nip' => '9999000011',
        ]);
        $this->ticket($reporter, 'TKT-FE-ANON', 'diproses', ['is_anonymous' => true]);
        $this->ticket($reporter, 'TKT-FE-HIDE', 'diajukan', ['judul' => 'Belum publik sama sekali']);

        $response = $this->get(route('feed.index'))->assertOk()->assertViewIs('feed.index');

        $response->assertSee('TKT-FE-ANON')
            ->assertSee('Anonim')
            ->assertSee(route('feed.show', 'TKT-FE-ANON'), false)
            ->assertDontSee('Belum publik sama sekali')
            ->assertDontSee('Rahasia Pelapor Anonim')
            ->assertDontSee('rahasia.anon@student.telkomuniversity.ac.id')
            ->assertDontSee('9999000011')
            // Navigasi tamu: tautan masuk/daftar, tanpa menu portal terautentikasi.
            ->assertSee(route('login'), false)
            ->assertSee(route('register'), false)
            ->assertDontSee(route('notifikasi.index'), false)
            ->assertDontSee(route('profil.show'), false)
            ->assertDontSee('Kelola Pengguna');
    }

    public function test_public_feed_detail_hides_identity_internal_notes_and_attachments(): void
    {
        $reporter = User::factory()->create([
            'nama'    => 'Identitas Tersembunyi',
            'email'   => 'tersembunyi@student.telkomuniversity.ac.id',
            'nim_nip' => '8888777766',
        ]);
        $ticket = $this->ticket($reporter, 'TKT-FE-DTL', 'selesai', ['is_anonymous' => true]);
        $ticket->attachments()->create([
            'uploaded_by' => $reporter->id, 'tipe_lampiran' => 'pelapor', 'file_name' => 'LAMPIRAN_PRIVAT.jpg',
            'file_path' => 'attachments/x/privat.jpg', 'file_type' => 'image/jpeg', 'file_ext' => 'jpg', 'file_size' => 10, 'created_at' => now(),
        ]);
        RequestLog::catat($ticket->id, $reporter->id, 'dibuat', 'PUBLIK_LOG_TERLIHAT', null, 'diajukan');
        RequestLog::catat($ticket->id, null, 'catatan_internal', 'INTERNAL_RAHASIA_PETUGAS', 'diproses', 'diproses', null, true);

        $this->get(route('feed.show', 'TKT-FE-DTL'))
            ->assertOk()
            ->assertViewIs('feed.show')
            ->assertSee('Anonim')
            ->assertSee('PUBLIK_LOG_TERLIHAT')
            ->assertDontSee('INTERNAL_RAHASIA_PETUGAS')
            ->assertDontSee('LAMPIRAN_PRIVAT.jpg')
            ->assertDontSee('Identitas Tersembunyi')
            ->assertDontSee('tersembunyi@student.telkomuniversity.ac.id')
            ->assertDontSee('8888777766');

        $hidden = $this->ticket($reporter, 'TKT-FE-NOPE', 'ditolak');
        $this->get(route('feed.show', $hidden->kode_tiket))->assertNotFound();
    }

    public function test_feed_shows_non_anonymous_reporter_name_and_preserves_filters(): void
    {
        $reporter = User::factory()->create(['nama' => 'Nama Pelapor Terbuka']);
        $this->ticket($reporter, 'TKT-FE-OPEN', 'selesai', ['judul' => 'Lampu koridor mati']);

        $this->get(route('feed.index', ['status' => 'selesai', 'kategori' => 'IT', 'q' => 'Lampu']))
            ->assertOk()
            ->assertSee('Nama Pelapor Terbuka')
            ->assertSee('Lampu koridor mati')
            ->assertSee('Filter aktif:')
            ->assertSee('Hapus semua filter');

        $this->get(route('feed.index', ['status' => 'ditutup']))
            ->assertOk()
            ->assertSee('Tidak ada pengaduan yang cocok')
            ->assertDontSee('Lampu koridor mati');
    }

    public function test_feed_is_accessible_to_every_authenticated_role_with_feed_navigation(): void
    {
        $users = [
            User::factory()->create(),
            User::factory()->staff(Category::where('kode', 'IT')->value('id'))->create(),
            User::factory()->superAdmin()->create(),
        ];

        foreach ($users as $user) {
            $this->actingAs($user)->get(route('feed.index'))
                ->assertOk()
                ->assertSee('Feed Publik')
                ->assertSee(route('feed.index'), false)
                ->assertSee(route('profil.show'), false);
        }
    }

    // ---------------------------------------------------------------- Navigasi berbasis role

    public function test_role_based_navigation_keeps_fab_and_hides_admin_links_from_other_roles(): void
    {
        $student = User::factory()->create();
        $html = $this->actingAs($student)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('aria-label="Buat Pengaduan"', $html);
        $this->assertStringContainsString('id="menu-lainnya"', $html);
        $this->assertStringContainsString('aria-controls="menu-lainnya"', $html);
        $this->assertStringContainsString(route('notifikasi.index'), $html);
        $this->assertStringNotContainsString(route('admin.users.index'), $html);
        $this->assertStringNotContainsString('href="#"', $html);

        $officer = User::factory()->staff(Category::where('kode', 'IT')->value('id'))->create();
        $html = $this->actingAs($officer)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringNotContainsString('aria-label="Buat Pengaduan"', $html);
        $this->assertStringNotContainsString('id="menu-lainnya"', $html);
        $this->assertStringContainsString(route('feed.index'), $html);
        $this->assertStringNotContainsString(route('admin.analytics'), $html);

        $admin = User::factory()->superAdmin()->create();
        $html = $this->actingAs($admin)->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('Portal Utama', $html);
        $this->assertStringContainsString('Administrasi', $html);
        $this->assertStringContainsString('id="menu-lainnya"', $html);
        foreach (['admin.analytics', 'admin.users.index', 'admin.categories.index', 'admin.services.index', 'admin.locations.index'] as $routeName) {
            $this->assertStringContainsString(route($routeName), $html);
        }
        $this->assertStringNotContainsString('aria-label="Buat Pengaduan"', $html);
    }

    // ---------------------------------------------------------------- Komentar mahasiswa

    public function test_student_comment_form_only_for_active_statuses_and_comment_appears_in_timeline(): void
    {
        $student = User::factory()->create();
        $active = $this->ticket($student, 'TKT-FE-CMT', 'diproses');
        $done = $this->ticket($student, 'TKT-FE-DON', 'selesai');

        $this->actingAs($student)->get(route('pengaduan.show', $active->kode_tiket))
            ->assertOk()
            ->assertSee('action="' . route('pengaduan.comment', $active->kode_tiket) . '"', false)
            ->assertSee('name="pesan"', false)
            ->assertSee('maxlength="1000"', false)
            ->assertSee('data-counter-for="pesan"', false);

        $this->actingAs($student)->get(route('pengaduan.show', $done->kode_tiket))
            ->assertOk()
            ->assertDontSee(route('pengaduan.comment', $done->kode_tiket), false);

        $this->actingAs($student)->from(route('pengaduan.show', $active->kode_tiket))
            ->post(route('pengaduan.comment', $active->kode_tiket), ['pesan' => 'ab'])
            ->assertSessionHasErrors('pesan');

        $this->actingAs($student)
            ->post(route('pengaduan.comment', $active->kode_tiket), ['pesan' => 'KOMENTAR_TINDAK_LANJUT_UJI'])
            ->assertRedirect(route('pengaduan.show', $active->kode_tiket));

        $this->actingAs($student)->get(route('pengaduan.show', $active->kode_tiket))
            ->assertSee('Komentar Anda berhasil ditambahkan.')
            ->assertSee('KOMENTAR_TINDAK_LANJUT_UJI')
            ->assertSee('Komentar mahasiswa');
    }

    // ---------------------------------------------------------------- Aksi lanjutan petugas

    public function test_officer_detail_controller_exposes_raw_status_and_active_category_options(): void
    {
        $student = User::factory()->create();
        $officer = User::factory()->staff(Category::where('kode', 'IT')->value('id'))->create();
        $ticket = $this->ticket($student, 'TKT-FE-OFC', 'selesai');
        AiClassification::create([
            'request_id' => $ticket->id, 'model_name' => 'indobert-test', 'predicted_category_id' => Category::where('kode', 'IT')->value('id'),
            'predicted_priority' => 'tinggi', 'confidence' => 0.91, 'review_status' => 'menunggu', 'created_at' => now(),
        ]);

        $response = $this->actingAs($officer)->get(route('petugas.pengaduan.show', $ticket->kode_tiket))
            ->assertOk()
            ->assertViewHas('pengaduan', static fn (object $p): bool => $p->raw_status === 'selesai' && $p->status === 'selesai')
            ->assertViewHas('categories', static fn ($categories): bool => $categories instanceof EloquentCollection
                && $categories->isNotEmpty()
                && $categories->every(static fn (Category $c): bool => $c->is_active && $c->relationLoaded('services'))
                && $categories->flatMap->services->every(static fn (Service $s): bool => (bool) $s->is_active));
        $html = $response->getContent();

        // Kontrak controller nyata: tutup permanen, buka kembali, koreksi AI, dan pengalihan tersedia.
        $this->assertStringContainsString('<option value="ditutup"', $html);
        $this->assertStringContainsString('Buka kembali (Diproses)', $html);
        $this->assertStringContainsString('data-confirm-when="status=ditutup"', $html);
        $this->assertStringContainsString('action="' . route('petugas.pengaduan.ai-review', $ticket->kode_tiket) . '"', $html);
        $this->assertStringContainsString('value="dikoreksi"', $html);
        $this->assertStringContainsString('name="predicted_category_id"', $html);
        $this->assertStringContainsString('id="dialog-alihkan"', $html);
        $this->assertStringContainsString('action="' . route('petugas.pengaduan.transfer', $ticket->kode_tiket) . '"', $html);
        $this->assertStringContainsString('(layanan saat ini)', $html);
        $this->assertStringContainsString('Menunggu tinjauan', $html);
    }

    public function test_officer_detail_offers_reopen_and_close_when_raw_status_is_selesai(): void
    {
        $officer = User::factory()->staff(Category::where('kode', 'IT')->value('id'))->create();

        $html = (string) $this->actingAs($officer)->withViewErrors([])
            ->view('officer.pengaduan.detail', $this->officerViewData('TKT-FE-RAW', 'selesai', 'selesai', true));

        $this->assertStringContainsString('<option value="diproses"', $html);
        $this->assertStringContainsString('Buka kembali (Diproses)', $html);
        $this->assertStringContainsString('<option value="ditutup"', $html);
        $this->assertStringContainsString('data-confirm-when="status=ditutup"', $html);
        $this->assertStringContainsString('Penutupan permanen', $html);

        $closed = (string) $this->actingAs($officer)->withViewErrors([])
            ->view('officer.pengaduan.detail', $this->officerViewData('TKT-FE-CLS', 'selesai', 'ditutup', true));

        $this->assertStringContainsString('ditutup permanen sehingga statusnya tidak dapat diubah lagi', $closed);
        $this->assertStringNotContainsString('<option value="diproses"', $closed);
        $this->assertStringNotContainsString('id="dialog-alihkan"', $closed);
    }

    public function test_ai_correction_and_transfer_forms_follow_backend_contract_when_options_are_provided(): void
    {
        $officer = User::factory()->staff(Category::where('kode', 'IT')->value('id'))->create();
        $targetService = $this->serviceIn('FAS');

        $html = (string) $this->actingAs($officer)->withViewErrors([])
            ->view('officer.pengaduan.detail', $this->officerViewData('TKT-FE-TRF', 'diproses', 'diproses', true));

        // Koreksi AI
        $this->assertStringContainsString('value="dikoreksi"', $html);
        $this->assertStringContainsString('name="predicted_category_id"', $html);
        $this->assertStringContainsString('name="predicted_service_id"', $html);
        $this->assertStringContainsString('data-filter-by="predicted_category_id"', $html);
        $this->assertStringContainsString('name="predicted_priority"', $html);

        // Pengalihan
        $this->assertStringContainsString('id="dialog-alihkan"', $html);
        $this->assertStringContainsString('action="' . route('petugas.pengaduan.transfer', 'TKT-FE-TRF') . '"', $html);
        $this->assertStringContainsString('name="service_id"', $html);
        $this->assertStringContainsString('value="' . $targetService->id . '"', $html);
        $this->assertStringContainsString('name="alasan"', $html);
        $this->assertStringContainsString('maxlength="500"', $html);
        $this->assertStringContainsString('(layanan saat ini)', $html);

        $rejected = (string) $this->actingAs($officer)->withViewErrors([])
            ->view('officer.pengaduan.detail', $this->officerViewData('TKT-FE-REJ', 'ditolak', 'ditolak', true));
        $this->assertStringNotContainsString('id="dialog-alihkan"', $rejected);
    }

    public function test_failed_transfer_reopens_dialog_with_old_input(): void
    {
        $officer = User::factory()->staff(Category::where('kode', 'IT')->value('id'))->create();

        $html = (string) $this->actingAs($officer)
            ->withViewErrors(['alasan' => 'Alasan pengalihan minimal 5 karakter.'])
            ->view('officer.pengaduan.detail', $this->officerViewData('TKT-FE-OLD', 'diproses', 'diproses', true));

        $this->assertMatchesRegularExpression('/<dialog id="dialog-alihkan"[^>]*data-dialog-autoopen/', $html);
        $this->assertStringContainsString('Alasan pengalihan minimal 5 karakter.', $html);
    }

    // ---------------------------------------------------------------- Super Admin

    public function test_non_admin_roles_cannot_open_admin_pages(): void
    {
        $student = User::factory()->create();
        $officer = User::factory()->staff(Category::where('kode', 'IT')->value('id'))->create();

        $adminRoutes = ['admin.analytics', 'admin.users.index', 'admin.categories.index', 'admin.services.index', 'admin.locations.index'];

        foreach ($adminRoutes as $routeName) {
            $this->get(route($routeName))->assertRedirect(route('login'));
        }

        foreach ($adminRoutes as $routeName) {
            $this->actingAs($student)->get(route($routeName))->assertForbidden();
            $this->actingAs($officer)->get(route($routeName))->assertForbidden();
        }
    }

    public function test_admin_analytics_page_renders_real_metrics_and_empty_ai_state(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $student = User::factory()->create();
        $this->ticket($student, 'TKT-FE-AN1', 'diproses');
        $this->ticket($student, 'TKT-FE-AN2', 'selesai', ['rating' => 4]);

        $this->actingAs($admin)->get(route('admin.analytics'))
            ->assertOk()
            ->assertViewIs('admin.analytics')
            ->assertViewHas('analytics')
            ->assertSee('Analitik Eksekutif')
            ->assertSee('Seluruh periode')
            ->assertSee('Kinerja per divisi')
            ->assertSee('Teknologi Informasi')
            ->assertSee('4,00')
            ->assertSee('Belum ada hasil klasifikasi AI pada periode ini.');

        $this->actingAs($admin)->get(route('admin.analytics', ['from' => '2026-01-01', 'to' => '2026-12-31']))
            ->assertOk()
            ->assertSee('value="2026-01-01"', false)
            ->assertSee('1 Januari 2026 sampai 31 Desember 2026');
    }

    public function test_admin_user_management_page_contract_and_self_protection(): void
    {
        $admin = User::factory()->superAdmin()->create(['nama' => 'Admin Utama']);
        $other = User::factory()->create(['nama' => 'Mahasiswa Lain']);

        $html = $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertViewIs('admin.users.index')
            ->assertSee('Mahasiswa Lain')
            ->assertSee('Akun Anda')
            ->assertSee('action="' . route('admin.users.store') . '"', false)
            ->assertSee('action="' . route('admin.users.toggle-status', $other) . '"', false)
            ->assertDontSee('action="' . route('admin.users.toggle-status', $admin) . '"', false)
            ->assertSee('name="category_id"', false)
            ->assertSee('data-show-when="role=petugas"', false)
            ->assertDontSee($other->password)
            ->getContent();

        $this->assertStringContainsString('name="is_active" value="0"', $html);

        // Validasi gagal: dialog tambah pengguna dibuka ulang dengan input lama (tanpa password).
        $this->actingAs($admin)->from(route('admin.users.index'))
            ->post(route('admin.users.store'), [
                '_dialog' => 'create-user', 'nama' => 'Petugas Baru', 'email' => 'petugas.baru@telkomuniversity.ac.id',
                'role' => 'petugas', 'password' => 'PasswordAwal123',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertSee('data-dialog-autoopen', false)
            ->assertSee('Divisi wajib dipilih untuk akun petugas.')
            ->assertSee('value="Petugas Baru"', false)
            ->assertDontSee('PasswordAwal123');
    }

    public function test_admin_master_data_pages_render_forms_and_mutations_succeed_through_form_contract(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $category = Category::where('kode', 'IT')->firstOrFail();
        $service = $this->serviceIn('IT');
        $location = Location::query()->firstOrFail();

        $this->actingAs($admin)->get(route('admin.categories.index'))
            ->assertOk()->assertViewIs('admin.categories.index')
            ->assertSee('action="' . route('admin.categories.store') . '"', false)
            ->assertSee('data-dialog-action="' . route('admin.categories.update', $category) . '"', false)
            ->assertSee('action="' . route('admin.categories.toggle-status', $category) . '"', false);

        $this->actingAs($admin)->get(route('admin.services.index'))
            ->assertOk()->assertViewIs('admin.services.index')
            ->assertSee('action="' . route('admin.services.store') . '"', false)
            ->assertSee('data-dialog-action="' . route('admin.services.update', $service) . '"', false)
            ->assertSee(e($service->nama));

        $this->actingAs($admin)->get(route('admin.locations.index'))
            ->assertOk()->assertViewIs('admin.locations.index')
            ->assertSee('action="' . route('admin.locations.store') . '"', false)
            ->assertSee('data-dialog-action="' . route('admin.locations.update', $location) . '"', false);

        // Mutasi melalui kontrak formulir (database uji terisolasi).
        $this->actingAs($admin)->post(route('admin.categories.store'), [
            '_dialog' => 'create-category', 'kode' => 'logx', 'nama' => 'Logistik Kampus',
        ])->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseHas('categories', ['kode' => 'LOGX', 'nama' => 'Logistik Kampus']);

        $this->actingAs($admin)->put(route('admin.locations.update', $location), [
            '_dialog' => 'edit-location', '_target' => $location->id, 'gedung' => 'Gedung Uji Integrasi',
        ])->assertRedirect(route('admin.locations.index'));
        $this->actingAs($admin)->get(route('admin.locations.index'))->assertSee('Gedung Uji Integrasi');

        $this->actingAs($admin)->patch(route('admin.services.toggle-status', $service), ['is_active' => 0])
            ->assertRedirect(route('admin.services.index'));
        $this->assertFalse($service->fresh()->is_active);

        // Validasi ubah kategori gagal: dialog ubah dibuka ulang dengan action yang benar.
        $this->actingAs($admin)->from(route('admin.categories.index'))
            ->put(route('admin.categories.update', $category), [
                '_dialog' => 'edit-category', '_target' => $category->id, 'kode' => 'FAS', 'nama' => 'Bentrok',
            ])->assertRedirect(route('admin.categories.index'));

        $this->actingAs($admin)->get(route('admin.categories.index'))
            ->assertSee('Kode kategori sudah digunakan.')
            ->assertSee('action="' . route('admin.categories.update', $category) . '"', false)
            ->assertSee('data-dialog-autoopen', false);
    }
}
