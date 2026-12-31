<?php

namespace App\Console\Commands;

use App\Services\InlisliteLibrarySyncService;
use App\Services\InlisliteSettingService;
use Illuminate\Console\Command;

class SyncInlisliteLibraryDataCommand extends Command
{
    protected $signature = 'inlislite:sync-library-data
        {--scheduled : Mode terjadwal (hanya jalan jika aktif setiap interval 30 menit WIB)}';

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

            if (((int) now('Asia/Jakarta')->minute % 30) !== 0) {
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
