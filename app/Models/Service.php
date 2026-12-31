<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Service extends Model
{
    use HasFactory;

    protected $table = 'services';

    protected $fillable = [
        'category_id',
        'nama',
        'deskripsi',
        'persyaratan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(ComplaintTicket::class, 'service_id');
    }

    public function aiClassifications(): HasMany
    {
        return $this->hasMany(AiClassification::class, 'predicted_service_id');
    }

    public function aktifkan(): void
    {
        $this->update(['is_active' => true]);
    }

    public function nonaktifkan(): void
    {
        $this->update(['is_active' => false]);
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeByKategori(Builder $query, int $categoryId): Builder
    {
        return $query->where('category_id', $categoryId);
    }
}
