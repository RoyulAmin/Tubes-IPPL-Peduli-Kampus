<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class EnsureUserRole
{
    private const ROLE_ALIASES = [
        'student'    => 'user',
        'user'       => 'user',
        'staff'      => 'petugas',
        'petugas'    => 'petugas',
        'admin'      => 'superadmin',
        'superadmin' => 'superadmin',
    ];

    /**
     * Memastikan pengguna terautentikasi, aktif, dan memiliki salah satu role yang diizinkan.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Akun Anda dinonaktifkan. Silakan hubungi Administrator.',
            ]);
        }

        $allowedRoles = array_map(
            static fn (string $role): string => self::ROLE_ALIASES[strtolower(trim($role))] ?? strtolower(trim($role)),
            $roles
        );

        if ($allowedRoles !== [] && !in_array($user->role, $allowedRoles, true)) {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        return $next($request);
    }
}
