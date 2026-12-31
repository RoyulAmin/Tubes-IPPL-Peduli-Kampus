<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AiClassificationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                    => $this->id,
            'request_id'            => $this->request_id,
            'model_name'            => $this->model_name,
            'predicted_category_id' => $this->predicted_category_id,
            'predicted_service_id'  => $this->predicted_service_id,
            'predicted_priority'    => $this->predicted_priority,
            'confidence'            => $this->confidence !== null ? (float) $this->confidence : null,
            'review_status'         => $this->review_status,
            'reviewed_by'           => $this->reviewed_by,
            'reviewed_at'           => $this->reviewed_at?->toIso8601String(),
            'predicted_category'    => $this->whenLoaded('predictedCategory', fn (): ?array => $this->predictedCategory ? [
                'id'   => $this->predictedCategory->id,
                'kode' => $this->predictedCategory->kode,
                'nama' => $this->predictedCategory->nama,
            ] : null),
            'predicted_service'     => $this->whenLoaded('predictedService', fn (): ?array => $this->predictedService ? [
                'id'   => $this->predictedService->id,
                'nama' => $this->predictedService->nama,
            ] : null),
        ];
    }
}
