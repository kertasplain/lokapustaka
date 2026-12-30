<?php

namespace App\Services;

use App\Models\Desa;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Models\Provinsi;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

class WilayahCacheService
{
    public const KODE_PROVINSI = '33';

    public const KODE_KABUPATEN = '3308';

    public const NAMA_PROVINSI = 'Jawa Tengah';

    public const NAMA_KABUPATEN = 'Kabupaten Magelang';

    public const KABUPATEN_KEY = 'ref:kabupaten_magelang';

    public const KECAMATAN_KEY = 'ref:kecamatans';

    public const DESA_KEY = 'ref:desas';

    /**
     * @return array{id: int, provinsi_id: int, kode: string, nama: string, provinsi_nama: string}
     */
    public function getDefaultKabupaten(): array
    {
        return Cache::remember(
            self::KABUPATEN_KEY,
            now()->addHours(12),
            function (): array {
                $kabupaten = Kabupaten::query()
                    ->with('provinsi:id,kode,nama')
                    ->where('kode', self::KODE_KABUPATEN)
                    ->first();

                if (! $kabupaten) {
                    $provinsi = Provinsi::firstOrCreate(
                        ['kode' => self::KODE_PROVINSI],
                        ['nama' => self::NAMA_PROVINSI],
                    );

                    $kabupaten = Kabupaten::firstOrCreate(
                        ['kode' => self::KODE_KABUPATEN],
                        [
                            'provinsi_id' => $provinsi->id,
                            'nama' => self::NAMA_KABUPATEN,
                            'tipe' => 'kabupaten',
                        ],
                    )->load('provinsi:id,kode,nama');
                }

                return [
                    'id' => (int) $kabupaten->id,
                    'provinsi_id' => (int) $kabupaten->provinsi_id,
                    'kode' => (string) $kabupaten->kode,
                    'nama' => (string) $kabupaten->nama,
                    'provinsi_nama' => (string) ($kabupaten->provinsi?->nama ?? self::NAMA_PROVINSI),
                ];
            },
        );
    }

    /**
     * @return list<array{id: int, kabupaten_id: int, kode: string, nama: string}>
     */
    public function getKecamatans(): array
    {
        return Cache::remember(
            self::KECAMATAN_KEY,
            now()->addHours(12),
            fn (): array => Kecamatan::query()
                ->orderBy('nama')
                ->get(['id', 'kabupaten_id', 'kode', 'nama'])
                ->map(fn (Kecamatan $kecamatan): array => [
                    'id' => (int) $kecamatan->id,
                    'kabupaten_id' => (int) $kecamatan->kabupaten_id,
                    'kode' => (string) $kecamatan->kode,
                    'nama' => (string) $kecamatan->nama,
                ])
                ->values()
                ->all(),
        );
    }

    /**
     * @return list<array{id: int, kecamatan_id: int, kecamatan_nama: string, kode: string, nama: string, tipe: string}>
     */
    public function getDesas(): array
    {
        try {
            if (! Schema::hasTable('desas')) {
                return [];
            }

            /** @var list<array{id: int, kecamatan_id: int, kecamatan_nama: string, kode: string, nama: string, tipe: string}> $items */
            $items = Cache::remember(
                self::DESA_KEY,
                now()->addHours(12),
                fn (): array => Desa::query()
                    ->join('kecamatans', 'kecamatans.id', '=', 'desas.kecamatan_id')
                    ->orderBy('kecamatans.nama')
                    ->orderBy('desas.nama')
                    ->get([
                        'desas.id',
                        'desas.kecamatan_id',
                        'kecamatans.nama as kecamatan_nama',
                        'desas.kode',
                        'desas.nama',
                        'desas.tipe',
                    ])
                    ->map(fn (Desa $desa): array => [
                        'id' => (int) $desa->id,
                        'kecamatan_id' => (int) $desa->kecamatan_id,
                        'kecamatan_nama' => (string) $desa->kecamatan_nama,
                        'kode' => (string) $desa->kode,
                        'nama' => (string) $desa->nama,
                        'tipe' => (string) $desa->tipe,
                    ])
                    ->values()
                    ->all(),
            );

            return $items;
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, list<array{id: int, kode: string, nama: string, tipe: string}>>
     */
    public function getDesasGroupedByKecamatan(): array
    {
        $grouped = [];

        foreach ($this->getDesas() as $desa) {
            $grouped[$desa['kecamatan_nama']][] = [
                'id' => $desa['id'],
                'kode' => $desa['kode'],
                'nama' => $desa['nama'],
                'tipe' => $desa['tipe'],
            ];
        }

        return $grouped;
    }

    public function forgetAll(): void
    {
        Cache::forget(self::KABUPATEN_KEY);
        Cache::forget(self::KECAMATAN_KEY);
        Cache::forget(self::DESA_KEY);
    }
}
