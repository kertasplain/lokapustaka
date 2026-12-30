<?php

namespace App\Http\Controllers\Pustakawan;

use App\Http\Controllers\Controller;
use App\Services\DashboardRingkasService;
use App\Services\WilayahCacheService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(
        private readonly WilayahCacheService $wilayahCache,
        private readonly DashboardRingkasService $dashboardRingkas,
    ) {}

    public function index(Request $request): Response
    {
        $magelang = $this->wilayahCache->getDefaultKabupaten();
        $user = $request->user();

        return Inertia::render('Dashboard', [
            'roleTitle' => 'Dashboard Pustakawan',
            'roleSubtitle' => 'Ringkasan data INLISLite v3.3, rekap perpustakaan se-Kabupaten Magelang, serta agenda Calendar of Event.',
            'wilayah' => "{$magelang['nama']}, {$magelang['provinsi_nama']}",
            'isPustakawanDashboard' => true,
            'canVerifyPerpustakaan' => (bool) ($user && ($user->can('perpustakaan.verify') || $user->can('perpustakaan.badge'))),
            'inlisliteSummary' => $this->dashboardRingkas->getInlisliteSummary(),
            'rekapMagelang' => $this->dashboardRingkas->getRekapMagelang(),
            'eventSummary' => $this->dashboardRingkas->getEventSummary(),
        ]);
    }
}
