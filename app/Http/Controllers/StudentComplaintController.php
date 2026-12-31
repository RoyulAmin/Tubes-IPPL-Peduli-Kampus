<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreComplaintTicketRequest;
use App\Http\Requests\StoreTicketCommentRequest;
use App\Http\Resources\RequestLogResource;
use App\Models\Category;
use App\Models\ComplaintTicket;
use App\Models\Location;
use App\Services\AdminService;
use App\Services\IndoBertService;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

final class StudentComplaintController extends Controller
{
    /**
     * Menampilkan daftar pengaduan milik mahasiswa yang sedang login.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $filter = (string) $request->query('status', 'semua');

        $statusCounts = ComplaintTicket::where('user_id', $user->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $jumlah = [
            'semua'    => (int) $statusCounts->sum(),
            'ditinjau' => (int) (($statusCounts['diajukan'] ?? 0) + ($statusCounts['diverifikasi'] ?? 0)),
            'diproses' => (int) ($statusCounts['diproses'] ?? 0),
            'selesai'  => (int) (($statusCounts['selesai'] ?? 0) + ($statusCounts['ditutup'] ?? 0)),
        ];

        $query = ComplaintTicket::with(['service.category'])
            ->where('user_id', $user->id);

        match ($filter) {
            'ditinjau' => $query->whereIn('status', ['diajukan', 'diverifikasi']),
            'diproses' => $query->where('status', 'diproses'),
            'selesai'  => $query->whereIn('status', ['selesai', 'ditutup']),
            default    => null,
        };

        $tickets = $query->latest()->get();

        $pengaduan = $tickets->map(static function (ComplaintTicket $ticket): array {
            $category = $ticket->service?->category;
            $kategoriLabel = $category?->kode === 'ANM' ? 'Lainnya' : ($category?->nama ?? 'Umum');

            return [
                'kode'     => $ticket->kode_tiket,
                'judul'    => $ticket->judul,
                'kategori' => $kategoriLabel,
                'tanggal'  => $ticket->created_at?->format('d M Y') ?? '-',
                'status'   => self::mapStatusToFe($ticket->status),
            ];
        })->all();

        return view('student.pengaduan.home', [
            'filter'    => $filter,
            'jumlah'    => $jumlah,
            'pengaduan' => $pengaduan,
        ]);
    }

    /**
     * Menampilkan formulir pembuatan pengaduan baru beserta 6 kategori dan 21 sub-layanan.
     */
    public function create(AdminService $adminService): View
    {
        return view('student.pengaduan.create', [
            'categories' => $adminService->getCachedActiveCategories(),
            'locations'  => $adminService->getCachedActiveLocations(),
        ]);
    }

