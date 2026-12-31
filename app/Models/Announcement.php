<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Announcement extends Model
{
    use HasFactory;

    protected $table = 'announcements';

    protected $fillable = [
        'category_id',
        'judul',
        'isi',
        'is_active',
        'created_by',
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

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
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

    public function scopeTerbaru(Builder $query, int $limit = 5): Builder
    {
        return $query->where('is_active', true)
                     ->orderByDesc('created_at')
                     ->orderByDesc('id')
                     ->limit($limit);
    }

    public function scopeByKategori(Builder $query, int $categoryId): Builder
    {
        return $query->where('category_id', $categoryId)
                     ->where('is_active', true);
    }
}
