<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\JenisPerpustakaan;
use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\StoreJenisPerpustakaanRequest;
use App\Http\Requests\Superadmin\UpdateJenisPerpustakaanRequest;
use App\Models\MasterJenisPerpustakaan;
use App\Models\Perpustakaan;
use App\Services\MasterJenisCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class MasterJenisPerpustakaanController extends Controller
{
    public function __construct(private readonly MasterJenisCacheService $jenisCache) {}

    public function index(): Response
    {
        $coreCodes = JenisPerpustakaan::values();

        $counts = Perpustakaan::query()
            ->selectRaw('jenis_perpustakaan, COUNT(*) as total')
            ->groupBy('jenis_perpustakaan')
            ->pluck('total', 'jenis_perpustakaan');

        $jenisList = MasterJenisPerpustakaan::query()
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get()
            ->map(fn (MasterJenisPerpustakaan $item): array => [
                'id' => $item->id,
                'kode' => $item->kode,
                'nama' => $item->nama,
                'deskripsi' => $item->deskripsi,
                'urutan' => (int) $item->urutan,
                'is_active' => (bool) $item->is_active,
                'is_core' => in_array($item->kode, $coreCodes, true),
                'perpustakaans_count' => (int) ($counts->get($item->kode) ?? 0),
            ])
            ->values()
            ->all();

        return Inertia::render('Superadmin/JenisPerpustakaan/Index', [
            'jenisList' => $jenisList,
        ]);
    }

    public function store(StoreJenisPerpustakaanRequest $request): RedirectResponse
    {
        MasterJenisPerpustakaan::create([
            'kode' => $request->validated('kode'),
            'nama' => $request->validated('nama'),
            'deskripsi' => $request->validated('deskripsi'),
            'urutan' => (int) ($request->validated('urutan') ?? 0),
            'is_active' => (bool) ($request->validated('is_active') ?? true),
        ]);

        $this->forgetCaches();

        return redirect()->route('superadmin.jenis-perpustakaan.index')
            ->with('success', 'Master jenis perpustakaan berhasil ditambahkan.');
    }

    public function update(UpdateJenisPerpustakaanRequest $request, MasterJenisPerpustakaan $jenisPerpustakaan): RedirectResponse
    {
        $oldKode = $jenisPerpustakaan->kode;
        $newKode = (string) $request->validated('kode');
        $isCore = in_array($oldKode, JenisPerpustakaan::values(), true);

        if ($isCore && $newKode !== $oldKode) {
            return redirect()->route('superadmin.jenis-perpustakaan.index')
                ->with('error', 'Kode jenis perpustakaan inti sistem tidak dapat diubah.');
        }

        $jenisPerpustakaan->update([
            'kode' => $isCore ? $oldKode : $newKode,
            'nama' => $request->validated('nama'),
            'deskripsi' => $request->validated('deskripsi'),
            'urutan' => (int) ($request->validated('urutan') ?? 0),
            'is_active' => $isCore ? true : (bool) ($request->validated('is_active') ?? true),
        ]);

        if (! $isCore && $oldKode !== $newKode) {
            Perpustakaan::query()
                ->where('jenis_perpustakaan', $oldKode)
                ->update(['jenis_perpustakaan' => $newKode]);
        }

        $this->forgetCaches();

        return redirect()->route('superadmin.jenis-perpustakaan.index')
            ->with('success', 'Master jenis perpustakaan berhasil diperbarui.');
    }

    public function destroy(MasterJenisPerpustakaan $jenisPerpustakaan): RedirectResponse
    {
        if (in_array($jenisPerpustakaan->kode, JenisPerpustakaan::values(), true)) {
            return redirect()->route('superadmin.jenis-perpustakaan.index')
                ->with('error', 'Jenis perpustakaan inti sistem tidak dapat dihapus.');
        }

        if (Perpustakaan::query()->where('jenis_perpustakaan', $jenisPerpustakaan->kode)->exists()) {
            return redirect()->route('superadmin.jenis-perpustakaan.index')
                ->with('error', 'Jenis perpustakaan tidak dapat dihapus karena masih digunakan oleh data perpustakaan.');
        }

        $jenisPerpustakaan->delete();
        $this->forgetCaches();

        return redirect()->route('superadmin.jenis-perpustakaan.index')
            ->with('success', 'Master jenis perpustakaan berhasil dihapus.');
    }

    private function forgetCaches(): void
    {
        $this->jenisCache->forget();
        Cache::forget('stats:global');
        Cache::forget('stats:public');
        Cache::forget('stats:bidang');
    }
}
