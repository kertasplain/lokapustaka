<?php

namespace App\Http\Controllers\Mitra;

use App\Enums\StatusVerifikasi;
use App\Http\Controllers\Controller;
use App\Models\KunjunganBulanan;
use App\Models\Perpustakaan;
use App\Models\PerpustakaanClaimRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $tahun = (int) now()->year;
        $bulan = (int) now()->month;
        $baseQuery = Perpustakaan::query()->forUser($request->user());

        $total = (clone $baseQuery)->count();
        $sudahRekapIds = KunjunganBulanan::query()
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->whereIn('perpustakaan_id', (clone $baseQuery)->select('id'))
            ->pluck('perpustakaan_id');

        $totalKunjunganBulanIni = (int) KunjunganBulanan::query()
            ->where('tahun', $tahun)
            ->where('bulan', $bulan)
            ->whereIn('perpustakaan_id', (clone $baseQuery)->select('id'))
            ->sum('jumlah_kunjungan');

        $belumRekapQuery = (clone $baseQuery)
            ->where('status', '!=', StatusVerifikasi::Suspended->value)
            ->when($sudahRekapIds->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $sudahRekapIds));

        $belumRekapCount = (clone $belumRekapQuery)->count();
        $belumRekapList = (clone $belumRekapQuery)
            ->orderBy('nama')
            ->limit(5)
            ->get(['id', 'nama', 'npp'])
            ->map(fn (Perpustakaan $item): array => [
                'id' => $item->id,
                'nama' => $item->nama,
                'npp' => $item->npp,
            ])
            ->values()
            ->all();

        $mitraStats = [
            'total' => $total,
            'draft' => (clone $baseQuery)->withStatus(StatusVerifikasi::Draft)->count(),
            'pending' => (clone $baseQuery)->withStatus(StatusVerifikasi::Pending)->count(),
            'revision' => (clone $baseQuery)->withStatus(StatusVerifikasi::Revision)->count(),
            'verified' => (clone $baseQuery)->withStatus(StatusVerifikasi::Verified)->count(),
            'periode_bulan_ini' => KunjunganBulanan::namaBulan($bulan).' '.$tahun,
            'belum_rekap_bulan_ini' => $belumRekapCount,
            'total_kunjungan_bulan_ini' => $totalKunjunganBulanIni,
        ];

        $claimRequests = PerpustakaanClaimRequest::query()
            ->where('user_id', $request->user()->id)
            ->with(['perpustakaan:id,npp,nama,kecamatan,desa'])
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (PerpustakaanClaimRequest $claim): array => [
                'id' => $claim->id,
                'status' => $claim->status,
                'status_label' => $claim->statusLabel(),
                'catatan_pemohon' => $claim->catatan_pemohon,
                'catatan_reviewer' => $claim->catatan_reviewer,
                'created_at' => $claim->created_at?->format('d M Y H:i'),
                'reviewed_at' => $claim->reviewed_at?->format('d M Y H:i'),
                'perpustakaan_nama' => $claim->perpustakaan?->nama ?? '(TERHAPUS)',
                'perpustakaan_npp' => $claim->perpustakaan?->npp ?? '-',
                'perpustakaan_wilayah' => trim(implode(', ', array_filter([$claim->perpustakaan?->desa, $claim->perpustakaan?->kecamatan]))),
            ])
            ->values()
            ->all();

        $hasActiveOrApprovedClaim = $request->user()->hasLinkedPerpustakaanClaim();
        $canSubmitClaim = ! $hasActiveOrApprovedClaim;
        $latestRejectedClaim = $canSubmitClaim
            ? collect($claimRequests)->firstWhere('status', PerpustakaanClaimRequest::STATUS_REJECTED)
            : null;

        return Inertia::render('Dashboard', [
            'roleTitle' => 'Dashboard Mitra Perpustakaan',
            'roleSubtitle' => 'Silakan kelola profil perpustakaan, pengelola, koleksi, anggota, serta rekap kunjungan bulanan Anda.',
            'wilayah' => null,
            'mitraStats' => $mitraStats,
            'belumRekapList' => $belumRekapList,
            'claimRequests' => $claimRequests,
            'canSubmitClaim' => $canSubmitClaim,
            'latestRejectedClaim' => $latestRejectedClaim,
        ]);
    }
}
