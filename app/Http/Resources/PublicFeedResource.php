<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representasi publik Feed Transparansi dengan sensor penuh identitas pelapor anonim
 * dan tanpa catatan internal maupun kolom sensitif pengguna.
 */
final class PublicFeedResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isAnonymous = (bool) $this->is_anonymous;
        $pelapor = $isAnonymous
            ? 'Anonim'
            : ($this->relationLoaded('user') ? ($this->user?->nama ?? 'Mahasiswa') : 'Mahasiswa');

        $lokasi = $this->relationLoaded('location') ? $this->location?->nama_lengkap : null;
        if (is_string($this->detail_lokasi) && $this->detail_lokasi !== '') {
            $lokasi = $lokasi ? "{$lokasi} ({$this->detail_lokasi})" : $this->detail_lokasi;
        }

        $service = $this->relationLoaded('service') ? $this->service : null;
        $category = ($service !== null && $service->relationLoaded('category')) ? $service->category : null;

        return [
            'kode_tiket'               => $this->kode_tiket,
            'judul'                    => $this->judul,
            'deskripsi'                => $this->deskripsi,
            'status'                   => $this->status,
            'prioritas'                => $this->prioritas,
            'is_anonymous'             => $isAnonymous,
            'pelapor'                  => $pelapor,
            'kategori'                 => $category ? [
                'id'   => $category->id,
                'kode' => $category->kode,
                'nama' => $category->nama,
            ] : null,
            'layanan'                  => $service ? [
                'id'   => $service->id,
                'nama' => $service->nama,
            ] : null,
            'lokasi'                   => $lokasi ?: null,
            'rating'                   => $this->rating !== null ? (int) $this->rating : null,
            'waktu_respons_menit'      => $this->resource->hitungWaktuRespons(),
            'waktu_penyelesaian_menit' => $this->resource->hitungWaktuPenyelesaian(),
            'created_at'               => $this->created_at?->toIso8601String(),
            'completed_at'             => $this->completed_at?->toIso8601String(),
            'riwayat_publik'           => $this->whenLoaded('logs', fn (): array => $this->logs
                ->where('is_internal', false)
                ->values()
                ->map(static fn ($log): array => [
                    'action'     => $log->action,
                    'old_status' => $log->old_status,
                    'new_status' => $log->new_status,
                    'pesan'      => $log->pesan,
                    'created_at' => $log->created_at?->toIso8601String(),
                ])->all()),
        ];
    }
}
