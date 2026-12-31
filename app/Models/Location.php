<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Location extends Model
{
    use HasFactory;

    protected $table = 'locations';

    protected $fillable = [
        'gedung',
        'lantai',
        'ruangan',
        'keterangan',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(ComplaintTicket::class, 'location_id');
    }

    public function getNamaLengkapAttribute(): string
    {
        $parts = array_filter([$this->gedung, $this->lantai ? "Lantai {$this->lantai}" : null, $this->ruangan]);
        return implode(' - ', $parts);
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
}