    /**
     * Endpoint Live Pre-fill untuk merekomendasikan kategori & sub-layanan dari judul dan deskripsi.
     */
    public function predict(Request $request, IndoBertService $indoBertService): JsonResponse
    {
        $validated = $request->validate([
            'judul'     => ['nullable', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:3000'],
        ]);

        $judul = trim((string) ($validated['judul'] ?? ''));
        $deskripsi = trim((string) ($validated['deskripsi'] ?? ''));

        if (mb_strlen(trim($judul . ' ' . $deskripsi)) < 5) {
            return response()->json([
                'status' => 'skipped',
                'data'   => null,
            ]);
        }

        $prediction = $indoBertService->predict($judul, $deskripsi);

        if ($prediction === null) {
            return response()->json([
                'status' => 'fallback',
                'data'   => null,
            ]);
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'category_id' => $prediction['predicted_category_id'],
                'service_id'  => $prediction['predicted_service_id'],
                'priority'    => $prediction['predicted_priority'],
                'confidence'  => $prediction['confidence'],
            ],
        ]);
    }

    /**
     * Menyimpan pengaduan baru mahasiswa.
     */
    public function store(StoreComplaintTicketRequest $request, TicketService $ticketService): RedirectResponse
    {
        $ticket = $ticketService->buatTiket(
            pelapor: $request->user(),
            data: $request->validated(),
            uploadedFiles: $request->file('lampiran', []),
        );

        return redirect()
            ->route('pengaduan.show', $ticket->kode_tiket)
            ->with('success', 'Pengaduan berhasil dikirim dengan kode ' . $ticket->kode_tiket . '.');
    }

    /**
     * Menampilkan detail pengaduan mahasiswa (tanpa catatan internal petugas).
     */
    public function show(string $kode): View
    {
        $ticket = ComplaintTicket::with([
            'service.category',
            'location',
            'assignedStaff',
            'attachments',
            // reorder(): relasi logs() memakai latest(); riwayat ditampilkan kronologis dan deterministik.
            'logs' => static fn ($q) => $q->publik()->with('user')->reorder()->orderBy('created_at')->orderBy('id'),
        ])->where('kode_tiket', $kode)->firstOrFail();

        Gate::authorize('view', $ticket);

        $category = $ticket->service?->category;
        $kategoriLabel = $category?->kode === 'ANM' ? 'Lainnya' : ($category?->nama ?? 'Umum');
        $lokasiText = $ticket->location?->nama_lengkap;
        if ($ticket->detail_lokasi) {
            $lokasiText = $lokasiText ? $lokasiText . ' (' . $ticket->detail_lokasi . ')' : $ticket->detail_lokasi;
        }

        $pengaduan = (object) [
            'kode'        => $ticket->kode_tiket,
            'judul'       => $ticket->judul,
            'kategori'    => $kategoriLabel,
            'subkategori' => $ticket->service?->nama ?? '-',
            'waktu'       => $ticket->created_at?->format('d M Y, H.i') . ' WIB',
            'status'      => self::mapStatusToFe($ticket->status),
            'raw_status'  => $ticket->status,
            'anonim'      => $ticket->is_anonymous,
            'lokasi'      => $lokasiText ?: '-',
            'deskripsi'   => $ticket->deskripsi,
            'petugas'     => $ticket->assignedStaff?->nama,
            'rating'      => $ticket->rating,
            'ulasan'      => $ticket->ulasan,
            'lampiran'    => $ticket->attachments->map(static function ($att): array {
                return [
                    'nama'   => $att->file_name,
                    'tipe'   => strtoupper($att->file_ext),
                    'ukuran' => self::formatBytes((int) $att->file_size),
                    'jenis'  => $att->tipe_lampiran,
                    'url'    => Storage::disk('public')->url($att->file_path),
                ];
            })->all(),
            'riwayat'     => $ticket->logs->map(static function ($log): array {
                return [
                    'jam'        => $log->created_at?->format('d M, H.i') ?? '-',
                    'judul'      => self::formatLogTitle((string) $log->action),
                    'keterangan' => (string) ($log->pesan ?? '-'),
                ];
            })->all(),
        ];

        return view('student.pengaduan.show', [
            'pengaduan' => $pengaduan,
            'canRate'   => Auth::user()->can('rate', $ticket),
        ]);
    }

    /**
     * Menyimpan rating kepuasan mahasiswa setelah tiket berstatus selesai.
     */
    public function rate(Request $request, string $kode, TicketService $ticketService): RedirectResponse
    {
        $ticket = ComplaintTicket::where('kode_tiket', $kode)->firstOrFail();
        Gate::authorize('rate', $ticket);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'ulasan' => ['nullable', 'string', 'max:1000'],
        ], [
            'rating.required' => 'Pilih rating kepuasan dari 1 sampai 5.',
            'rating.min'      => 'Rating minimal bernilai 1.',
            'rating.max'      => 'Rating maksimal bernilai 5.',
        ]);

        $ticketService->beriRating(
            ticket: $ticket,
            pelapor: $request->user(),
            rating: (int) $validated['rating'],
            ulasan: $validated['ulasan'] ?? null,
        );

        return redirect()
            ->route('pengaduan.show', $ticket->kode_tiket)
            ->with('success', 'Terima kasih, ulasan dan rating kepuasan Anda telah disimpan.');
    }

    /**
     * Menambahkan komentar tindak lanjut dari mahasiswa pemilik tiket.
     */
    public function comment(
        StoreTicketCommentRequest $request,
        string $kode,
        TicketService $ticketService
    ): RedirectResponse|JsonResponse {
        $ticket = ComplaintTicket::where('kode_tiket', $kode)->firstOrFail();
        Gate::authorize('comment', $ticket);

        $log = $ticketService->tambahKomentarMahasiswa(
            ticket: $ticket,
            pelapor: $request->user(),
            pesan: (string) $request->validated('pesan'),
        );

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Komentar berhasil dikirim.',
                'data'    => new RequestLogResource($log),
            ], 201);
        }

        return redirect()
            ->route('pengaduan.show', $ticket->kode_tiket)
            ->with('success', 'Komentar Anda berhasil ditambahkan.');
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
            'diselesaikan'      => 'Penanganan selesai',
            'dibuka_kembali'    => 'Tiket dibuka kembali',
            'ditutup'           => 'Tiket ditutup',
            'ditolak'           => 'Laporan ditolak',
            default             => 'Pembaruan tiket',
        };
    }
}
