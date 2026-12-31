<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class RequestLog extends Model
{
    use HasFactory;

    protected $table = 'request_logs';
    public $timestamps = false;

    protected $fillable = [
        'request_id',
        'user_id',
        'action',
        'old_status',
        'new_status',
        'target_user_id',
        'pesan',
        'is_internal',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'is_internal' => 'boolean',
            'created_at'  => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(ComplaintTicket::class, 'request_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }

    public static function catat(
        int $requestId,
        ?int $userId,
        string $action,
        ?string $pesan = null,
        ?string $oldStatus = null,
        ?string $newStatus = null,
        ?int $targetUserId = null,
        bool $isInternal = false
    ): self {
        return self::create([
            'request_id'     => $requestId,
            'user_id'        => $userId,
            'action'         => $action,
            'pesan'          => $pesan,
            'old_status'     => $oldStatus,
            'new_status'     => $newStatus,
            'target_user_id' => $targetUserId,
            'is_internal'    => $isInternal,
            'created_at'     => Carbon::now(),
        ]);
    }

    public function scopePublik(Builder $query): Builder
    {
        return $query->where('is_internal', false);
    }

    public function scopeCatatanInternal(Builder $query): Builder
    {
        return $query->where('is_internal', true);
    }

    public function scopeRiwayat(Builder $query, int $requestId): Builder
    {
        return $query->where('request_id', $requestId)->orderBy('created_at', 'asc');
    }
}
