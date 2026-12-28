<?php

namespace App\Http\Controllers\Mitra;

use App\Enums\StatusVerifikasi;
use App\Http\Controllers\Controller;
use App\Models\Perpustakaan;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $baseQuery = Perpustakaan::query()->forUser($request->user());

        $mitraStats = [
            'total' => (clone $baseQuery)->count(),
            'draft' => (clone $baseQuery)->withStatus(StatusVerifikasi::Draft)->count(),
            'pending' => (clone $baseQuery)->withStatus(StatusVerifikasi::Pending)->count(),
            'revision' => (clone $baseQuery)->withStatus(StatusVerifikasi::Revision)->count(),
            'verified' => (clone $baseQuery)->withStatus(StatusVerifikasi::Verified)->count(),
        ];

        return Inertia::render('Dashboard', [
            'roleTitle' => 'Dashboard Mitra Perpustakaan',
            'roleSubtitle' => 'Silakan lengkapi dan pantau status verifikasi profil perpustakaan berbasis NPP Anda.',
            'wilayah' => null,
            'mitraStats' => $mitraStats,
        ]);
    }
}
