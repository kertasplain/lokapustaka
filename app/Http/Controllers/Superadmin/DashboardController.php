<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\StatusVerifikasi;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\MasterJenisPerpustakaan;
use App\Models\Perpustakaan;
use App\Models\User;
use App\Services\DashboardRingkasService;
use App\Services\MasterJenisCacheService;
use App\Services\SiteSettingCacheService;
use App\Services\WilayahCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class DashboardController extends Controller
{
    public function __construct(
        private readonly WilayahCacheService $wilayahCache,
        private readonly SiteSettingCacheService $siteSettings,
        private readonly MasterJenisCacheService $jenisCache,
        private readonly DashboardRingkasService $dashboardRingkas,
    ) {}

    public function index(): Response
    {
        $magelang = $this->wilayahCache->getDefaultKabupaten();

        $globalStats = Cache::remember('stats:global', now()->addMinutes(10), function (): array {
            $countsByJenis = Perpustakaan::query()
                ->select('jenis_perpustakaan', DB::raw('COUNT(*) as total'))
                ->groupBy('jenis_perpustakaan')
                ->pluck('total', 'jenis_perpustakaan');

            $perJenis = array_map(
                fn (array $opt): array => [
                    'value' => $opt['value'],
                    'label' => $opt['label'],
                    'total' => (int) ($countsByJenis->get($opt['value']) ?? 0),
                ],
                $this->jenisCache->getAllOptions(),
            );

            $topKecamatan = Perpustakaan::query()
                ->select('kecamatan', DB::raw('COUNT(*) as total'))
                ->whereNotNull('kecamatan')
                ->groupBy('kecamatan')
                ->orderByDesc('total')
                ->orderBy('kecamatan')
                ->limit(5)
                ->get()
                ->map(fn ($row): array => [
                    'nama' => $row->kecamatan,
                    'total' => (int) $row->total,
                ])
                ->all();

            return [
                'total' => Perpustakaan::query()->count(),
                'draft' => Perpustakaan::query()->withStatus(StatusVerifikasi::Draft)->count(),
                'pending' => Perpustakaan::query()->withStatus(StatusVerifikasi::Pending)->count(),
                'revision' => Perpustakaan::query()->withStatus(StatusVerifikasi::Revision)->count(),
                'verified' => Perpustakaan::query()->withStatus(StatusVerifikasi::Verified)->count(),
                'suspended' => Perpustakaan::query()->withStatus(StatusVerifikasi::Suspended)->count(),
                'per_jenis' => $perJenis,
                'total_kecamatan' => Kecamatan::query()->count(),
                'total_desa' => Desa::query()->count(),
                'total_jenis' => MasterJenisPerpustakaan::query()->count(),
                'total_admin_bidang' => User::query()->where('role', UserRole::AdminBidangPerpustakaan->value)->count(),
                'total_pustakawan' => User::query()->where('role', UserRole::Pustakawan->value)->count(),
                'total_mitra' => User::query()->where('role', UserRole::Mitra->value)->count(),
                'total_users' => User::query()->count(),
                'total_roles' => Role::query()->count(),
                'total_badge_tpbis' => Perpustakaan::query()->where('badge_tpbis', true)->count(),
                'total_badge_akreditasi' => Perpustakaan::query()->where('badge_akreditasi', true)->count(),
                'top_kecamatan' => $topKecamatan,
            ];
        });

        return Inertia::render('Dashboard', [
            'roleTitle' => 'Dashboard Superadmin',
            'roleSubtitle' => 'Panel pusat ringkasan data INLISLite v3.3, rekap perpustakaan Kabupaten Magelang, master wilayah, dan RBAC.',
            'wilayah' => "{$magelang['nama']}, {$magelang['provinsi_nama']}",
            'globalStats' => $globalStats,
            'inlisliteSummary' => $this->dashboardRingkas->getInlisliteSummary(),
            'rekapMagelang' => $this->dashboardRingkas->getRekapMagelang(),
            'eventSummary' => $this->dashboardRingkas->getEventSummary(),
        ]);
    }

    public function refreshCache(): RedirectResponse
    {
        Cache::forget('stats:global');
        Cache::forget('stats:bidang');
        Cache::forget('stats:public');
        $this->dashboardRingkas->forgetCache();
        $this->wilayahCache->forgetAll();
        $this->siteSettings->forget();
        $this->jenisCache->forget();

        return redirect()->route('superadmin.dashboard')
            ->with('success', 'Cache statistik, pengaturan website, dan master kecamatan berhasil disegarkan.');
    }
}
