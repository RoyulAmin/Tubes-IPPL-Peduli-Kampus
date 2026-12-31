<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;

final class AnnouncementPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Announcement $announcement): bool
    {
        return $announcement->is_active || ($user !== null && $user->is_active && $user->isSuperAdmin());
    }

    public function manage(User $user): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }

    public function create(User $user): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $user->is_active && $user->isSuperAdmin();
    }
}
