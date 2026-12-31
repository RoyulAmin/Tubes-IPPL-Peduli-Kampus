<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller presentasi notifikasi milik pengguna yang sedang login.
 *
 * Seluruh query dibatasi pada user_id pengguna aktif. Aksi tandai-dibaca
 * memakai method model yang sudah ada (tandaiDibaca / tandaiSemuaDibaca).
 */
final class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $userId = (int) $request->user()->id;

        $notifications = Notification::query()
            ->where('user_id', $userId)
            ->with('ticket:id,kode_tiket')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('notifikasi.index', [
            'notifications' => $notifications,
            'unreadCount' => Notification::hitungBelumDibaca($userId),
        ]);
    }

    /**
     * Menandai satu notifikasi sebagai dibaca. Dengan input "buka=1", pengguna
     * diarahkan ke halaman pengaduan terkait (otorisasi tetap oleh route tujuan).
     */
    public function markAsRead(Request $request, Notification $notification): RedirectResponse
    {
        $user = $request->user();

        // Notifikasi milik pengguna lain diperlakukan seolah tidak ada.
        abort_unless((int) $notification->user_id === (int) $user->id, 404);

        if (! $notification->is_read) {
            $notification->tandaiDibaca();
        }

        $kode = $notification->ticket?->kode_tiket;
        if ($request->boolean('buka') && $kode !== null) {
            return $user->isStudent()
                ? redirect()->route('pengaduan.show', $kode)
                : redirect()->route('petugas.pengaduan.show', $kode);
        }

        return redirect()
            ->route('notifikasi.index', $request->only('page'))
            ->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        Notification::tandaiSemuaDibaca((int) $request->user()->id);

        return redirect()
            ->route('notifikasi.index')
            ->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
