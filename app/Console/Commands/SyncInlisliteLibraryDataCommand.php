<?php

namespace App\Console\Commands;

use App\Services\InlisliteLibrarySyncService;
use App\Services\InlisliteSettingService;
use Illuminate\Console\Command;

class SyncInlisliteLibraryDataCommand extends Command
{
    protected $signature = 'inlislite:sync-library-data
        {--scheduled : Mode terjadwal (hanya jalan jika aktif sesuai interval menit yang diatur)}';

    protected $description = 'Sinkronisasi data pengunjung, koleksi, anggota, dan sirkulasi DINAS PERPUSTAKAAN DAN KEARSIPAN KABUPATEN MAGELANG dari INLISLite v3.3 via SSH.';

    public function handle(
        InlisliteSettingService $settings,
        InlisliteLibrarySyncService $syncService,
    ): int {
        $config = $settings->config();

        if ($this->option('scheduled')) {
            if (! $config['sync_enabled']) {
                return self::SUCCESS;
            }

            $interval = (int) ($config['sync_interval_minutes'] ?? 10);
            if ($interval <= 0 || ! in_array($interval, InlisliteSettingService::ALLOWED_SYNC_INTERVALS, true)) {
                $interval = 10;
            }

            if (((int) now('Asia/Jakarta')->minute % $interval) !== 0) {
                return self::SUCCESS;
            }
        }

        $result = $syncService->syncLibraryData();

        if (! $result['ok']) {
            $this->error($result['message']);

            return self::FAILURE;
        }

        $this->info($result['message']);

        return self::SUCCESS;
    }
}
