<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ReviewAiClassificationRequest;
use App\Http\Requests\TransferTicketRequest;
use App\Http\Requests\UpdateOfficerTicketRequest;
use App\Http\Resources\AiClassificationResource;
use App\Http\Resources\ComplaintTicketResource;
use App\Models\Category;
use App\Models\ComplaintTicket;
use App\Services\AdminService;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

final class OfficerComplaintController extends Controller
{
    /**
     * Menampilkan daftar antrean pengaduan masuk terpartisi sesuai divisi petugas (atau semua bagi superadmin).
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $statusFilter = (string) $request->query('status', 'semua');
        $search = trim((string) $request->query('q', ''));
        $kategoriFilter = trim((string) $request->query('kategori', ''));

        $baseQuery = ComplaintTicket::query();
        if ($user->isStaff()) {
            if ($user->category_id === null) {
                $baseQuery->whereRaw('1 = 0');
            } else {
                $baseQuery->forDepartment((int) $user->category_id);
            }
        }

        $statusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $jumlah = [
            'semua'      => (int) $statusCounts->sum(),
            'perlu-aksi' => (int) (($statusCounts['diajukan'] ?? 0) + ($statusCounts['diverifikasi'] ?? 0)),
            'diproses'   => (int) ($statusCounts['diproses'] ?? 0),
            'selesai'    => (int) (($statusCounts['selesai'] ?? 0) + ($statusCounts['ditutup'] ?? 0)),
        ];

        $listQuery = (clone $baseQuery)->with(['service.category']);

        if ($search !== '') {
            $listQuery->where(static function ($q) use ($search): void {
                $q->where('judul', 'like', '%' . $search . '%')
                    ->orWhere('kode_tiket', 'like', '%' . $search . '%');
            });
        }

        match ($statusFilter) {
            'perlu-aksi' => $listQuery->whereIn('status', ['diajukan', 'diverifikasi']),
            'diproses'   => $listQuery->where('status', 'diproses'),
            'selesai'    => $listQuery->whereIn('status', ['selesai', 'ditutup']),
            'ditolak'    => $listQuery->where('status', 'ditolak'),
            default      => null,
        };

        if ($user->isSuperAdmin() && $kategoriFilter !== '') {
            $listQuery->whereHas('service.category', static function ($q) use ($kategoriFilter): void {
                $q->where('kode', $kategoriFilter)->orWhere('id', $kategoriFilter);
            });
        }

        $tickets = $listQuery->latest()->paginate(12)->withQueryString();

        $pengaduan = $tickets->through(static function (ComplaintTicket $ticket): array {
            $category = $ticket->service?->category;
            $kategoriLabel = $category?->kode === 'ANM' ? 'Lainnya (Anomali)' : ($category?->nama ?? 'Umum');

            return [
                'kode'      => $ticket->kode_tiket,
                'judul'     => $ticket->judul,
                'kategori'  => $kategoriLabel,
                'tanggal'   => $ticket->created_at?->format('d M Y') ?? '-',
                'status'    => self::mapStatusToFe($ticket->status),
                'prioritas' => $ticket->prioritas,
            ];
        });

        $categoryQuery = Category::aktif()->orderBy('id');
        if ($user->isStaff() && $user->category_id !== null) {
            $categoryQuery->where('id', $user->category_id);
        }
        $kategori = $categoryQuery->pluck('nama', 'kode')->all();

        return view('officer.pengaduan.home', [
            'pengaduan' => $pengaduan,
            'jumlah'    => $jumlah,
            'kategori'  => $kategori,
        ]);
    }

    /**
     * Menampilkan detail pengaduan beserta log internal dan rekomendasi AI bagi petugas/superadmin.
     */
    public function show(string $kode, AdminService $adminService): View
    {
        $ticket = ComplaintTicket::with([
            'user',
            'service.category',
            'location',
            'assignedStaff',
            'attachments',
            'aiClassification.predictedCategory',
            'aiClassification.predictedService',
            // reorder(): relasi logs() memakai latest(); riwayat ditampilkan kronologis dan deterministik.
            'logs' => static fn ($q) => $q->with('user')->reorder()->orderBy('created_at')->orderBy('id'),
        ])->where('kode_tiket', $kode)->firstOrFail();

        Gate::authorize('view', $ticket);

        $user = Auth::user();
        $canViewIdentity = $user->can('viewReporterIdentity', $ticket);
        $canViewInternal = $user->can('viewInternalLogs', $ticket);

        $category = $ticket->service?->category;
        $lokasiText = $ticket->location?->nama_lengkap;
        if ($ticket->detail_lokasi) {
            $lokasiText = $lokasiText ? $lokasiText . ' (' . $ticket->detail_lokasi . ')' : $ticket->detail_lokasi;
        }

        $logs = $canViewInternal
            ? $ticket->logs
            : $ticket->logs->where('is_internal', false);

        $pengaduan = (object) [
            'kode'        => $ticket->kode_tiket,
            'judul'       => $ticket->judul,
            'kategori'    => $category?->kode === 'ANM' ? 'Lainnya (Anomali)' : ($category?->nama ?? 'Umum'),
            'subkategori' => $ticket->service?->nama ?? '-',
            'waktu'       => $ticket->created_at?->format('d M Y, H.i') . ' WIB',
            'status'      => self::mapStatusToFe($ticket->status),
            'raw_status'  => $ticket->status,
            'pelapor'     => $canViewIdentity ? ($ticket->user?->nama ?? 'Mahasiswa') : 'Anonim',
            'anonim'      => $ticket->is_anonymous,
            'lokasi'      => $lokasiText ?: '-',
            'deskripsi'   => $ticket->deskripsi,
            'ai'          => $ticket->aiClassification ? (object) [
                'kategori'      => $ticket->aiClassification->predictedCategory?->nama,
                'layanan'       => $ticket->aiClassification->predictedService?->nama,
                'prioritas'     => $ticket->aiClassification->predicted_priority,
                'review_status' => $ticket->aiClassification->review_status,
                'confidence'    => $ticket->aiClassification->confidence !== null
                    ? (int) round((float) $ticket->aiClassification->confidence * 100)
                    : null,
            ] : null,
            'lampiran'    => $ticket->attachments->map(static function ($att): array {
                return [
                    'nama'   => $att->file_name,
                    'tipe'   => strtoupper($att->file_ext) . ($att->tipe_lampiran === 'penanganan' ? ' (Penanganan)' : ''),
                    'ukuran' => self::formatBytes((int) $att->file_size),
                    'url'    => Storage::disk('public')->url($att->file_path),
                ];
            })->all(),
            'riwayat'     => $logs->map(static function ($log): array {
                return [
                    'jam'         => $log->created_at?->format('d M, H.i') ?? '-',
                    'judul'       => self::formatLogTitle((string) $log->action),
                    'keterangan'  => (string) ($log->pesan ?? '-'),
                    'is_internal' => (bool) $log->is_internal,
                ];
            })->all(),
        ];

        return view('officer.pengaduan.detail', [
            'pengaduan'  => $pengaduan,
            // Kategori aktif beserta layanan aktif untuk koreksi klasifikasi AI dan pengalihan layanan.
            'categories' => $adminService->getCachedActiveCategories(),
        ]);
    }

