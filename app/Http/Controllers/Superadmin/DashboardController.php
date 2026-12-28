<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusVerifikasi;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Kabupaten;
use App\Models\Perpustakaan;
use App\Models\Provinsi;
use App\Models\User;
use App\Services\WilayahCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private readonly WilayahCacheService $wilayahCache) {}

    public function index(): Response
    {
        $globalStats = Cache::remember('stats:global', now()->addMinutes(10), function (): array {
            $perJenis = array_map(
                fn (JenisPerpustakaan $jenis): array => [
                    'value' => $jenis->value,
                    'label' => $jenis->label(),
                    'total' => Perpustakaan::query()->where('jenis_perpustakaan', $jenis->value)->count(),
                ],
                JenisPerpustakaan::cases(),
            );

            $topProvinsi = Provinsi::query()
                ->withCount('perpustakaans')
                ->orderByDesc('perpustakaans_count')
                ->orderBy('nama')
                ->limit(5)
                ->get(['id', 'nama'])
                ->map(fn (Provinsi $prov): array => [
                    'id' => $prov->id,
                    'nama' => $prov->nama,
                    'total' => $prov->perpustakaans_count,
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
                'total_provinsi' => Provinsi::query()->count(),
                'total_kabupaten' => Kabupaten::query()->count(),
                'total_admin_kabupaten' => User::query()->where('role', UserRole::AdminKabupaten->value)->count(),
                'total_mitra' => User::query()->where('role', UserRole::Mitra->value)->count(),
                'top_provinsi' => $topProvinsi,
            ];
        });

        return Inertia::render('Dashboard', [
            'roleTitle' => 'Dashboard Superadmin',
            'roleSubtitle' => 'Panel pusat pengelolaan master wilayah, admin kabupaten, dan seluruh data perpustakaan NPP.',
            'wilayah' => null,
            'globalStats' => $globalStats,
        ]);
    }

    public function refreshCache(): RedirectResponse
    {
        Cache::forget('stats:global');
        $this->wilayahCache->forgetAll();

        return redirect()->route('superadmin.dashboard')
            ->with('success', 'Cache statistik global dan master wilayah berhasil disegarkan.');
    }
}
