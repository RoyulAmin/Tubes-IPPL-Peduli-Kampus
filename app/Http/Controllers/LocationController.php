<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\LocationResource;
use App\Models\Location;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    /**
     * Tampilkan daftar lokasi kampus yang aktif.
     */
    public function index(): JsonResponse
    {
        $locations = Location::aktif()->get();

        return response()->json([
            'status' => 'success',
            'data'   => LocationResource::collection($locations),
        ]);
    }

    /**
     * Simpan data lokasi baru.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'gedung'     => ['required', 'string', 'max:50'],
            'lantai'     => ['nullable', 'string', 'max:10'],
            'ruangan'    => ['nullable', 'string', 'max:50'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ]);

        $location = Location::create($validated);

        return response()->json([
            'status'  => 'success',
            'message' => 'Lokasi berhasil ditambahkan.',
            'data'    => new LocationResource($location),
        ], 201);
    }

    /**
     * Tampilkan detail lokasi beserta jumlah tiket terkait tanpa mengekspos tiket mentah.
     */
    public function show(int $id): JsonResponse
    {
        $location = Location::withCount('tickets')->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data'   => new LocationResource($location),
        ]);
    }

    /**
     * Nonaktifkan lokasi kampus (Skeleton).
     */
    public function destroy(int $id): JsonResponse
    {
        $location = Location::findOrFail($id);
        $location->nonaktifkan();

        return response()->json([
            'status'  => 'success',
            'message' => 'Lokasi berhasil dinonaktifkan.',
        ]);
    }
}
