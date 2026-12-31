<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\PublicFeedResource;
use App\Models\Category;
use App\Models\ComplaintTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\View\View;

/**
 * Controller Feed Transparansi Publik untuk Web dan API v1.
 * Hanya menampilkan tiket berstatus diproses, selesai, atau ditutup dengan sensor anonim.
 */
final class FeedController extends Controller
{
    /** @var list<string> */
    private const PUBLIC_STATUSES = ['diproses', 'selesai', 'ditutup'];

    public function index(Request $request): View|AnonymousResourceCollection
    {
        $query = ComplaintTicket::publicFeed()
            ->with([
                'user:id,nama',
                'service:id,category_id,nama',
                'service.category:id,kode,nama',
                'location:id,gedung,lantai,ruangan',
            ]);

        $status = strtolower(trim((string) $request->query('status', '')));
        if ($status !== '') {
            if (in_array($status, self::PUBLIC_STATUSES, true)) {
                $query->where('status', $status);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $categoryId = $request->query('category_id');
        if (is_numeric($categoryId) && (int) $categoryId > 0) {
            $catId = (int) $categoryId;
            $query->whereHas('service', static fn ($q) => $q->where('category_id', $catId));
        }

        $kategori = strtoupper(trim((string) $request->query('kategori', '')));
        if ($kategori !== '') {
            $query->whereHas('service.category', static fn ($q) => $q->where('kode', $kategori));
        }

        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(static function ($q) use ($search): void {
                $q->where('judul', 'like', '%' . $search . '%')
                    ->orWhere('kode_tiket', 'like', '%' . $search . '%');
            });
        }

        $tickets = $query->paginate(10)->withQueryString();

        if ($request->wantsJson() || $request->is('api/*') || !view()->exists('feed.index')) {
            return PublicFeedResource::collection($tickets)->additional([
                'status'  => 'success',
                'message' => 'Feed transparansi publik berhasil dimuat.',
            ]);
        }

        return view('feed.index', [
            'tickets'    => $tickets,
            'categories' => Category::aktif()->orderBy('id')->get(),
            'filters'    => [
                'status'      => $status,
                'category_id' => $categoryId,
                'kategori'    => $kategori,
                'q'           => $search,
            ],
        ]);
    }

    public function show(Request $request, string $kode): View|JsonResponse
    {
        $ticket = ComplaintTicket::publicFeed()
            ->with([
                'user:id,nama',
                'service:id,category_id,nama',
                'service.category:id,kode,nama',
                'location:id,gedung,lantai,ruangan',
                // reorder(): relasi logs() memakai latest(); riwayat ditampilkan kronologis dan deterministik.
                'logs' => static fn ($q) => $q->publik()->reorder()->orderBy('created_at')->orderBy('id'),
            ])
            ->where('kode_tiket', $kode)
            ->firstOrFail();

        if ($request->wantsJson() || $request->is('api/*') || !view()->exists('feed.show')) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Detail tiket publik berhasil dimuat.',
                'data'    => new PublicFeedResource($ticket),
            ]);
        }

        return view('feed.show', [
            'ticket' => $ticket,
        ]);
    }
}
