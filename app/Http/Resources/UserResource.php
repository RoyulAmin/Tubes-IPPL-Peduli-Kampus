<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Representasi JSON aman untuk entitas User tanpa kolom sensitif.
 */
final class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'nama'       => $this->nama,
            'email'      => $this->email,
            'nim_nip'    => $this->nim_nip,
            'no_hp'      => $this->no_hp,
            'role'       => $this->role,
            'is_active'  => (bool) $this->is_active,
            'category'   => $this->whenLoaded('category', fn (): ?array => $this->category ? [
                'id'   => $this->category->id,
                'kode' => $this->category->kode,
                'nama' => $this->category->nama,
            ] : null),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
