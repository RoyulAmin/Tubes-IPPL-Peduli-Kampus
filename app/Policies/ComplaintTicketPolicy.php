<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ComplaintTicket;
use App\Models\User;

final class ComplaintTicketPolicy
{
    /**
     * Super Admin memiliki akses penuh kecuali aksi khusus mahasiswa (membuat tiket / memberi rating).
     */
    public function before(User $user, string $ability): ?bool
    {
        if (!$user->is_active) {
            return false;
        }

        if ($user->isSuperAdmin() && !in_array($ability, ['create', 'rate', 'comment'], true)) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Mahasiswa hanya melihat tiket miliknya; petugas hanya melihat tiket sesuai category_id divisinya.
     */
    public function view(User $user, ComplaintTicket $ticket): bool
    {
        if ($user->isStudent()) {
            return (int) $ticket->user_id === (int) $user->id;
        }

        if ($user->isStaff()) {
            return $this->belongsToStaffDepartment($user, $ticket);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isStudent() && $user->is_active;
    }

    /**
     * Petugas hanya boleh memperbarui status/penanganan tiket yang termasuk dalam divisinya.
     */
    public function updateStatus(User $user, ComplaintTicket $ticket): bool
    {
        if ($user->isStaff()) {
            return $this->belongsToStaffDepartment($user, $ticket);
        }

        return false;
    }

    /**
     * Catatan internal hanya dapat diakses oleh petugas divisi terkait dan superadmin.
     */
    public function viewInternalLogs(User $user, ComplaintTicket $ticket): bool
    {
        if ($user->isStaff()) {
            return $this->belongsToStaffDepartment($user, $ticket);
        }

        return false;
    }

    /**
     * Identitas asli pelapor pada tiket anonim hanya boleh dilihat pemilik, petugas divisi terkait, dan superadmin.
     */
    public function viewReporterIdentity(User $user, ComplaintTicket $ticket): bool
    {
        if (!$ticket->is_anonymous) {
            return $this->view($user, $ticket);
        }

        if ($user->isStudent()) {
            return (int) $ticket->user_id === (int) $user->id;
        }

        if ($user->isStaff()) {
            return $this->belongsToStaffDepartment($user, $ticket);
        }

        return false;
    }

    /**
     * Rating hanya dapat diberikan oleh mahasiswa pemilik tiket setelah status selesai dan belum pernah dirating.
     */
    public function rate(User $user, ComplaintTicket $ticket): bool
    {
        return $user->isStudent()
            && (int) $ticket->user_id === (int) $user->id
            && $ticket->status === 'selesai'
            && $ticket->rating === null;
    }

    /**
     * Mahasiswa pemilik tiket hanya boleh berkomentar saat tiket masih aktif ditangani.
     */
    public function comment(User $user, ComplaintTicket $ticket): bool
    {
        return $user->isStudent()
            && (int) $ticket->user_id === (int) $user->id
            && in_array($ticket->status, ['diajukan', 'diverifikasi', 'diproses'], true);
    }

    /**
     * Petugas hanya boleh mengalihkan tiket yang termasuk dalam divisinya.
     */
    public function transfer(User $user, ComplaintTicket $ticket): bool
    {
        if ($user->isStaff()) {
            return $this->belongsToStaffDepartment($user, $ticket);
        }

        return false;
    }

    /**
     * Petugas hanya boleh meninjau atau mengoreksi hasil AI tiket yang termasuk dalam divisinya.
     */
    public function reviewAi(User $user, ComplaintTicket $ticket): bool
    {
        if ($user->isStaff()) {
            return $this->belongsToStaffDepartment($user, $ticket);
        }

        return false;
    }

    private function belongsToStaffDepartment(User $user, ComplaintTicket $ticket): bool
    {
        if ($user->category_id === null) {
            return false;
        }

        $ticket->loadMissing('service');

        return $ticket->service !== null
            && (int) $ticket->service->category_id === (int) $user->category_id;
    }
}
