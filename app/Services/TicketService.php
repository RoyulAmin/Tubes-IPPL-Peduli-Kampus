<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AiClassification;
use App\Models\Attachment;
use App\Models\ComplaintTicket;
use App\Models\Notification;
use App\Models\RequestLog;
use App\Models\Service;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class TicketService
{
    /**
     * Peta transisi status yang diizinkan (State Machine).
     *
     * @var array<string, list<string>>
     */
    private const ALLOWED_TRANSITIONS = [
        'diajukan'     => ['diajukan', 'diverifikasi', 'diproses', 'ditolak'],
        'diverifikasi' => ['diverifikasi', 'diproses', 'ditolak'],
        'diproses'     => ['diproses', 'selesai', 'ditolak'],
        'selesai'      => ['selesai', 'diproses', 'ditutup'],
        'ditutup'      => ['ditutup'],
        'ditolak'      => ['ditolak'],
    ];

    public function __construct(
        private readonly IndoBertService $indoBertService,
    ) {
    }

    /**
     * Membuat tiket pengaduan baru beserta lampiran awal, klasifikasi IndoBERT, dan log audit.
     *
     * @param array<string, mixed> $data
     * @param array<int, UploadedFile> $uploadedFiles
     */
    public function buatTiket(User $pelapor, array $data, array $uploadedFiles = []): ComplaintTicket
    {
        $judul = trim((string) $data['judul']);
        $deskripsi = trim((string) $data['deskripsi']);

        // Pencegahan double-submit dalam interval 30 detik (Aturan 8)
        $isDuplicate = ComplaintTicket::where('user_id', $pelapor->id)
            ->where('judul', $judul)
            ->where('created_at', '>=', Carbon::now()->subSeconds(30))
            ->exists();

        if ($isDuplicate) {
            throw ValidationException::withMessages([
                'judul' => 'Pengaduan dengan judul yang sama baru saja dikirim. Mohon tunggu 30 detik sebelum mengirim ulang.',
            ]);
        }

        // Panggil IndoBERT di luar transaksi DB agar timeout jaringan tidak menahan lock database
        $prediction = $this->indoBertService->predict($judul, $deskripsi);

        return DB::transaction(function () use ($pelapor, $data, $judul, $deskripsi, $uploadedFiles, $prediction): ComplaintTicket {
            $ticket = ComplaintTicket::create([
                'kode_tiket'    => $this->generateUniqueKodeTiket(),
                'user_id'       => $pelapor->id,
                'service_id'    => (int) $data['service_id'],
                'location_id'   => isset($data['location_id']) ? (int) $data['location_id'] : null,
                'detail_lokasi' => isset($data['detail_lokasi']) && $data['detail_lokasi'] !== '' ? (string) $data['detail_lokasi'] : null,
                'judul'         => $judul,
                'deskripsi'     => $deskripsi,
                'prioritas'     => (string) ($data['prioritas'] ?? ($prediction['predicted_priority'] ?? 'sedang')),
                'status'        => 'diajukan',
                'is_anonymous'  => (bool) ($data['is_anonymous'] ?? false),
            ]);

            $this->storeAttachments($ticket, $pelapor, $uploadedFiles, 'pelapor');

            RequestLog::catat(
                requestId: $ticket->id,
                userId: $pelapor->id,
                action: 'dibuat',
                pesan: 'Tiket pengaduan baru berhasil diajukan oleh mahasiswa.',
                oldStatus: null,
                newStatus: 'diajukan',
                targetUserId: null,
                isInternal: false,
            );

            if ($prediction !== null) {
                $this->indoBertService->saveClassification($ticket, $prediction);

                RequestLog::catat(
                    requestId: $ticket->id,
                    userId: null,
                    action: 'klasifikasi_ai',
                    pesan: 'Asistensi klasifikasi IndoBERT disimpan untuk ditinjau petugas.',
                    oldStatus: 'diajukan',
                    newStatus: 'diajukan',
                    targetUserId: null,
                    isInternal: false,
                );
            }

            return $ticket->fresh(['service.category', 'location', 'attachments', 'aiClassification']);
        });
    }

    /**
     * Memperbarui status penanganan tiket oleh petugas/admin beserta tanggapan, catatan internal, dan lampiran.
     *
     * @param array<string, mixed> $data
     * @param array<int, UploadedFile> $uploadedFiles
     */
    public function perbaruiPenanganan(
        ComplaintTicket $ticket,
        User $petugas,
        array $data,
        array $uploadedFiles = []
    ): ComplaintTicket {
        $oldStatus = (string) $ticket->status;
        $newStatus = (string) $data['status'];

        $allowedNext = self::ALLOWED_TRANSITIONS[$oldStatus] ?? [];
        if (!in_array($newStatus, $allowedNext, true)) {
            throw ValidationException::withMessages([
                'status' => "Transisi status dari '{$oldStatus}' ke '{$newStatus}' tidak diperbolehkan.",
            ]);
        }

        $tanggapan = trim((string) ($data['tanggapan'] ?? ''));
        $catatanInternal = trim((string) ($data['catatan_internal'] ?? ''));

        return DB::transaction(function () use (
            $ticket,
            $petugas,
            $data,
            $oldStatus,
            $newStatus,
            $tanggapan,
            $catatanInternal,
            $uploadedFiles
        ): ComplaintTicket {
            $now = Carbon::now();
            $updates = [
                'status' => $newStatus,
            ];

            if ($ticket->assigned_to === null && $petugas->isStaff()) {
                $updates['assigned_to'] = $petugas->id;
            }

            if ($ticket->first_responded_at === null) {
                $updates['first_responded_at'] = $now;
            }

            if (!empty($data['prioritas'])) {
                $updates['prioritas'] = (string) $data['prioritas'];
            }

            if ($newStatus === 'selesai' && $oldStatus !== 'selesai') {
                $updates['completed_at'] = $now;
            } elseif ($oldStatus === 'selesai' && $newStatus === 'diproses') {
                $updates['completed_at'] = null;
            } elseif ($newStatus === 'ditutup' && $oldStatus !== 'ditutup') {
                $updates['closed_at'] = $now;
            }

            $ticket->update($updates);

            $logAction = $this->resolveLogAction($oldStatus, $newStatus);
            $publicMessage = $tanggapan !== ''
                ? $tanggapan
                : "Status pengaduan diperbarui dari {$oldStatus} menjadi {$newStatus}.";

            RequestLog::catat(
                requestId: $ticket->id,
                userId: $petugas->id,
                action: $logAction,
                pesan: $publicMessage,
                oldStatus: $oldStatus,
                newStatus: $newStatus,
                targetUserId: $ticket->assigned_to,
                isInternal: false,
            );

            if ($catatanInternal !== '') {
                RequestLog::catat(
                    requestId: $ticket->id,
                    userId: $petugas->id,
                    action: 'catatan_internal',
                    pesan: $catatanInternal,
                    oldStatus: $oldStatus,
                    newStatus: $newStatus,
                    targetUserId: null,
                    isInternal: true,
                );
            }

            $this->storeAttachments($ticket, $petugas, $uploadedFiles, 'penanganan');

            Notification::kirim(
                userId: (int) $ticket->user_id,
                tipe: $oldStatus !== $newStatus ? 'status' : 'tanggapan',
                judul: 'Pembaruan Pengaduan ' . $ticket->kode_tiket,
                pesan: Str::limit($publicMessage, 240),
                requestId: $ticket->id,
            );

            return $ticket->fresh(['service.category', 'location', 'assignedStaff', 'attachments', 'logs.user']);
        });
    }

    /**
     * Menyimpan rating kepuasan dan ulasan mahasiswa setelah tiket berstatus selesai.
     */
    public function beriRating(ComplaintTicket $ticket, User $pelapor, int $rating, ?string $ulasan = null): ComplaintTicket
    {
        if ((int) $ticket->user_id !== (int) $pelapor->id) {
            throw ValidationException::withMessages([
                'rating' => 'Anda tidak berhak memberi rating pada pengaduan ini.',
            ]);
        }

        if ($ticket->status !== 'selesai') {
            throw ValidationException::withMessages([
                'rating' => 'Rating hanya dapat diberikan setelah pengaduan berstatus selesai.',
            ]);
        }

        $ticket->beriRating($rating, $ulasan !== null ? trim($ulasan) : null);

        return $ticket->fresh();
    }

    /**
     * Mengalihkan layanan atau divisi penanganan tiket serta mereset penugasan jika divisi berubah.
     */
    public function alihkanTiket(ComplaintTicket $ticket, User $actor, int $newServiceId, string $alasan): ComplaintTicket
    {
        if (in_array($ticket->status, ['ditutup', 'ditolak'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Pengaduan yang sudah ditutup atau ditolak tidak dapat dialihkan.',
            ]);
        }

        if ((int) $ticket->service_id === $newServiceId) {
            throw ValidationException::withMessages([
                'service_id' => 'Layanan tujuan harus berbeda dengan layanan saat ini.',
            ]);
        }

        $oldService = $ticket->service()->with('category')->first();
        $newService = Service::with('category')->where('is_active', true)->findOrFail($newServiceId);
        $cleanAlasan = trim($alasan);

        return DB::transaction(function () use ($ticket, $actor, $oldService, $newService, $cleanAlasan): ComplaintTicket {
            $categoryChanged = (int) ($oldService?->category_id ?? 0) !== (int) $newService->category_id;

            $updates = [
                'service_id' => $newService->id,
            ];

            if ($categoryChanged) {
                $updates['assigned_to'] = null;
            }

            if ($ticket->first_responded_at === null) {
                $updates['first_responded_at'] = Carbon::now();
            }

            $ticket->update($updates);

            $oldLabel = $oldService?->category?->nama
                ? "{$oldService->category->nama} - {$oldService->nama}"
                : ($oldService?->nama ?? 'Layanan sebelumnya');
            $newLabel = $newService->category?->nama
                ? "{$newService->category->nama} - {$newService->nama}"
                : $newService->nama;

            $message = "Pengaduan dialihkan dari {$oldLabel} ke {$newLabel}. Alasan: {$cleanAlasan}";

            RequestLog::catat(
                requestId: $ticket->id,
                userId: $actor->id,
                action: 'dialihkan',
                pesan: $message,
                oldStatus: $ticket->status,
                newStatus: $ticket->status,
                targetUserId: null,
                isInternal: false,
            );

            Notification::kirim(
                userId: (int) $ticket->user_id,
                tipe: 'status',
                judul: 'Pengaduan Dialihkan ' . $ticket->kode_tiket,
                pesan: Str::limit($message, 240),
                requestId: $ticket->id,
            );

            if ($categoryChanged) {
                $destinationStaffIds = User::where('role', 'petugas')
                    ->where('is_active', true)
                    ->where('category_id', $newService->category_id)
                    ->pluck('id');

                foreach ($destinationStaffIds as $staffId) {
                    Notification::kirim(
                        userId: (int) $staffId,
                        tipe: 'penugasan',
                        judul: 'Pengaduan Dialihkan ke Divisi Anda ' . $ticket->kode_tiket,
                        pesan: Str::limit($message, 240),
                        requestId: $ticket->id,
                    );
                }
            }

            return $ticket->fresh(['user:id,nama', 'service.category', 'location', 'assignedStaff', 'logs']);
        });
    }

    /**
     * Meninjau atau mengoreksi rekomendasi klasifikasi AI IndoBERT pada tiket.
     *
     * @param array<string, mixed> $data
     */
    public function reviewKlasifikasiAi(ComplaintTicket $ticket, User $reviewer, array $data): AiClassification
    {
        $classification = $ticket->aiClassification()->first();

        if ($classification === null) {
            throw ValidationException::withMessages([
                'ai' => 'Tiket ini tidak memiliki hasil klasifikasi AI untuk ditinjau.',
            ]);
        }

        return DB::transaction(function () use ($ticket, $classification, $reviewer, $data): AiClassification {
            $status = (string) $data['review_status'];

            if ($status === 'sesuai') {
                $classification->review('sesuai', (int) $reviewer->id);
                $logMessage = 'Rekomendasi klasifikasi AI IndoBERT dinyatakan sesuai oleh petugas.';
            } else {
                $classification->koreksi(
                    categoryId: (int) $data['predicted_category_id'],
                    prioritas: (string) $data['predicted_priority'],
                    reviewerId: (int) $reviewer->id,
                    serviceId: isset($data['predicted_service_id']) ? (int) $data['predicted_service_id'] : null,
                );
                $logMessage = 'Rekomendasi klasifikasi AI IndoBERT dikoreksi oleh petugas.';
            }

            RequestLog::catat(
                requestId: $ticket->id,
                userId: $reviewer->id,
                action: 'klasifikasi_ai',
                pesan: $logMessage,
                oldStatus: $ticket->status,
                newStatus: $ticket->status,
                targetUserId: null,
                isInternal: true,
            );

            return $classification->fresh(['predictedCategory', 'predictedService']);
        });
    }

    /**
     * Menambahkan komentar pemohon mahasiswa pada tiket aktif dan memberi notifikasi petugas tertugas.
     */
    public function tambahKomentarMahasiswa(ComplaintTicket $ticket, User $pelapor, string $pesan): RequestLog
    {
        if ((int) $ticket->user_id !== (int) $pelapor->id) {
            throw ValidationException::withMessages([
                'pesan' => 'Anda tidak berhak mengirim komentar pada pengaduan ini.',
            ]);
        }

        if (!in_array($ticket->status, ['diajukan', 'diverifikasi', 'diproses'], true)) {
            throw ValidationException::withMessages([
                'pesan' => 'Komentar hanya dapat dikirim saat pengaduan masih aktif ditangani.',
            ]);
        }

        $cleanPesan = trim($pesan);

        return DB::transaction(function () use ($ticket, $pelapor, $cleanPesan): RequestLog {
            $log = RequestLog::catat(
                requestId: $ticket->id,
                userId: $pelapor->id,
                action: 'komentar_pemohon',
                pesan: $cleanPesan,
                oldStatus: $ticket->status,
                newStatus: $ticket->status,
                targetUserId: $ticket->assigned_to,
                isInternal: false,
            );

            if ($ticket->assigned_to !== null) {
                Notification::kirim(
                    userId: (int) $ticket->assigned_to,
                    tipe: 'tanggapan',
                    judul: 'Komentar Mahasiswa pada ' . $ticket->kode_tiket,
                    pesan: Str::limit($cleanPesan, 240),
                    requestId: $ticket->id,
                );
            }

            return $log;
        });
    }

    /**
     * Menghasilkan kode tiket yang dijamin unik di tabel requests.
     */
    private function generateUniqueKodeTiket(): string
    {
        do {
            $kode = ComplaintTicket::generateKodeTiket();
        } while (ComplaintTicket::where('kode_tiket', $kode)->exists());

        return $kode;
    }

    /**
     * Menyimpan lampiran fisik ke disk public dengan nama acak UUID.
     *
     * @param array<int, UploadedFile> $uploadedFiles
     */
    private function storeAttachments(
        ComplaintTicket $ticket,
        User $uploader,
        array $uploadedFiles,
        string $tipeLampiran
    ): void {
        foreach ($uploadedFiles as $file) {
            if (!$file instanceof UploadedFile || !$file->isValid()) {
                continue;
            }

            $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
            $storedName = Str::uuid()->toString() . '.' . $extension;
            $storedPath = $file->storeAs('attachments/' . $ticket->id, $storedName, 'public');

            if ($storedPath === false) {
                continue;
            }

            Attachment::create([
                'request_id'    => $ticket->id,
                'uploaded_by'   => $uploader->id,
                'tipe_lampiran' => $tipeLampiran,
                'file_name'     => Str::limit($file->getClientOriginalName(), 150, ''),
                'file_path'     => $storedPath,
                'file_type'     => $file->getMimeType() ?? 'application/octet-stream',
                'file_ext'      => Str::limit($extension, 10, ''),
                'file_size'     => (int) ($file->getSize() ?? 0),
                'created_at'    => Carbon::now(),
            ]);
        }
    }

    private function resolveLogAction(string $oldStatus, string $newStatus): string
    {
        if ($oldStatus === $newStatus) {
            return 'tanggapan_petugas';
        }

        if ($oldStatus === 'selesai' && $newStatus === 'diproses') {
            return 'dibuka_kembali';
        }

        return match ($newStatus) {
            'diverifikasi' => 'diverifikasi',
            'selesai'      => 'diselesaikan',
            'ditutup'      => 'ditutup',
            'ditolak'      => 'ditolak',
            default        => 'status_diubah',
        };
    }
}
