<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use App\Services\AdminService;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class AdminPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, LocationSeeder::class, ServiceSeeder::class]);
    }

    public function test_non_superadmin_roles_are_forbidden_from_admin_portal(): void
    {
        $student = User::factory()->create(['role' => 'user']);
        $staff = User::factory()->staff(1)->create();

        $endpoints = [
            route('admin.analytics'),
            route('admin.users.index'),
            route('admin.categories.index'),
            route('admin.services.index'),
            route('admin.locations.index'),
        ];

        foreach ([$student, $staff] as $actor) {
            foreach ($endpoints as $url) {
                $this->actingAs($actor)->getJson($url)->assertForbidden();
            }
        }
    }

    public function test_superadmin_can_list_create_and_toggle_users_but_cannot_deactivate_self(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $itCategory = Category::where('kode', 'IT')->firstOrFail();

        // Daftar pengguna
        $this->actingAs($admin)
            ->getJson(route('admin.users.index'))
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonMissingPath('data.0.password');

        // Validasi petugas wajib punya category_id
        $this->actingAs($admin)
            ->postJson(route('admin.users.store'), [
                'nama'     => 'Petugas Tanpa Divisi',
                'email'    => 'nodiv@telkomuniversity.ac.id',
                'role'     => 'petugas',
                'password' => 'Rahasia123',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('category_id');

        // Buat petugas divisi IT sukses
        $createResp = $this->actingAs($admin)
            ->postJson(route('admin.users.store'), [
                'nama'        => 'Petugas IT Baru',
                'email'       => 'petugas.it.baru@telkomuniversity.ac.id',
                'nim_nip'     => 'NIP-8801',
                'no_hp'       => '081299990000',
                'role'        => 'petugas',
                'category_id' => $itCategory->id,
                'password'    => 'Rahasia123',
            ]);

        $createResp->assertStatus(201)
            ->assertJsonPath('data.role', 'petugas')
            ->assertJsonPath('data.category.id', $itCategory->id)
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');

        $staff = User::where('email', 'petugas.it.baru@telkomuniversity.ac.id')->firstOrFail();
        $this->assertTrue(Hash::check('Rahasia123', $staff->password));

        // Nonaktifkan & aktifkan kembali akun target
        $this->actingAs($admin)
            ->patchJson(route('admin.users.toggle-status', $staff), ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertFalse($staff->fresh()->is_active);

        $this->actingAs($admin)
            ->patchJson(route('admin.users.toggle-status', $staff), ['is_active' => true])
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        // Superadmin dilarang menonaktifkan akun sendiri (UserPolicy::toggleActive)
        $this->actingAs($admin)
            ->patchJson(route('admin.users.toggle-status', $admin), ['is_active' => false])
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_superadmin_can_crud_master_data_and_invalidates_cache(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $adminService = app(AdminService::class);

        // 1. Category CRUD + Cache invalidation
        // Master data tidak lagi disimpan sebagai objek di cache (cache.serializable_classes = false);
        // yang diuji adalah data selalu segar dan kunci cache lama tetap dibersihkan.
        $this->assertFalse(Cache::has(AdminService::CACHE_ACTIVE_CATEGORIES));

        $catResp = $this->actingAs($admin)
            ->postJson(route('admin.categories.store'), [
                'kode'      => 'LOG',
                'nama'      => 'Logistik Kampus',
                'deskripsi' => 'Penanganan barang dan logistik.',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.kode', 'LOG');

        $this->assertFalse(Cache::has(AdminService::CACHE_ACTIVE_CATEGORIES));
        $this->assertContains('LOG', $adminService->getCachedActiveCategories()->pluck('kode')->all());
        $categoryId = (int) $catResp->json('data.id');
        $category = Category::findOrFail($categoryId);

        $this->actingAs($admin)
            ->putJson(route('admin.categories.update', $category), [
                'kode'      => 'LOG',
                'nama'      => 'Logistik & Aset Kampus',
                'deskripsi' => 'Diperbarui.',
            ])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Logistik & Aset Kampus');

        $this->actingAs($admin)
            ->patchJson(route('admin.categories.toggle-status', $category), ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->actingAs($admin)
            ->patchJson(route('admin.categories.toggle-status', $category), ['is_active' => true])
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        // 2. Service CRUD + Cache invalidation
        $this->assertFalse(Cache::has(AdminService::CACHE_ACTIVE_CATEGORIES));

        $svcResp = $this->actingAs($admin)
            ->postJson(route('admin.services.store'), [
                'category_id' => $category->id,
                'nama'        => 'Peminjaman Troli Angkut',
                'deskripsi'   => 'Layanan peminjaman troli barang.',
                'persyaratan' => 'KTM aktif.',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.nama', 'Peminjaman Troli Angkut');

        $this->assertFalse(Cache::has(AdminService::CACHE_ACTIVE_CATEGORIES));
        $this->assertContains(
            'Peminjaman Troli Angkut',
            $adminService->getCachedActiveCategories()->flatMap->services->pluck('nama')->all()
        );
        $service = Service::findOrFail((int) $svcResp->json('data.id'));

        $this->actingAs($admin)
            ->putJson(route('admin.services.update', $service), [
                'category_id' => $category->id,
                'nama'        => 'Peminjaman Troli & Peralatan',
                'deskripsi'   => 'Diperbarui.',
                'persyaratan' => 'KTM dan surat tugas.',
            ])
            ->assertOk()
            ->assertJsonPath('data.nama', 'Peminjaman Troli & Peralatan');

        $this->actingAs($admin)
            ->patchJson(route('admin.services.toggle-status', $service), ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        // 3. Location CRUD + Cache invalidation
        $this->assertFalse(Cache::has(AdminService::CACHE_ACTIVE_LOCATIONS));

        $locResp = $this->actingAs($admin)
            ->postJson(route('admin.locations.store'), [
                'gedung'     => 'Gedung Inovasi',
                'lantai'     => '4',
                'ruangan'    => 'Ruang 405',
                'keterangan' => 'Laboratorium riset.',
            ])
            ->assertStatus(201)
            ->assertJsonPath('data.gedung', 'Gedung Inovasi');

        $this->assertFalse(Cache::has(AdminService::CACHE_ACTIVE_LOCATIONS));
        $this->assertContains('Gedung Inovasi', $adminService->getCachedActiveLocations()->pluck('gedung')->all());
        $location = Location::findOrFail((int) $locResp->json('data.id'));

        $this->actingAs($admin)
            ->putJson(route('admin.locations.update', $location), [
                'gedung'     => 'Gedung Inovasi Baru',
                'lantai'     => '4',
                'ruangan'    => 'Ruang 406',
                'keterangan' => 'Diperbarui.',
            ])
            ->assertOk()
            ->assertJsonPath('data.gedung', 'Gedung Inovasi Baru');

        $this->actingAs($admin)
            ->patchJson(route('admin.locations.toggle-status', $location), ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    }
}
