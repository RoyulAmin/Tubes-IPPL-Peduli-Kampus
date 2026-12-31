<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\RegisterStudentRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Tampilkan formulir registrasi mahasiswa.
     */
    public function showRegisterForm(Request $request): View|RedirectResponse|JsonResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        if ($request->wantsJson() || !view()->exists('login.register')) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Formulir registrasi mahasiswa siap diisi.',
                'data'    => [
                    'required_domain' => '@student.telkomuniversity.ac.id',
                    'fields'          => ['nama', 'email', 'nim_nip', 'no_hp', 'password', 'password_confirmation'],
                ],
            ]);
        }

        return view('login.register');
    }

    /**
     * Proses registrasi akun mahasiswa baru.
     */
    public function register(RegisterStudentRequest $request, AuthService $authService): RedirectResponse|JsonResponse
    {
        $user = $authService->registerStudent($request->validated());

        Auth::login($user);
        $request->session()->regenerate();

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Registrasi akun mahasiswa berhasil.',
                'data'    => new UserResource($user),
            ], 201);
        }

        return redirect()
            ->route('dashboard')
            ->with('success', 'Registrasi berhasil. Selamat datang di Telkomplain.');
    }

    /**
     * Tampilkan formulir login.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('login.login');
    }

    /**
     * Proses autentikasi login pengguna.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required'    => 'Email kampus wajib diisi.',
            'email.email'       => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            // Cek apakah akun aktif
            if (!Auth::user()->is_active) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'email' => 'Akun Anda dinonaktifkan. Silakan hubungi Administrator.',
                ]);
            }

            $request->session()->regenerate();

            return redirect()->intended(route('dashboard'));
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors([
                'email' => 'Email atau password yang Anda masukkan tidak sesuai.',
            ]);
    }

    /**
     * Proses logout pengguna.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
