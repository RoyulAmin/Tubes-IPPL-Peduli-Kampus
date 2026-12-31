<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreComplaintTicketRequest;
use App\Http\Requests\UpdateOfficerTicketRequest;
use App\Http\Resources\ComplaintTicketResource;
use App\Models\Category;
use App\Models\ComplaintTicket;
use App\Models\Location;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ComplaintTicketController extends Controller
{
    /**
     * Tampilkan daftar tiket pengaduan sesuai peran dan filter.
     */
    public function index(Request $request): View|AnonymousResourceCollection
    {
        $user = Auth::user();

        $query = ComplaintTicket::with(['service.category', 'location', 'user']);

        if ($user && $user->isStudent()) {
            $query->where('user_id', $user->id);
        } elseif ($user && $user->isStaff()) {
            if ($user->category_id === null) {
                $query->whereRaw('1 = 0');
            } else {
                $query->forDepartment((int) $user->category_id);
            }
        }

        $status = $request->query('status');
        $categoryId = $request->query('category_id') ? (int) $request->query('category_id') : null;

        if ($status || $categoryId) {
            $query->filter($status, $categoryId);
        }

        $tickets = $query->latest()->paginate(10);

        if ($request->wantsJson() || !view()->exists('tickets.index')) {
            return ComplaintTicketResource::collection($tickets)->additional([
                'status'  => 'success',
                'message' => 'Daftar tiket pengaduan berhasil dimuat.',
            ]);
        }

        return view('tickets.index', compact('tickets'));
    }

    /**
     * Tampilkan formulir pembuatan tiket baru.
     */
    public function create(): View|JsonResponse|RedirectResponse
    {
        $categories = Category::with('services')->where('is_active', true)->get();
        $locations = Location::where('is_active', true)->get();

        if (request()->wantsJson()) {
            return response()->json([
                'status'     => 'success',
                'message'    => 'Data referensi formulir pengaduan berhasil dimuat.',
                'categories' => $categories,
                'locations'  => $locations,
            ]);
        }

        return redirect()->route('pengaduan.create');
    }

    /**
     * Simpan pengaduan baru ke basis data.
     */
    public function store(StoreComplaintTicketRequest $request, TicketService $ticketService): RedirectResponse|JsonResponse
    {
        $ticket = $ticketService->buatTiket(
            pelapor: $request->user(),
            data: $request->validated(),
            uploadedFiles: $request->file('lampiran', []),
        );

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Tiket pengaduan berhasil dibuat.',
                'ticket'  => new ComplaintTicketResource($ticket->loadMissing(['user:id,nama', 'service.category', 'location'])),
            ], 201);
        }

        return redirect()->route('pengaduan.show', $ticket->kode_tiket)
            ->with('success', 'Pengaduan berhasil diajukan dengan kode: ' . $ticket->kode_tiket);
    }

    /**
     * Tampilkan detail tiket pengaduan beserta log dan lampiran.
     */
    public function show(int|string $id): View|JsonResponse|RedirectResponse
    {
        $user = Auth::user();
        $ticket = ComplaintTicket::with([
            'user',
            'service.category',
            'location',
            'assignedStaff',
            'attachments',
            'aiClassification',
        ])->findOrFail($id);

        Gate::authorize('view', $ticket);

        $logsQuery = $ticket->logs()->with('user')->orderBy('created_at', 'asc');
        if (!$user->can('viewInternalLogs', $ticket)) {
            $logsQuery->publik();
        }
        $ticket->setRelation('logs', $logsQuery->get());

        if (request()->wantsJson() || !view()->exists('tickets.show')) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Detail tiket pengaduan berhasil dimuat.',
                'data'    => new ComplaintTicketResource($ticket),
            ]);
        }

        return view('tickets.show', compact('ticket'));
    }

    /**
     * Perbarui status penanganan tiket oleh petugas.
     */
    public function updateStatus(
        UpdateOfficerTicketRequest $request,
        int|string $id,
        TicketService $ticketService
    ): RedirectResponse|JsonResponse {
        $ticket = ComplaintTicket::findOrFail($id);
        Gate::authorize('updateStatus', $ticket);

        $updatedTicket = $ticketService->perbaruiPenanganan(
            ticket: $ticket,
            petugas: $request->user(),
            data: $request->validated(),
            uploadedFiles: $request->file('lampiran', []),
        );

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Status tiket berhasil diperbarui.',
                'ticket'  => new ComplaintTicketResource($updatedTicket->loadMissing(['user:id,nama', 'service.category', 'location'])),
            ]);
        }

        return back()->with('success', 'Status tiket berhasil diubah menjadi: ' . $updatedTicket->status);
    }
}
