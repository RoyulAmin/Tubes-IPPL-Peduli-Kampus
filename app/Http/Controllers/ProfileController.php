<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller profil pengguna yang sedang login (tampil data, ubah profil, dan ubah password).
 */
final class ProfileController extends Controller
{
    public function show(Request $request): View|JsonResponse
    {
        $user = $request->user()->loadMissing('category');

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Profil pengguna berhasil dimuat.',
                'data'    => new UserResource($user),
            ]);
        }

        return view('profil.show', [
            'profile' => $user,
        ]);
    }

    public function update(UpdateProfileRequest $request, AuthService $authService): RedirectResponse|JsonResponse
    {
        $updated = $authService->updateProfile($request->user(), $request->validated());

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Profil berhasil diperbarui.',
                'data'    => new UserResource($updated),
            ]);
        }

        return redirect()
            ->route('profil.show')
            ->with('success', 'Profil Anda berhasil diperbarui.');
    }

    public function updatePassword(UpdatePasswordRequest $request, AuthService $authService): RedirectResponse|JsonResponse
    {
        $authService->updatePassword($request->user(), (string) $request->validated('password'));
        $request->session()->regenerate();

        if ($request->wantsJson()) {
            return response()->json([
                'status'  => 'success',
                'message' => 'Password berhasil diperbarui.',
            ]);
        }

        return redirect()
            ->route('profil.show')
            ->with('success', 'Password Anda berhasil diperbarui.');
    }
}
