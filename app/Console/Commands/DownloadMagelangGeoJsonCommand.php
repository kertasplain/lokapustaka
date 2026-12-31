<?php

namespace App\Console\Commands;

use App\Services\MagelangGeoService;
use Illuminate\Console\Command;
use Throwable;

class DownloadMagelangGeoJsonCommand extends Command
{
    protected $signature = 'sitemo:download-magelang-geojson {--output= : Path file tujuan (default: public/geojson/magelang.geojson)}';

    protected $description = 'Unduh sekali batas wilayah Kabupaten Magelang, kecamatan, dan titik perpustakaan dari OpenStreetMap ke file GeoJSON lokal.';

    public function handle(MagelangGeoService $geoService): int
    {
        $outputOption = (string) ($this->option('output') ?? '');
        $targetPath = $outputOption !== ''
            ? $outputOption
            : public_path(MagelangGeoService::PUBLIC_RELATIVE_PATH);

        $this->info('Mengunduh GeoJSON Kabupaten Magelang dari Nominatim & Overpass API...');

        try {
            $result = $geoService->downloadToPath($targetPath);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $kb = number_format($result['bytes'] / 1024, 1);
        $this->info("Berhasil disimpan ke {$result['path']} ({$kb} KB).");
        $this->table(
            ['Layer', 'Jumlah Fitur'],
            [
                ['kabupaten', $result['kabupaten_count']],
                ['kecamatan', $result['kecamatan_count']],
                ['library', $result['library_count']],
            ],
        );

        return self::SUCCESS;
    }
}