    /**
     * Memperbarui status penanganan tiket, tanggapan mahasiswa, catatan internal, dan lampiran bukti.
     */
    public function update(
        UpdateOfficerTicketRequest $request,
        string $kode,
        TicketService $ticketService
    ): RedirectResponse {
        $ticket = ComplaintTicket::where('kode_tiket', $kode)->firstOrFail();
        Gate::authorize('updateStatus', $ticket);

        $ticketService->perbaruiPenanganan(
            ticket: $ticket,
            petugas: $request->user(),
            data: $request->validated(),
            uploadedFiles: $request->file('lampiran', []),
        );

        return redirect()
            ->route('petugas.pengaduan.show', $ticket->kode_tiket)
            ->with('success', 'Pembaruan penanganan pengaduan berhasil disimpan.');
    }

    /**
     * Mengalihkan layanan atau divisi penanganan pengaduan.
     */
    public function transfer(
        TransferTicketRequest $request,
        string $kode,
        TicketService $ticketService
    ): RedirectResponse|JsonResponse {
        $ticket = ComplaintTicket::where('kode_tiket', $kode)->firstOrFail();
        Gate::authorize('transfer', $ticket);

        $updated = $ticketService->alihkanTiket(
            ticket: $ticket,
            actor: $request->user(),
            newServiceId: (int) $request->validated('service_id'),
            alasan: (string) $request->validated('alasan'),
        );

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Pengaduan berhasil dialihkan.',
                'data'    => new ComplaintTicketResource($updated),
            ]);
        }

        if (!$request->user()->can('view', $updated)) {
            return redirect()
                ->route('petugas.pengaduan.index')
                ->with('success', 'Pengaduan berhasil dialihkan ke divisi terkait.');
        }

        return redirect()
            ->route('petugas.pengaduan.show', $updated->kode_tiket)
            ->with('success', 'Pengaduan berhasil dialihkan.');
    }

    /**
     * Meninjau atau mengoreksi rekomendasi klasifikasi AI IndoBERT pada tiket.
     */
    public function reviewAi(
        ReviewAiClassificationRequest $request,
        string $kode,
        TicketService $ticketService
    ): RedirectResponse|JsonResponse {
        $ticket = ComplaintTicket::where('kode_tiket', $kode)->firstOrFail();
        Gate::authorize('reviewAi', $ticket);

        $classification = $ticketService->reviewKlasifikasiAi(
            ticket: $ticket,
            reviewer: $request->user(),
            data: $request->validated(),
        );

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Hasil tinjauan klasifikasi AI berhasil disimpan.',
                'data'    => new AiClassificationResource($classification),
            ]);
        }

        return redirect()
            ->route('petugas.pengaduan.show', $ticket->kode_tiket)
            ->with('success', 'Hasil tinjauan klasifikasi AI berhasil disimpan.');
    }

    private static function mapStatusToFe(string $status): string
    {
        return match ($status) {
            'diajukan'     => 'menunggu',
            'diverifikasi' => 'ditinjau',
            'ditutup'      => 'selesai',
            default        => $status,
        };
    }

    private static function formatBytes(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }

        return max(1, (int) round($bytes / 1024)) . ' KB';
    }

    private static function formatLogTitle(string $action): string
    {
        return match ($action) {
            'dibuat'            => 'Laporan diterima',
            'klasifikasi_ai'    => 'Analisis AI IndoBERT',
            'diverifikasi'      => 'Laporan ditinjau',
            'ditugaskan'        => 'Petugas ditugaskan',
            'dialihkan'         => 'Dialihkan ke divisi lain',
            'status_diubah'     => 'Status diperbarui',
            'tanggapan_petugas' => 'Tanggapan petugas',
            'komentar_pemohon'  => 'Komentar mahasiswa',
            'catatan_internal'  => 'Catatan internal petugas',
            'diselesaikan'      => 'Penanganan selesai',
            'dibuka_kembali'    => 'Tiket dibuka kembali',
            'ditutup'           => 'Tiket ditutup',
            'ditolak'           => 'Laporan ditolak',
            default             => 'Pembaruan tiket',
        };
    }
}
