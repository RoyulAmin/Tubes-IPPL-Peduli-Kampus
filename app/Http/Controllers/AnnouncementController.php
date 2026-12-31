<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\Admin\StoreAnnouncementRequest;
use App\Http\Requests\Admin\UpdateAnnouncementRequest;
use App\Http\Resources\AnnouncementResource;
use App\Models\Announcement;
use App\Models\Category;
use App\Services\AnnouncementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Controller Papan Pengumuman Kampus (API baca publik & manajemen Super Admin).
 */
final class AnnouncementController extends Controller
{
    public function publicIndex(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Announcement::class);

        $query = Announcement::aktif()
            ->with(['category:id,kode,nama', 'creator:id,nama'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        $categoryId = $request->query('category_id');
        if (is_numeric($categoryId) && (int) $categoryId > 0) {
            $query->where('category_id', (int) $categoryId);
        }

        $kategori = strtoupper(trim((string) $request->query('kategori', '')));
        if ($kategori !== '') {
            $query->whereHas('category', static fn ($q) => $q->where('kode', $kategori));
        }

        $announcements = $query->paginate(10)->withQueryString();

        return AnnouncementResource::collection($announcements)->additional([
            'status'  => 'success',
            'message' => 'Daftar pengumuman kampus berhasil dimuat.',
        ]);
    }

    public function index(Request $request): View|AnonymousResourceCollection
    {
        Gate::authorize('manage', Announcement::class);

        $query = Announcement::with(['category:id,kode,nama', 'creator:id,nama'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->query('category_id'));
        }

        if ($request->has('is_active') && $request->query('is_active') !== '') {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(static function ($q) use ($search): void {
                $q->where('judul', 'like', '%' . $search . '%')
                    ->orWhere('isi', 'like', '%' . $search . '%');
            });
        }

        $announcements = $query->paginate(15)->withQueryString();

        if ($request->wantsJson() || !view()->exists('admin.announcements.index')) {
            return AnnouncementResource::collection($announcements)->additional([
                'status'  => 'success',
                'message' => 'Daftar pengumuman berhasil dimuat.',
            ]);
        }

        return view('admin.announcements.index', [
            'announcements' => $announcements,
            'categories'    => Category::aktif()->orderBy('id')->get(),
        ]);
    }

    public function store(StoreAnnouncementRequest $request, AnnouncementService $service): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', Announcement::class);

        $announcement = $service->create(
            creator: $request->user(),
            data: $request->validated(),
            sendNotification: $request->boolean('kirim_notifikasi'),
        );

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Pengumuman berhasil diterbitkan.',
                'data'    => new AnnouncementResource($announcement),
            ], 201);
        }

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Pengumuman berhasil diterbitkan.');
    }

    public function update(
        UpdateAnnouncementRequest $request,
        Announcement $announcement,
        AnnouncementService $service
    ): RedirectResponse|JsonResponse {
        Gate::authorize('update', $announcement);

        $updated = $service->update($announcement, $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Pengumuman berhasil diperbarui.',
                'data'    => new AnnouncementResource($updated),
            ]);
        }

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function toggleStatus(
        Request $request,
        Announcement $announcement,
        AnnouncementService $service
    ): RedirectResponse|JsonResponse {
        Gate::authorize('update', $announcement);

        $request->validate([
            'is_active' => ['required', 'boolean'],
        ], [
            'is_active.required' => 'Status aktif pengumuman wajib ditentukan.',
            'is_active.boolean'  => 'Status aktif harus bernilai benar atau salah.',
        ]);

        $updated = $service->toggleActive($announcement, $request->boolean('is_active'));

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Status pengumuman berhasil diperbarui.',
                'data'    => new AnnouncementResource($updated),
            ]);
        }

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Status pengumuman berhasil diperbarui.');
    }

    public function destroy(
        Request $request,
        Announcement $announcement,
        AnnouncementService $service
    ): RedirectResponse|JsonResponse {
        Gate::authorize('delete', $announcement);

        $service->delete($announcement);

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Pengumuman berhasil dihapus.',
            ]);
        }

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', 'Pengumuman berhasil dihapus.');
    }
}
