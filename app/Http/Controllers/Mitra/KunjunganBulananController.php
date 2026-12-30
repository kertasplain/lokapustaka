<?php

namespace App\Http\Controllers\Mitra;

use App\Http\Controllers\Controller;
use App\Http\Requests\Mitra\StoreKunjunganBulananRequest;
use App\Models\KunjunganBulanan;
use App\Models\Perpustakaan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class KunjunganBulananController extends Controller
{
    public function store(StoreKunjunganBulananRequest $request, Perpustakaan $perpustakaan): RedirectResponse
    {
        $tahun = (int) $request->validated('tahun');
        $bulan = (int) $request->validated('bulan');

        $kunjungan = KunjunganBulanan::updateOrCreate(
            [
                'perpustakaan_id' => $perpustakaan->id,
                'tahun' => $tahun,
                'bulan' => $bulan,
            ],
            [
                'user_id' => $request->user()->id,
                'jumlah_kunjungan' => (int) $request->validated('jumlah_kunjungan'),
                'jumlah_anggota_baru' => (int) ($request->validated('jumlah_anggota_baru') ?? 0),
                'catatan' => $request->validated('catatan'),
            ],
        );

        $perpustakaan->syncJumlahPengunjungTerbaru();
        $this->forgetStatsCache();

        return redirect()->route('mitra.perpustakaan.show', $perpustakaan)
            ->with('success', "Rekap kunjungan periode {$kunjungan->periodeLabel()} berhasil disimpan.");
    }

    public function destroy(Request $request, Perpustakaan $perpustakaan, KunjunganBulanan $kunjungan): RedirectResponse
    {
        Gate::authorize('manageKunjungan', $perpustakaan);

        if ($kunjungan->perpustakaan_id !== $perpustakaan->id) {
            abort(404);
        }

        $kunjungan->delete();
        $perpustakaan->syncJumlahPengunjungTerbaru();
        $this->forgetStatsCache();

        return redirect()->route('mitra.perpustakaan.show', $perpustakaan)
            ->with('success', 'Rekap kunjungan bulanan berhasil dihapus.');
    }

    private function forgetStatsCache(): void
    {
        Cache::forget('stats:global');
        Cache::forget('stats:bidang');
        Cache::forget('stats:public');
    }
}
