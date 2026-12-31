<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class AdminService
{
    public const CACHE_ACTIVE_CATEGORIES = 'telkomplain:master:active_categories';
    public const CACHE_ACTIVE_LOCATIONS = 'telkomplain:master:active_locations';

    /**
     * Mengambil daftar kategori aktif beserta layanan aktif.
     *
     * Data master kecil dibaca langsung (2 query berindeks) tanpa menyimpan objek Eloquent ke cache,
     * karena cache.serializable_classes = false menolak unserialize objek dari cache (Laravel 13).
     *
     * @return Collection<int, Category>
     */
    public function getCachedActiveCategories(): Collection
    {
        return Category::aktif()
            ->with(['services' => static fn ($q) => $q->aktif()->orderBy('id')])
            ->orderBy('id')
            ->get();
    }

    /**
     * Mengambil daftar lokasi aktif kampus.
     *
     * @return Collection<int, Location>
     */
    public function getCachedActiveLocations(): Collection
    {
        return Location::aktif()->orderBy('gedung')->get();
    }

    public function clearMasterDataCache(): void
    {
        Cache::forget(self::CACHE_ACTIVE_CATEGORIES);
        Cache::forget(self::CACHE_ACTIVE_LOCATIONS);
    }

    /**
     * Membuat akun pengguna baru (mahasiswa, petugas divisi, atau superadmin).
     *
     * @param array<string, mixed> $data
     */
    public function createUser(array $data): User
    {
        $role = (string) $data['role'];
        $nimNip = isset($data['nim_nip']) ? trim((string) $data['nim_nip']) : '';
        $noHp = isset($data['no_hp']) ? trim((string) $data['no_hp']) : '';

        return DB::transaction(function () use ($data, $role, $nimNip, $noHp): User {
            $user = User::create([
                'nama'        => trim((string) $data['nama']),
                'email'       => strtolower(trim((string) $data['email'])),
                'password'    => (string) $data['password'],
                'nim_nip'     => $nimNip !== '' ? $nimNip : null,
                'no_hp'       => $noHp !== '' ? $noHp : null,
                'role'        => $role,
                'category_id' => $role === 'petugas' ? (int) $data['category_id'] : null,
                'is_active'   => true,
            ]);

            return $user->fresh(['category']);
        });
    }

    public function toggleUserActive(User $target, bool $isActive): User
    {
        if ($isActive) {
            $target->aktifkanAkun();
        } else {
            $target->nonaktifkanAkun();
        }

        return $target->fresh(['category']);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createCategory(array $data): Category
    {
        $category = Category::create([
            'kode'      => strtoupper(trim((string) $data['kode'])),
            'nama'      => trim((string) $data['nama']),
            'deskripsi' => isset($data['deskripsi']) && trim((string) $data['deskripsi']) !== ''
                ? trim((string) $data['deskripsi'])
                : null,
            'is_active' => true,
        ]);

        $this->clearMasterDataCache();

        return $category;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateCategory(Category $category, array $data): Category
    {
        $category->update([
            'kode'      => strtoupper(trim((string) $data['kode'])),
            'nama'      => trim((string) $data['nama']),
            'deskripsi' => isset($data['deskripsi']) && trim((string) $data['deskripsi']) !== ''
                ? trim((string) $data['deskripsi'])
                : null,
        ]);

        $this->clearMasterDataCache();

        return $category->fresh();
    }

    public function toggleCategoryActive(Category $category, bool $isActive): Category
    {
        if ($isActive) {
            $category->aktifkan();
        } else {
            $category->nonaktifkan();
        }

        $this->clearMasterDataCache();

        return $category->fresh();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createService(array $data): Service
    {
        $service = Service::create([
            'category_id' => (int) $data['category_id'],
            'nama'        => trim((string) $data['nama']),
            'deskripsi'   => isset($data['deskripsi']) && trim((string) $data['deskripsi']) !== ''
                ? trim((string) $data['deskripsi'])
                : null,
            'persyaratan' => isset($data['persyaratan']) && trim((string) $data['persyaratan']) !== ''
                ? trim((string) $data['persyaratan'])
                : null,
            'is_active'   => true,
        ]);

        $this->clearMasterDataCache();

        return $service->fresh(['category']);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateService(Service $service, array $data): Service
    {
        $service->update([
            'category_id' => (int) $data['category_id'],
            'nama'        => trim((string) $data['nama']),
            'deskripsi'   => isset($data['deskripsi']) && trim((string) $data['deskripsi']) !== ''
                ? trim((string) $data['deskripsi'])
                : null,
            'persyaratan' => isset($data['persyaratan']) && trim((string) $data['persyaratan']) !== ''
                ? trim((string) $data['persyaratan'])
                : null,
        ]);

        $this->clearMasterDataCache();

        return $service->fresh(['category']);
    }

    public function toggleServiceActive(Service $service, bool $isActive): Service
    {
        if ($isActive) {
            $service->aktifkan();
        } else {
            $service->nonaktifkan();
        }

        $this->clearMasterDataCache();

        return $service->fresh(['category']);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createLocation(array $data): Location
    {
        $location = Location::create([
            'gedung'     => trim((string) $data['gedung']),
            'lantai'     => isset($data['lantai']) && trim((string) $data['lantai']) !== ''
                ? trim((string) $data['lantai'])
                : null,
            'ruangan'    => isset($data['ruangan']) && trim((string) $data['ruangan']) !== ''
                ? trim((string) $data['ruangan'])
                : null,
            'keterangan' => isset($data['keterangan']) && trim((string) $data['keterangan']) !== ''
                ? trim((string) $data['keterangan'])
                : null,
            'is_active'  => true,
        ]);

        $this->clearMasterDataCache();

        return $location;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateLocation(Location $location, array $data): Location
    {
        $location->update([
            'gedung'     => trim((string) $data['gedung']),
            'lantai'     => isset($data['lantai']) && trim((string) $data['lantai']) !== ''
                ? trim((string) $data['lantai'])
                : null,
            'ruangan'    => isset($data['ruangan']) && trim((string) $data['ruangan']) !== ''
                ? trim((string) $data['ruangan'])
                : null,
            'keterangan' => isset($data['keterangan']) && trim((string) $data['keterangan']) !== ''
                ? trim((string) $data['keterangan'])
                : null,
        ]);

        $this->clearMasterDataCache();

        return $location->fresh();
    }

    public function toggleLocationActive(Location $location, bool $isActive): Location
    {
        if ($isActive) {
            $location->aktifkan();
        } else {
            $location->nonaktifkan();
        }

        $this->clearMasterDataCache();

        return $location->fresh();
    }
}
