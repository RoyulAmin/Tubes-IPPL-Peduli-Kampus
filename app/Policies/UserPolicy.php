<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

final class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->is_active && $actor->isSuperAdmin();
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->is_active && ($actor->isSuperAdmin() || (int) $actor->id === (int) $target->id);
    }

    public function create(User $actor): bool
    {
        return $actor->is_active && $actor->isSuperAdmin();
    }

    public function update(User $actor, User $target): bool
    {
        return $actor->is_active && $actor->isSuperAdmin();
    }

    public function toggleActive(User $actor, User $target): bool
    {
        return $actor->is_active && $actor->isSuperAdmin() && (int) $actor->id !== (int) $target->id;
    }
}
