<?php

namespace App\Console\Commands;

use App\Models\Perpustakaan;
use App\Services\PerpusnasSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SyncPerpusnasNppCommand extends Command
{
    /**
     * Daftar 10 NPP contoh dari PerpustakaanSeeder yang dihapus saat opsi --replace-dummy digunakan.
     *
     * @var list<string>
     */
    private const DUMMY_NPPS = [
        '3308081000000001',
        '3308071000000002',
        '3308021000000003',
        '3308111000000004',
        '3308171000000005',
        '3308201000000006',
        '3308011000000007',
        '3308041000000008',
        '3308191000000009',
        '3308181000000010',
    ];

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'perpusnas:sync
        {--file= : Path file XLS/HTML/CSV/JSON hasil ekspor dari data.perpusnas.go.id}
        {--url= : Endpoint URL resmi JSON/CSV/HTML Perpusnas}
        {--token= : API Bearer token opsional}
        {--status=verified : Status default untuk data baru dengan NPP resmi (verified|pending)}
        {--all-regions : Izinkan sinkronisasi NPP di luar kode Kabupaten Magelang (3308)}
        {--replace-dummy : Hapus permanen 10 data contoh dari PerpustakaanSeeder sebelum impor}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sinkronkan direktori perpustakaan dengan data.perpusnas.go.id untuk Kabupaten Magelang.';

    public function handle(PerpusnasSyncService $syncService): int
    {
        $file = $this->option('file');
        $url = $this->option('url') ?: config('services.perpusnas.endpoint');
        $token = $this->option('token') ?: config('services.perpusnas.token');
        $status = in_array($this->option('status'), ['verified', 'pending'], true)
            ? (string) $this->option('status')
            : 'verified';
        $onlyMagelang = ! (bool) $this->option('all-regions');

        if ((bool) $this->option('replace-dummy')) {
            $deleted = Perpustakaan::query()
                ->withTrashed()
                ->whereIn('npp', self::DUMMY_NPPS)
                ->get()
                ->each(fn (Perpustakaan $item) => $item->forceDelete())
                ->count();

            Cache::forget('stats:global');
            Cache::forget('stats:bidang');
            Cache::forget('stats:public');

            $this->info("Data contoh dihapus: {$deleted} baris.");
        }

        if ($file) {
            if (! is_file((string) $file)) {
                $this->error("File tidak ditemukan: {$file}");

                return self::FAILURE;
            }

            $log = $syncService->syncFromFile((string) $file, null, $status, $onlyMagelang, (string) $file, 'cli');
        } elseif ($url) {
            $log = $syncService->syncFromEndpoint((string) $url, $token ? (string) $token : null, null, $status, $onlyMagelang, 'cli');
        } else {
            $this->error('Tentukan --file=path.xls/.csv atau --url=https://... (atau atur PERPUSNAS_SYNC_ENDPOINT di .env).');

            return self::FAILURE;
        }

        $this->table(
            ['Status', 'Diproses', 'Dibuat', 'Diperbarui', 'Dilewati'],
            [[strtoupper($log->status), $log->total_diproses, $log->total_dibuat, $log->total_diperbarui, $log->total_dilewati]],
        );

        $this->line($log->ringkasan ?? '');

        if ($log->status === 'failed') {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
