<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\StoreKabupatenRequest;
use App\Http\Requests\Superadmin\StoreProvinsiRequest;
use App\Http\Requests\Superadmin\UpdateKabupatenRequest;
use App\Http\Requests\Superadmin\UpdateProvinsiRequest;
use App\Models\Kabupaten;
use App\Models\Provinsi;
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
        $search = trim((string) $request->query('search', ''));
        $provinsiId = (string) $request->query('provinsi_id', '');

        $provinsis = Provinsi::query()
            ->withCount(['kabupatens', 'perpustakaans'])
            ->orderBy('kode')
            ->get(['id', 'kode', 'nama']);

        $kabupatenQuery = Kabupaten::query()
            ->with('provinsi:id,nama')
            ->withCount(['perpustakaans', 'users'])
            ->orderBy('kode');

        if ($provinsiId !== '') {
            $kabupatenQuery->where('provinsi_id', (int) $provinsiId);
        }

        if ($search !== '') {
            $kabupatenQuery->where(function ($subQuery) use ($search): void {
                $subQuery->where('kode', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%");
            });
        }

        $kabupatens = $kabupatenQuery
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Kabupaten $kab): array => [
                'id' => $kab->id,
                'provinsi_id' => $kab->provinsi_id,
                'provinsi_nama' => $kab->provinsi?->nama,
                'kode' => $kab->kode,
                'nama' => $kab->nama,
                'tipe' => $kab->tipe,
                'perpustakaans_count' => $kab->perpustakaans_count,
                'users_count' => $kab->users_count,
            ]);

        return Inertia::render('Superadmin/Wilayah/Index', [
            'provinsis' => $provinsis,
            'kabupatens' => $kabupatens,
            'filters' => [
                'search' => $search,
                'provinsi_id' => $provinsiId,
            ],
        ]);
    }

    public function storeProvinsi(StoreProvinsiRequest $request): RedirectResponse
    {
        Provinsi::create($request->validated());

        $this->wilayahCache->forgetAll();
        Cache::forget('stats:global');

        return redirect()->route('superadmin.wilayah.index')
            ->with('success', 'Master provinsi berhasil ditambahkan.');
    }

    public function updateProvinsi(UpdateProvinsiRequest $request, Provinsi $provinsi): RedirectResponse
    {
        $provinsi->update($request->validated());

        $this->wilayahCache->forgetAll();
        Cache::forget('stats:global');

        return redirect()->route('superadmin.wilayah.index')
            ->with('success', 'Master provinsi berhasil diperbarui.');
    }

    public function destroyProvinsi(Provinsi $provinsi): RedirectResponse
    {
        if ($provinsi->kabupatens()->exists() || $provinsi->perpustakaans()->exists()) {
            return redirect()->route('superadmin.wilayah.index')
                ->with('error', 'Provinsi tidak dapat dihapus karena masih memiliki data kabupaten/kota atau perpustakaan.');
        }

        $provinsi->delete();

        $this->wilayahCache->forgetAll();
        Cache::forget('stats:global');

        return redirect()->route('superadmin.wilayah.index')
            ->with('success', 'Master provinsi berhasil dihapus.');
    }

    public function storeKabupaten(StoreKabupatenRequest $request): RedirectResponse
    {
        Kabupaten::create($request->validated());

        $this->wilayahCache->forgetAll();
        Cache::forget('stats:global');

        return redirect()->route('superadmin.wilayah.index')
            ->with('success', 'Master kabupaten/kota berhasil ditambahkan.');
    }

    public function updateKabupaten(UpdateKabupatenRequest $request, Kabupaten $kabupaten): RedirectResponse
    {
        $kabupaten->update($request->validated());

        $this->wilayahCache->forgetAll();
        Cache::forget('stats:global');

        return redirect()->route('superadmin.wilayah.index')
            ->with('success', 'Master kabupaten/kota berhasil diperbarui.');
    }

    public function destroyKabupaten(Kabupaten $kabupaten): RedirectResponse
    {
        if ($kabupaten->perpustakaans()->exists() || $kabupaten->users()->exists()) {
            return redirect()->route('superadmin.wilayah.index')
                ->with('error', 'Kabupaten/kota tidak dapat dihapus karena masih terkait dengan data perpustakaan atau admin.');
        }

        $kabupaten->delete();

        $this->wilayahCache->forgetAll();
        Cache::forget('stats:global');

        return redirect()->route('superadmin.wilayah.index')
            ->with('success', 'Master kabupaten/kota berhasil dihapus.');
    }
}
