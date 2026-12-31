<?php

namespace App\Http\Controllers\BidangPerpustakaan;

use App\Enums\StatusVerifikasi;
use App\Http\Controllers\Controller;
use App\Models\Perpustakaan;
use App\Services\InvalidWhatsappMemberService;
use App\Services\WilayahCacheService;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly WilayahCacheService $wilayahCache,
        private readonly InvalidWhatsappMemberService $invalidWhatsappService,
    ) {}

    public function index(): Response
    {
        $magelang = $this->wilayahCache->getDefaultKabupaten();

        $bidangStats = Cache::remember(
            'stats:bidang',
            now()->addMinutes(10),
            function (): array {
                $baseQuery = Perpustakaan::query();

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
            'roleTitle' => 'Dashboard Admin Bidang Perpustakaan',
            'roleSubtitle' => 'Panel verifikasi pengajuan direktori perpustakaan se-Kabupaten Magelang.',
            'wilayah' => "{$magelang['nama']}, {$magelang['provinsi_nama']}",
            'bidangStats' => $bidangStats,
            'invalidWhatsappStats' => $this->invalidWhatsappService->getStats(),
        ]);
    }
}
