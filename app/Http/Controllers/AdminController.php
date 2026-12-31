<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Admin\StoreAdminUserRequest;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\StoreLocationRequest;
use App\Http\Requests\Admin\StoreServiceRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Http\Requests\Admin\UpdateLocationRequest;
use App\Http\Requests\Admin\UpdateServiceRequest;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\LocationResource;
use App\Http\Resources\ServiceResource;
use App\Http\Resources\UserResource;
use App\Models\Category;
use App\Models\Location;
use App\Models\Service;
use App\Models\User;
use App\Services\AdminService;
use App\Services\AnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Portal Super Admin: analitik eksekutif, manajemen akun pengguna, dan master data.
 */
final class AdminController extends Controller
{
    public function analytics(Request $request, AnalyticsService $analyticsService): View|JsonResponse
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to'   => ['nullable', 'date', 'after_or_equal:from'],
        ], [
            'from.date'         => 'Tanggal awal tidak valid.',
            'to.date'           => 'Tanggal akhir tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.',
        ]);

        $analytics = $analyticsService->getExecutiveSummary(
            fromDate: $validated['from'] ?? null,
            toDate: $validated['to'] ?? null,
        );

        if ($request->wantsJson() || !view()->exists('admin.analytics')) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Data analitik eksekutif berhasil dimuat.',
                'data'    => $analytics,
            ]);
        }

        return view('admin.analytics', [
            'analytics' => $analytics,
        ]);
    }

    public function users(Request $request): View|AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        $query = User::with('category:id,kode,nama')->orderBy('id', 'desc');

        $role = trim((string) $request->query('role', ''));
        if (in_array($role, ['user', 'petugas', 'superadmin'], true)) {
            $query->where('role', $role);
        }

        if ($request->has('is_active') && $request->query('is_active') !== '') {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(static function ($q) use ($search): void {
                $q->where('nama', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhere('nim_nip', 'like', '%' . $search . '%');
            });
        }

        $users = $query->paginate(15)->withQueryString();

        if ($request->wantsJson() || !view()->exists('admin.users.index')) {
            return UserResource::collection($users)->additional([
                'status'  => 'success',
                'message' => 'Daftar pengguna berhasil dimuat.',
            ]);
        }

        return view('admin.users.index', [
            'users'      => $users,
            'categories' => Category::aktif()->orderBy('id')->get(),
        ]);
    }

    public function storeUser(StoreAdminUserRequest $request, AdminService $adminService): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', User::class);

        $user = $adminService->createUser($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Akun pengguna berhasil dibuat.',
                'data'    => new UserResource($user),
            ], 201);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Akun pengguna berhasil dibuat.');
    }

    public function toggleUserStatus(Request $request, User $user, AdminService $adminService): RedirectResponse|JsonResponse
    {
        Gate::authorize('toggleActive', $user);

        $request->validate([
            'is_active' => ['required', 'boolean'],
        ], [
            'is_active.required' => 'Status aktif pengguna wajib ditentukan.',
            'is_active.boolean'  => 'Status aktif harus bernilai benar atau salah.',
        ]);

        $updated = $adminService->toggleUserActive($user, $request->boolean('is_active'));

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Status akun pengguna berhasil diperbarui.',
                'data'    => new UserResource($updated),
            ]);
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', 'Status akun pengguna berhasil diperbarui.');
    }

    public function categories(Request $request): View|AnonymousResourceCollection
    {
        $categories = Category::withCount(['services', 'users'])->orderBy('id')->paginate(15);

        if ($request->wantsJson() || !view()->exists('admin.categories.index')) {
            return CategoryResource::collection($categories)->additional([
                'status'  => 'success',
                'message' => 'Daftar kategori berhasil dimuat.',
            ]);
        }

        return view('admin.categories.index', [
            'categories' => $categories,
        ]);
    }

    public function storeCategory(StoreCategoryRequest $request, AdminService $adminService): RedirectResponse|JsonResponse
    {
        $category = $adminService->createCategory($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Kategori berhasil ditambahkan.',
                'data'    => new CategoryResource($category),
            ], 201);
        }

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function updateCategory(
        UpdateCategoryRequest $request,
        Category $category,
        AdminService $adminService
    ): RedirectResponse|JsonResponse {
        $updated = $adminService->updateCategory($category, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Kategori berhasil diperbarui.',
                'data'    => new CategoryResource($updated),
            ]);
        }

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Kategori berhasil diperbarui.');
    }

    public function toggleCategoryStatus(
        Request $request,
        Category $category,
        AdminService $adminService
    ): RedirectResponse|JsonResponse {
        $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $updated = $adminService->toggleCategoryActive($category, $request->boolean('is_active'));

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Status kategori berhasil diperbarui.',
                'data'    => new CategoryResource($updated),
            ]);
        }

        return redirect()
            ->route('admin.categories.index')
            ->with('success', 'Status kategori berhasil diperbarui.');
    }

    public function services(Request $request): View|AnonymousResourceCollection
    {
        $query = Service::with('category:id,kode,nama')->withCount('tickets')->orderBy('category_id')->orderBy('id');

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->query('category_id'));
        }

        $services = $query->paginate(25)->withQueryString();

        if ($request->wantsJson() || !view()->exists('admin.services.index')) {
            return ServiceResource::collection($services)->additional([
                'status'  => 'success',
                'message' => 'Daftar layanan berhasil dimuat.',
            ]);
        }

        return view('admin.services.index', [
            'services'   => $services,
            'categories' => Category::orderBy('id')->get(),
        ]);
    }

    public function storeService(StoreServiceRequest $request, AdminService $adminService): RedirectResponse|JsonResponse
    {
        $service = $adminService->createService($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Layanan berhasil ditambahkan.',
                'data'    => new ServiceResource($service),
            ], 201);
        }

        return redirect()
            ->route('admin.services.index')
            ->with('success', 'Layanan berhasil ditambahkan.');
    }

    public function updateService(
        UpdateServiceRequest $request,
        Service $service,
        AdminService $adminService
    ): RedirectResponse|JsonResponse {
        $updated = $adminService->updateService($service, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Layanan berhasil diperbarui.',
                'data'    => new ServiceResource($updated),
            ]);
        }

        return redirect()
            ->route('admin.services.index')
            ->with('success', 'Layanan berhasil diperbarui.');
    }

    public function toggleServiceStatus(
        Request $request,
        Service $service,
        AdminService $adminService
    ): RedirectResponse|JsonResponse {
        $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $updated = $adminService->toggleServiceActive($service, $request->boolean('is_active'));

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Status layanan berhasil diperbarui.',
                'data'    => new ServiceResource($updated),
            ]);
        }

        return redirect()
            ->route('admin.services.index')
            ->with('success', 'Status layanan berhasil diperbarui.');
    }

    public function locations(Request $request): View|AnonymousResourceCollection
    {
        $locations = Location::withCount('tickets')->orderBy('gedung')->paginate(15);

        if ($request->wantsJson() || !view()->exists('admin.locations.index')) {
            return LocationResource::collection($locations)->additional([
                'status'  => 'success',
                'message' => 'Daftar lokasi berhasil dimuat.',
            ]);
        }

        return view('admin.locations.index', [
            'locations' => $locations,
        ]);
    }

    public function storeLocation(StoreLocationRequest $request, AdminService $adminService): RedirectResponse|JsonResponse
    {
        $location = $adminService->createLocation($request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Lokasi berhasil ditambahkan.',
                'data'    => new LocationResource($location),
            ], 201);
        }

        return redirect()
            ->route('admin.locations.index')
            ->with('success', 'Lokasi berhasil ditambahkan.');
    }

    public function updateLocation(
        UpdateLocationRequest $request,
        Location $location,
        AdminService $adminService
    ): RedirectResponse|JsonResponse {
        $updated = $adminService->updateLocation($location, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Lokasi berhasil diperbarui.',
                'data'    => new LocationResource($updated),
            ]);
        }

        return redirect()
            ->route('admin.locations.index')
            ->with('success', 'Lokasi berhasil diperbarui.');
    }

    public function toggleLocationStatus(
        Request $request,
        Location $location,
        AdminService $adminService
    ): RedirectResponse|JsonResponse {
        $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $updated = $adminService->toggleLocationActive($location, $request->boolean('is_active'));

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Status lokasi berhasil diperbarui.',
                'data'    => new LocationResource($updated),
            ]);
        }

        return redirect()
            ->route('admin.locations.index')
            ->with('success', 'Status lokasi berhasil diperbarui.');
    }
}
