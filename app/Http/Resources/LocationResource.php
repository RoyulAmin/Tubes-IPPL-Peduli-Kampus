<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class LocationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'gedung'        => $this->gedung,
            'lantai'        => $this->lantai,
            'ruangan'       => $this->ruangan,
            'keterangan'    => $this->keterangan,
            'nama_lengkap'  => $this->nama_lengkap,
            'is_active'     => (bool) $this->is_active,
            'tickets_count' => $this->whenCounted('tickets'),
        ];
    }
}
