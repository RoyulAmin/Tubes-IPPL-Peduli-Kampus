<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class AiClassification extends Model
{
    use HasFactory;

    protected $table = 'ai_classifications';
    public $timestamps = false;

    protected $fillable = [
        'request_id',
        'model_name',
        'predicted_category_id',
        'predicted_service_id',
        'predicted_priority',
        'confidence',
        'raw_response',
        'review_status',
        'reviewed_by',
        'reviewed_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'confidence'   => 'decimal:3',
            'raw_response' => 'array',
            'reviewed_at'  => 'datetime',
            'created_at'   => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(ComplaintTicket::class, 'request_id');
    }

    public function predictedCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'predicted_category_id');
    }

    public function predictedService(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'predicted_service_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function review(string $status, int $reviewerId): void
    {
        $this->update([
            'review_status' => $status,
            'reviewed_by'   => $reviewerId,
            'reviewed_at'   => Carbon::now(),
        ]);
    }

    public function koreksi(int $categoryId, string $prioritas, int $reviewerId, ?int $serviceId = null): void
    {
        $payload = [
            'predicted_category_id' => $categoryId,
            'predicted_priority'    => $prioritas,
            'review_status'         => 'dikoreksi',
            'reviewed_by'           => $reviewerId,
            'reviewed_at'           => Carbon::now(),
        ];

        if ($serviceId !== null) {
            $payload['predicted_service_id'] = $serviceId;
        }

        $this->update($payload);
    }

    public function scopeMenungguReview(Builder $query): Builder
    {
        return $query->where('review_status', 'menunggu');
    }
}
