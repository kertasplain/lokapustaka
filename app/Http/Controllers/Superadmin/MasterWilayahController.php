<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\StoreDesaRequest;
use App\Http\Requests\Superadmin\StoreKecamatanRequest;
use App\Http\Requests\Superadmin\UpdateDesaRequest;
use App\Http\Requests\Superadmin\UpdateKecamatanRequest;
use App\Models\Desa;
use App\Models\Kecamatan;
use App\Models\Perpustakaan;
use App\Services\WilayahCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class MasterWilayahController extends Controller
{
    public function __construct(private readonly WilayahCacheService $wilayahCache) {}

    public function index(Request $request): Response
    {
        $magelang = $this->wilayahCache->getDefaultKabupaten();
        $search = trim((string) $request->query('search', ''));
        $desaSearch = trim((string) $request->query('desa_search', ''));
        $kecamatanFilterId = $request->query('kecamatan_id') ? (int) $request->query('kecamatan_id') : null;
        $activeTab = (string) $request->query('tab', 'desa');

        $countsByKecamatan = Perpustakaan::query()
            ->selectRaw('kecamatan, COUNT(*) as total')
            ->whereNotNull('kecamatan')
            ->groupBy('kecamatan')
            ->pluck('total', 'kecamatan');

        $countsByKecamatanDesa = Perpustakaan::query()
            ->selectRaw('kecamatan, desa, COUNT(*) as total')
            ->whereNotNull('kecamatan')
            ->whereNotNull('desa')
            ->groupBy('kecamatan', 'desa')
            ->get()
            ->mapWithKeys(fn ($row): array => [
                $row->kecamatan.'||'.$row->desa => (int) $row->total,
            ]);

        $query = Kecamatan::query()->withCount('desas')->orderBy('kode');

        if ($search !== '') {
            $searchLower = '%'.mb_strtolower($search, 'UTF-8').'%';
            $query->where(function ($subQuery) use ($searchLower): void {
                $subQuery->whereRaw('LOWER(kode) LIKE ?', [$searchLower])
                    ->orWhereRaw('LOWER(nama) LIKE ?', [$searchLower]);
            });
        }

        $kecamatans = $query
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Kecamatan $kec): array => [
                'id' => $kec->id,
                'kode' => $kec->kode,
                'nama' => $kec->nama,
                'desas_count' => (int) $kec->desas_count,
                'perpustakaans_count' => (int) ($countsByKecamatan->get($kec->nama) ?? 0),
            ]);

        $kecamatanOptions = Kecamatan::query()
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama'])
            ->map(fn (Kecamatan $kec): array => [
                'id' => $kec->id,
                'kode' => $kec->kode,
                'nama' => $kec->nama,
            ])
            ->values()
            ->all();

        $groupedQuery = Kecamatan::query()
            ->orderBy('kode')
            ->with(['desas' => function ($desaQuery) use ($desaSearch): void {
                $desaQuery->orderBy('tipe', 'desc')->orderBy('nama');
                if ($desaSearch !== '') {
                    $desaSearchLower = '%'.mb_strtolower($desaSearch, 'UTF-8').'%';
                    $desaQuery->where(function ($subQuery) use ($desaSearchLower): void {
                        $subQuery->whereRaw('LOWER(nama) LIKE ?', [$desaSearchLower])
                            ->orWhereRaw('LOWER(kode) LIKE ?', [$desaSearchLower]);
                    });
                }
            }]);

        if ($kecamatanFilterId !== null) {
            $groupedQuery->where('id', $kecamatanFilterId);
        }

        $groupedDesas = $groupedQuery
            ->get()
            ->filter(fn (Kecamatan $kec): bool => $desaSearch === '' || $kec->desas->isNotEmpty())
            ->map(fn (Kecamatan $kec): array => [
                'id' => $kec->id,
                'kode' => $kec->kode,
                'nama' => $kec->nama,
                'total_desa' => $kec->desas->where('tipe', 'desa')->count(),
                'total_kelurahan' => $kec->desas->where('tipe', 'kelurahan')->count(),
                'desas' => $kec->desas
                    ->map(fn (Desa $desa): array => [
                        'id' => $desa->id,
                        'kecamatan_id' => $desa->kecamatan_id,
                        'kode' => $desa->kode,
                        'nama' => $desa->nama,
                        'tipe' => $desa->tipe,
                        'perpustakaans_count' => (int) ($countsByKecamatanDesa->get($kec->nama.'||'.$desa->nama) ?? 0),
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();

        return Inertia::render('Superadmin/Wilayah/Index', [
            'kecamatans' => $kecamatans,
            'kecamatanOptions' => $kecamatanOptions,
            'groupedDesas' => $groupedDesas,
            'summary' => [
                'total_kecamatan' => Kecamatan::query()->count(),
                'total_desa' => Desa::query()->where('tipe', 'desa')->count(),
                'total_kelurahan' => Desa::query()->where('tipe', 'kelurahan')->count(),
            ],
            'filters' => [
                'search' => $search,
                'desa_search' => $desaSearch,
                'kecamatan_id' => $kecamatanFilterId,
                'tab' => $activeTab,
            ],
            'wilayah' => "{$magelang['nama']}, {$magelang['provinsi_nama']}",
        ]);
    }

    public function storeKecamatan(StoreKecamatanRequest $request): RedirectResponse
    {
        $magelang = $this->wilayahCache->getDefaultKabupaten();

        Kecamatan::create([
            'kabupaten_id' => $magelang['id'],
            'kode' => $request->validated('kode'),
            'nama' => $request->validated('nama'),
        ]);

        $this->forgetCaches();

        return redirect()->route('superadmin.wilayah.index', ['tab' => 'kecamatan'])
            ->with('success', 'Master kecamatan berhasil ditambahkan.');
    }

    public function updateKecamatan(UpdateKecamatanRequest $request, Kecamatan $kecamatan): RedirectResponse
    {
        $oldNama = $kecamatan->nama;
        $newNama = $request->validated('nama');

        $kecamatan->update($request->validated());

        if ($oldNama !== $newNama) {
            Perpustakaan::query()
                ->where('kecamatan', $oldNama)
                ->update(['kecamatan' => $newNama]);
        }

        $this->forgetCaches();

        return redirect()->route('superadmin.wilayah.index', ['tab' => 'kecamatan'])
            ->with('success', 'Master kecamatan berhasil diperbarui.');
    }

    public function destroyKecamatan(Kecamatan $kecamatan): RedirectResponse
    {
        if (Perpustakaan::query()->where('kecamatan', $kecamatan->nama)->exists()) {
            return redirect()->route('superadmin.wilayah.index', ['tab' => 'kecamatan'])
                ->with('error', 'Kecamatan tidak dapat dihapus karena masih digunakan oleh data perpustakaan.');
        }

        if ($kecamatan->desas()->exists()) {
            return redirect()->route('superadmin.wilayah.index', ['tab' => 'kecamatan'])
                ->with('error', 'Kecamatan tidak dapat dihapus karena masih memiliki data desa/kelurahan.');
        }

        $kecamatan->delete();
        $this->forgetCaches();

        return redirect()->route('superadmin.wilayah.index', ['tab' => 'kecamatan'])
            ->with('success', 'Master kecamatan berhasil dihapus.');
    }

    public function storeDesa(StoreDesaRequest $request): RedirectResponse
    {
        Desa::create($request->validated());
        $this->forgetCaches();

        return redirect()->route('superadmin.wilayah.index', [
            'tab' => 'desa',
            'kecamatan_id' => $request->validated('kecamatan_id'),
        ])->with('success', 'Master desa/kelurahan berhasil ditambahkan.');
    }

    public function updateDesa(UpdateDesaRequest $request, Desa $desa): RedirectResponse
    {
        $oldKecamatanNama = $desa->kecamatan?->nama;
        $oldNama = $desa->nama;

        $desa->update($request->validated());
        $desa->load('kecamatan:id,nama');

        if ($oldKecamatanNama !== null && $oldNama !== $desa->nama) {
            Perpustakaan::query()
                ->where('kecamatan', $oldKecamatanNama)
                ->where('desa', $oldNama)
                ->update([
                    'kecamatan' => $desa->kecamatan?->nama ?? $oldKecamatanNama,
                    'desa' => $desa->nama,
                ]);
        }

        $this->forgetCaches();

        return redirect()->route('superadmin.wilayah.index', [
            'tab' => 'desa',
            'kecamatan_id' => $desa->kecamatan_id,
        ])->with('success', 'Master desa/kelurahan berhasil diperbarui.');
    }

    public function destroyDesa(Desa $desa): RedirectResponse
    {
        $kecamatanNama = $desa->kecamatan?->nama;

        if ($kecamatanNama && Perpustakaan::query()->where('kecamatan', $kecamatanNama)->where('desa', $desa->nama)->exists()) {
            return redirect()->route('superadmin.wilayah.index', ['tab' => 'desa'])
                ->with('error', 'Desa/kelurahan tidak dapat dihapus karena masih digunakan oleh data perpustakaan.');
        }

        $desa->delete();
        $this->forgetCaches();

        return redirect()->route('superadmin.wilayah.index', ['tab' => 'desa'])
            ->with('success', 'Master desa/kelurahan berhasil dihapus.');
    }

    private function forgetCaches(): void
    {
        $this->wilayahCache->forgetAll();
        Cache::forget('stats:global');
        Cache::forget('stats:public');
    }
}
