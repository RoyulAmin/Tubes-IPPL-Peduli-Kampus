<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AnnouncementResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'category_id' => $this->category_id,
            'judul'       => $this->judul,
            'isi'         => $this->isi,
            'is_active'   => (bool) $this->is_active,
            'category'    => $this->whenLoaded('category', fn (): ?array => $this->category ? [
                'id'   => $this->category->id,
                'kode' => $this->category->kode,
                'nama' => $this->category->nama,
            ] : null),
            'creator'     => $this->whenLoaded('creator', fn (): ?array => $this->creator ? [
                'id'   => $this->creator->id,
                'nama' => $this->creator->nama,
            ] : null),
            'created_at'  => $this->created_at?->toIso8601String(),
            'updated_at'  => $this->updated_at?->toIso8601String(),
        ];
    }
}
