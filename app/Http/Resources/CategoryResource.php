<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'kode'           => $this->kode,
            'nama'           => $this->nama,
            'deskripsi'      => $this->deskripsi,
            'is_active'      => (bool) $this->is_active,
            'services_count' => $this->whenCounted('services'),
            'users_count'    => $this->whenCounted('users'),
            'services'       => ServiceResource::collection($this->whenLoaded('services')),
        ];
    }
}
