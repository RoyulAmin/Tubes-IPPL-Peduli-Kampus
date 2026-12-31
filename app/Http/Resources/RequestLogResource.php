<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class RequestLogResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'request_id'  => $this->request_id,
            'action'      => $this->action,
            'old_status'  => $this->old_status,
            'new_status'  => $this->new_status,
            'pesan'       => $this->pesan,
            'is_internal' => (bool) $this->is_internal,
            'created_at'  => $this->created_at?->toIso8601String(),
        ];
    }
}
