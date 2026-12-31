<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

final class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'users';

    protected $fillable = [
        'nama',
        'email',
        'password',
        'nim_nip',
        'no_hp',
        'role',
        'category_id',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'password'  => 'hashed',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function reportedTickets(): HasMany
    {
        return $this->hasMany(ComplaintTicket::class, 'user_id');
    }

    public function assignedTickets(): HasMany
    {
        return $this->hasMany(ComplaintTicket::class, 'assigned_to');
    }

    public function requestLogs(): HasMany
    {
        return $this->hasMany(RequestLog::class, 'user_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class, 'uploaded_by');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function isStaff(): bool
    {
        return $this->role === 'petugas';
    }

    public function isStudent(): bool
    {
        return $this->role === 'user';
    }

    public function aktifkanAkun(): void
    {
        $this->update(['is_active' => true]);
    }

    public function nonaktifkanAkun(): void
    {
        $this->update(['is_active' => false]);
    }

    public function ubahProfil(array $data): bool
    {
        return $this->update(array_intersect_key($data, array_flip(['nama', 'no_hp'])));
    }

    public function ubahPassword(string $newPassword): bool
    {
        return $this->update(['password' => $newPassword]);
    }
}
