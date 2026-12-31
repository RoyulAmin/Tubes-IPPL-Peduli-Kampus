<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\ComplaintTicket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan halaman utama (dashboard) dengan metrik pengaduan riil.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();

        // Tentukan query dasar berdasarkan peran pengguna
        if ($user && $user->isStudent()) {
            // Mahasiswa hanya melihat ringkasan tiket yang dilaporkannya
            $baseQuery = ComplaintTicket::where('user_id', $user->id);
        } elseif ($user && $user->isStaff() && $user->category_id) {
            // Petugas departemen memantau tiket sesuai kategori bidangnya
            $baseQuery = ComplaintTicket::forDepartment($user->category_id);
        } else {
            // Super Admin memantau seluruh tiket kampus
            $baseQuery = ComplaintTicket::query();
        }

        // Agregasi metrik status pengaduan
        $totalPengaduan = (clone $baseQuery)->count();
        $menungguDitinjau = (clone $baseQuery)->whereIn('status', ['diajukan', 'diverifikasi'])->count();
        $sedangDiproses = (clone $baseQuery)->where('status', 'diproses')->count();
        $selesai = (clone $baseQuery)->whereIn('status', ['selesai', 'ditutup'])->count();

        // 5 tiket terbaru untuk feed pengaduan
        $recentTickets = (clone $baseQuery)
            ->with(['service.category', 'location'])
            ->latest()
            ->take(5)
            ->get();

        // 3 pengumuman kampus aktif terbaru untuk widget Info Kampus di Dashboard
        $announcements = Announcement::terbaru(3)
            ->with('category:id,kode,nama')
            ->get();

        return view('dashboard.home', [
            'userName'         => $user?->nama ?? 'Civitas Akademika',
            'userRole'         => $user?->role ?? 'user',
            'totalPengaduan'   => $totalPengaduan,
            'menungguDitinjau' => $menungguDitinjau,
            'sedangDiproses'   => $sedangDiproses,
            'selesai'          => $selesai,
            'recentTickets'    => $recentTickets,
            'announcements'    => $announcements,
        ]);
    }
}
