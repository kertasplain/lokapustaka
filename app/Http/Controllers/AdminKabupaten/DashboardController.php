<?php

namespace App\Http\Controllers\AdminKabupaten;

use App\Enums\StatusVerifikasi;
use App\Http\Controllers\Controller;
use App\Models\Perpustakaan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $user->loadMissing('kabupaten.provinsi');
        $kabupaten = $user->kabupaten;

        $adminStats = Cache::remember(
            "stats:kabupaten:{$user->kabupaten_id}",
            now()->addMinutes(10),
            function () use ($user): array {
                $baseQuery = Perpustakaan::query()->forKabupaten((int) $user->kabupaten_id);

                return [
                    'total_pengajuan' => (clone $baseQuery)->where('status', '!=', StatusVerifikasi::Draft->value)->count(),
                    'pending' => (clone $baseQuery)->withStatus(StatusVerifikasi::Pending)->count(),
                    'revision' => (clone $baseQuery)->withStatus(StatusVerifikasi::Revision)->count(),
                    'verified' => (clone $baseQuery)->withStatus(StatusVerifikasi::Verified)->count(),
                    'suspended' => (clone $baseQuery)->withStatus(StatusVerifikasi::Suspended)->count(),
                ];
            },
        );

        return Inertia::render('Dashboard', [
            'roleTitle' => 'Dashboard Admin Kabupaten/Kota',
            'roleSubtitle' => 'Panel verifikasi pengajuan data perpustakaan NPP untuk wilayah kerja Anda.',
            'wilayah' => $kabupaten ? "{$kabupaten->nama}, {$kabupaten->provinsi?->nama}" : null,
            'adminStats' => $adminStats,
        ]);
    }
}
