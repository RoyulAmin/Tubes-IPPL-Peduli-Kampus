<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Notification extends Model
{
    use HasFactory;

    protected $table = 'notifications';
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'request_id',
        'tipe',
        'judul',
        'pesan',
        'is_read',
        'read_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'is_read'    => 'boolean',
            'read_at'    => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(ComplaintTicket::class, 'request_id');
    }

    public static function kirim(int $userId, string $tipe, string $judul, string $pesan, ?int $requestId = null): self
    {
        return self::create([
            'user_id'    => $userId,
            'request_id' => $requestId,
            'tipe'       => $tipe,
            'judul'      => $judul,
            'pesan'      => $pesan,
            'is_read'    => false,
            'created_at' => Carbon::now(),
        ]);
    }

    public function tandaiDibaca(): void
    {
        $this->update([
            'is_read' => true,
            'read_at' => Carbon::now(),
        ]);
    }

    public static function tandaiSemuaDibaca(int $userId): void
    {
        self::where('user_id', $userId)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => Carbon::now(),
            ]);
    }

    public static function hitungBelumDibaca(int $userId): int
    {
        return self::where('user_id', $userId)->where('is_read', false)->count();
    }

    public function scopeUnread(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId)->where('is_read', false);
    }
}
