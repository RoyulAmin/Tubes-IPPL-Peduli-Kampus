<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

final class ComplaintTicket extends Model
{
    use HasFactory;

    protected $table = 'requests';

    protected $fillable = [
        'kode_tiket',
        'user_id',
        'service_id',
        'location_id',
        'detail_lokasi',
        'judul',
        'deskripsi',
        'prioritas',
        'status',
        'is_anonymous',
        'assigned_to',
        'rating',
        'ulasan',
        'rated_at',
        'first_responded_at',
        'completed_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'is_anonymous'       => 'boolean',
            'rating'             => 'integer',
            'rated_at'           => 'datetime',
            'first_responded_at' => 'datetime',
            'completed_at'       => 'datetime',
            'closed_at'          => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function assignedStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(RequestLog::class, 'request_id')->latest();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'request_id');
    }

    public function aiClassification(): HasOne
    {
        return $this->hasOne(AiClassification::class, 'request_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'request_id');
    }

    public static function generateKodeTiket(): string
    {
        return 'TKT-' . date('Ymd') . '-' . strtoupper(Str::random(4));
    }

    public function verifikasi(): void
    {
        $this->update(['status' => 'diverifikasi']);
    }

    public function tugaskan(int $petugasId): void
    {
        $this->update([
            'assigned_to' => $petugasId,
            'status'      => 'diproses',
        ]);
    }

    public function alihkan(int $categoryId, ?int $serviceId = null): void
    {
        $data = [];
        if ($serviceId) {
            $data['service_id'] = $serviceId;
        }
        $this->update($data);
    }

    public function ubahStatus(string $statusBaru): void
    {
        $this->update(['status' => $statusBaru]);
    }

    public function ubahPrioritas(string $prioritasBaru): void
    {
        $this->update(['prioritas' => $prioritasBaru]);
    }

    public function selesaikan(): void
    {
        $this->update([
            'status'       => 'selesai',
            'completed_at' => Carbon::now(),
        ]);
    }

    public function bukaKembali(): void
    {
        $this->update([
            'status'       => 'diproses',
            'completed_at' => null,
        ]);
    }

    public function tutup(): void
    {
        $this->update([
            'status'    => 'ditutup',
            'closed_at' => Carbon::now(),
        ]);
    }

    public function tolak(string $alasan): void
    {
        $this->update(['status' => 'ditolak']);
    }

    public function beriRating(int $rating, ?string $ulasan = null): bool
    {
        return $this->update([
            'rating'   => $rating,
            'ulasan'   => $ulasan,
            'rated_at' => Carbon::now(),
        ]);
    }

    public function hitungWaktuRespons(): ?int
    {
        if (!$this->first_responded_at || !$this->created_at) {
            return null;
        }
        return (int) $this->created_at->diffInMinutes($this->first_responded_at);
    }

    public function hitungWaktuPenyelesaian(): ?int
    {
        if (!$this->completed_at || !$this->created_at) {
            return null;
        }
        return (int) $this->created_at->diffInMinutes($this->completed_at);
    }

    public function scopePublicFeed(Builder $query): Builder
    {
        return $query->whereIn('status', ['diproses', 'selesai', 'ditutup'])
                     ->orderBy('created_at', 'desc');
    }

    public function scopeForDepartment(Builder $query, int $categoryId): Builder
    {
        return $query->whereHas('service', function (Builder $q) use ($categoryId) {
            $q->where('category_id', $categoryId);
        });
    }

    public function scopeFilter(Builder $query, ?string $status = null, ?int $categoryId = null): Builder
    {
        return $query->when($status, fn($q) => $q->where('status', $status))
                     ->when($categoryId, fn($q) => $q->whereHas('service', fn($sub) => $sub->where('category_id', $categoryId)));
    }
}
