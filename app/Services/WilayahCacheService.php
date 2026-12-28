<?php

namespace App\Services;

use App\Models\Kabupaten;
use App\Models\Provinsi;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class WilayahCacheService
{
    public const PROVINSI_KEY = 'ref:provinsis';

    public const KABUPATEN_KEY = 'ref:kabupatens';

    /**
     * @return Collection<int, Provinsi>
     */
    public function getProvinsis(): Collection
    {
        return Cache::remember(
            self::PROVINSI_KEY,
            now()->addHours(12),
            fn (): Collection => Provinsi::query()->orderBy('nama')->get(['id', 'kode', 'nama']),
        );
    }

    /**
     * @return Collection<int, Kabupaten>
     */
    public function getKabupatens(): Collection
    {
        return Cache::remember(
            self::KABUPATEN_KEY,
            now()->addHours(12),
            fn (): Collection => Kabupaten::query()->orderBy('nama')->get(['id', 'provinsi_id', 'kode', 'nama', 'tipe']),
        );
    }

    public function forgetAll(): void
    {
        Cache::forget(self::PROVINSI_KEY);
        Cache::forget(self::KABUPATEN_KEY);
    }
}
