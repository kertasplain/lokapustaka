<?php

namespace App\Services;

use App\Enums\JenisPerpustakaan;
use App\Models\MasterJenisPerpustakaan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class MasterJenisCacheService
{
    public const CACHE_KEY = 'ref:jenis_perpustakaans';

    /**
     * @return list<array{id: int, kode: string, nama: string, deskripsi: ?string, urutan: int, is_active: bool}>
     */
    public function all(): array
    {
        try {
            if (! Schema::hasTable('jenis_perpustakaans')) {
                return $this->fallbackDefaults();
            }

            /** @var list<array{id: int, kode: string, nama: string, deskripsi: ?string, urutan: int, is_active: bool}> $items */
            $items = Cache::remember(
                self::CACHE_KEY,
                now()->addHours(12),
                function (): array {
                    $rows = MasterJenisPerpustakaan::query()
                        ->orderBy('urutan')
                        ->orderBy('nama')
                        ->get(['id', 'kode', 'nama', 'deskripsi', 'urutan', 'is_active'])
                        ->map(fn (MasterJenisPerpustakaan $item): array => [
                            'id' => (int) $item->id,
                            'kode' => (string) $item->kode,
                            'nama' => (string) $item->nama,
                            'deskripsi' => $item->deskripsi,
                            'urutan' => (int) $item->urutan,
                            'is_active' => (bool) $item->is_active,
                        ])
                        ->values()
                        ->all();

                    return $rows !== [] ? $rows : $this->fallbackDefaults();
                },
            );

            return $items;
        } catch (Throwable) {
            return $this->fallbackDefaults();
        }
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function getActiveOptions(): array
    {
        return array_values(array_map(
            fn (array $item): array => [
                'value' => $item['kode'],
                'label' => $item['nama'],
            ],
            array_filter($this->all(), fn (array $item): bool => $item['is_active']),
        ));
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function getAllOptions(): array
    {
        return array_map(
            fn (array $item): array => [
                'value' => $item['kode'],
                'label' => $item['nama'],
            ],
            $this->all(),
        );
    }

    /**
     * @return list<string>
     */
    public function getValidCodes(): array
    {
        $codes = array_column(
            array_filter($this->all(), fn (array $item): bool => $item['is_active']),
            'kode',
        );

        return array_values($codes !== [] ? $codes : JenisPerpustakaan::values());
    }

    /**
     * @return array<string, string>
     */
    public function getLabelMap(): array
    {
        $map = [];

        foreach ($this->all() as $item) {
            $map[$item['kode']] = $item['nama'];
        }

        return $map;
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return list<array{id: int, kode: string, nama: string, deskripsi: ?string, urutan: int, is_active: bool}>
     */
    private function fallbackDefaults(): array
    {
        $items = [];
        $urutan = 1;

        foreach (JenisPerpustakaan::cases() as $case) {
            $items[] = [
                'id' => 0,
                'kode' => $case->value,
                'nama' => $case->label(),
                'deskripsi' => null,
                'urutan' => $urutan++,
                'is_active' => true,
            ];
        }

        return $items;
    }
}
