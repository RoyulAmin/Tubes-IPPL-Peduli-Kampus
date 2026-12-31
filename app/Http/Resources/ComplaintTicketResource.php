<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representasi JSON terstandar untuk ComplaintTicket dengan enkapsulasi privasi anonim
 * serta penyaringan catatan internal berdasarkan Policy otorisasi pengguna aktif.
 */
final class ComplaintTicketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $canViewIdentity = $viewer !== null && $viewer->can('viewReporterIdentity', $this->resource);
        $canViewInternal = $viewer !== null && $viewer->can('viewInternalLogs', $this->resource);

        return [
            'id'                       => $this->id,
            'kode_tiket'               => $this->kode_tiket,
            'judul'                    => $this->judul,
            'deskripsi'                => $this->deskripsi,
            'prioritas'                => $this->prioritas,
            'status'                   => $this->status,
            'is_anonymous'             => (bool) $this->is_anonymous,
            'detail_lokasi'            => $this->detail_lokasi,
            'pelapor'                  => $canViewIdentity
                ? ($this->relationLoaded('user') ? ($this->user?->nama ?? 'Mahasiswa') : 'Mahasiswa')
                : 'Anonim',
            'location'                 => $this->whenLoaded('location', fn (): ?array => $this->location ? [
                'id'           => $this->location->id,
                'gedung'       => $this->location->gedung,
                'lantai'       => $this->location->lantai,
                'ruangan'      => $this->location->ruangan,
                'nama_lengkap' => $this->location->nama_lengkap,
            ] : null),
            'service'                  => $this->whenLoaded('service', fn (): ?array => $this->service ? [
                'id'       => $this->service->id,
                'nama'     => $this->service->nama,
                'category' => ($this->service->relationLoaded('category') && $this->service->category) ? [
                    'id'   => $this->service->category->id,
                    'kode' => $this->service->category->kode,
                    'nama' => $this->service->category->nama,
                ] : null,
            ] : null),
            'assigned_staff'           => $this->whenLoaded('assignedStaff', fn (): ?array => $this->assignedStaff ? [
                'id'   => $this->assignedStaff->id,
                'nama' => $this->assignedStaff->nama,
            ] : null),
            'logs'                     => $this->whenLoaded('logs', fn (): array => ($canViewInternal
                ? $this->logs
                : $this->logs->where('is_internal', false))
                ->values()
                ->map(static fn ($log): array => [
                    'action'      => $log->action,
                    'old_status'  => $log->old_status,
                    'new_status'  => $log->new_status,
                    'pesan'       => $log->pesan,
                    'is_internal' => (bool) $log->is_internal,
                    'created_at'  => $log->created_at?->toIso8601String(),
                ])->all()),
            'rating'                   => $this->rating !== null ? (int) $this->rating : null,
            'ulasan'                   => $this->ulasan,
            'waktu_respons_menit'      => $this->resource->hitungWaktuRespons(),
            'waktu_penyelesaian_menit' => $this->resource->hitungWaktuPenyelesaian(),
            'created_at'               => $this->created_at?->toIso8601String(),
            'first_responded_at'       => $this->first_responded_at?->toIso8601String(),
            'completed_at'             => $this->completed_at?->toIso8601String(),
            'closed_at'                => $this->closed_at?->toIso8601String(),
        ];
    }
}
