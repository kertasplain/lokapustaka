<?php

namespace App\Http\Controllers;

use App\Enums\StatusVerifikasi;
use App\Models\Perpustakaan;
use App\Services\MasterJenisCacheService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicPerpustakaanSearchController extends Controller
{
    public function __construct(private readonly MasterJenisCacheService $jenisCache) {}

    public function __invoke(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));

        if (mb_strlen($q, 'UTF-8') < 2) {
            return response()->json([]);
        }

        $searchLower = '%'.mb_strtolower($q, 'UTF-8').'%';
        $jenisLabels = $this->jenisCache->getLabelMap();

        $results = Perpustakaan::query()
            ->where('status', '!=', StatusVerifikasi::Suspended->value)
            ->where(function (Builder $subQuery) use ($searchLower): void {
                $subQuery->whereRaw('LOWER(npp) LIKE ?', [$searchLower])
                    ->orWhereRaw('LOWER(nama) LIKE ?', [$searchLower])
                    ->orWhereRaw('LOWER(desa) LIKE ?', [$searchLower])
                    ->orWhereRaw('LOWER(kecamatan) LIKE ?', [$searchLower])
                    ->orWhereRaw('LOWER(alamat) LIKE ?', [$searchLower]);
            })
            ->orderBy('nama')
            ->limit(15)
            ->get(['id', 'npp', 'nama', 'jenis_perpustakaan', 'kecamatan', 'desa', 'alamat', 'status'])
            ->map(fn (Perpustakaan $item): array => [
                'id' => $item->id,
                'npp' => $item->npp,
                'nama' => $item->nama,
                'jenis_label' => $item->jenisLabel($jenisLabels),
                'kecamatan' => $item->kecamatan,
                'desa' => $item->desa,
                'alamat' => $item->alamat,
                'status_label' => $item->status?->label() ?? '-',
            ])
            ->values()
            ->all();

        return response()->json($results);
    }
}
