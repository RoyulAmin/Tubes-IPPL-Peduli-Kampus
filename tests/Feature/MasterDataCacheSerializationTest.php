<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Location;
use App\Models\User;
use App\Services\AdminService;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\ServiceSeeder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Regresi P0: master data pada store "database" (bukan array) dengan konfigurasi
 * cache.serializable_classes bawaan Laravel 13 (false). Perbaikan: master data kecil tidak lagi
 * disimpan sebagai objek di cache. phpunit.xml memakai CACHE_STORE=array
 * dengan serialize=false sehingga objek tidak pernah diserialisasi; tes ini memaksa
 * store database agar perilaku produksi (serialize -> simpan -> unserialize) tereproduksi.
 */
final class MasterDataCacheSerializationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([CategorySeeder::class, LocationSeeder::class, ServiceSeeder::class]);
        $this->useDatabaseCacheStore();
    }

    /** Pakai store database pada koneksi uji (SQLite in-memory) dan buang instance store lama. */
    private function useDatabaseCacheStore(): void
    {
        config(['cache.default' => 'database']);
        Cache::forgetDriver('database');
        Cache::setDefaultDriver('database');
    }

    /** Simulasi request baru: repository/store dibuat ulang sehingga nilai dibaca dari tabel cache. */
    private function freshRequestCache(): void
    {
        Cache::forgetDriver('database');
    }

    public function test_effective_configuration_blocks_all_object_unserialization(): void
    {
        $this->assertFalse(config('cache.serializable_classes'));
        $this->assertSame('database', config('cache.stores.database.driver'));
        $this->assertSame('database', Cache::getDefaultDriver());
    }

    public function test_master_data_reads_never_write_object_payloads_to_cache(): void
    {
        $categories = app(AdminService::class)->getCachedActiveCategories();
        $locations = app(AdminService::class)->getCachedActiveLocations();

        $this->assertInstanceOf(EloquentCollection::class, $categories);
        $this->assertInstanceOf(Category::class, $categories->first());
        $this->assertTrue($categories->first()->relationLoaded('services'));
        $this->assertInstanceOf(Location::class, $locations->first());

        $this->assertSame(0, DB::table('cache')->where('key', 'like', '%telkomplain:master:%')->count());
    }

    /** Baris cache lama berisi objek (sisa versi sebelumnya di MySQL) tidak boleh memicu error, dan clearMasterDataCache membersihkannya. */
    public function test_legacy_object_cache_rows_are_ignored_and_cleared(): void
    {
        Cache::forever(AdminService::CACHE_ACTIVE_CATEGORIES, Category::with('services')->get());
        Cache::forever(AdminService::CACHE_ACTIVE_LOCATIONS, Location::all());
        $this->freshRequestCache();

        $student = User::factory()->create();
        $this->actingAs($student)->get(route('pengaduan.create'))->assertOk();

        app(AdminService::class)->clearMasterDataCache();
        $this->assertSame(0, DB::table('cache')->where('key', 'like', '%telkomplain:master:%')->count());
    }

    /** Kontrak: pembacaan berulang (request baru) mengembalikan tipe dan data yang sama. */
    public function test_warm_cache_keeps_eloquent_collection_contract_for_categories_and_locations(): void
    {
        $service = app(AdminService::class);
        $coldCategories = $service->getCachedActiveCategories();
        $coldLocations = $service->getCachedActiveLocations();
        $this->freshRequestCache();

        $warmCategories = app(AdminService::class)->getCachedActiveCategories();
        $warmLocations = app(AdminService::class)->getCachedActiveLocations();

        $this->assertInstanceOf(EloquentCollection::class, $warmCategories);
        $this->assertSame($coldCategories->pluck('id')->all(), $warmCategories->pluck('id')->all());
        $this->assertTrue($warmCategories->first()->relationLoaded('services'));
        $this->assertSame(
            $coldCategories->flatMap->services->pluck('id')->all(),
            $warmCategories->flatMap->services->pluck('id')->all()
        );
        $this->assertInstanceOf(Location::class, $warmLocations->first());
        $this->assertSame($coldLocations->pluck('id')->all(), $warmLocations->pluck('id')->all());
    }

    /** Kontrak halaman: buat pengaduan harus 200 pada request pertama dan kedua dengan store database. */
    public function test_student_create_page_survives_cold_and_warm_database_cache(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)->get(route('pengaduan.create'))->assertOk();
        $this->freshRequestCache();
        $this->actingAs($student)->get(route('pengaduan.create'))->assertOk();
    }
}
