<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\ImportPerpusnasFileRequest;
use App\Http\Requests\Superadmin\SyncPerpusnasEndpointRequest;
use App\Models\PerpusnasSyncLog;
use App\Models\Perpustakaan;
use App\Services\PerpusnasSyncService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PerpusnasSyncController extends Controller
{
    public function __construct(private readonly PerpusnasSyncService $syncService) {}

    public function index(): Response
    {
        $syncLogs = PerpusnasSyncLog::query()
            ->with('user:id,name')
            ->latest()
            ->limit(15)
            ->get()
            ->map(fn (PerpusnasSyncLog $log): array => [
                'id' => $log->id,
                'sumber' => strtoupper($log->sumber),
                'referensi' => $log->referensi,
                'status' => $log->status,
                'total_diproses' => $log->total_diproses,
                'total_dibuat' => $log->total_dibuat,
                'total_diperbarui' => $log->total_diperbarui,
                'total_dilewati' => $log->total_dilewati,
                'ringkasan' => $log->ringkasan,
                'detail_errors' => $log->detail_errors ?? [],
                'actor_nama' => $log->user?->name ?? 'CLI / Sistem',
                'created_at' => $log->created_at?->format('d M Y H:i'),
            ])
            ->values()
            ->all();

        $lastSyncedAt = Perpustakaan::query()
            ->where('sumber_data', 'perpusnas')
            ->max('perpusnas_synced_at');

        return Inertia::render('Superadmin/PerpusnasSync/Index', [
            'syncLogs' => $syncLogs,
            'stats' => [
                'total_perpusnas' => Perpustakaan::query()->where('sumber_data', 'perpusnas')->count(),
                'total_manual' => Perpustakaan::query()->where('sumber_data', '!=', 'perpusnas')->count(),
                'last_synced_at' => $lastSyncedAt ? date('d M Y H:i', strtotime((string) $lastSyncedAt)) : null,
            ],
            'config' => [
                'base_url' => (string) config('services.perpusnas.base_url', 'https://data.perpusnas.go.id'),
                'endpoint' => (string) (config('services.perpusnas.endpoint') ?? ''),
                'has_token' => filled(config('services.perpusnas.token')),
                'kabupaten_kode' => (string) config('services.perpusnas.kabupaten_kode', '3308'),
            ],
        ]);
    }

    public function importFile(ImportPerpusnasFileRequest $request): RedirectResponse
    {
        $uploaded = $request->file('file');
        $originalName = $uploaded->getClientOriginalName();
        $defaultStatus = (string) $request->validated('default_status');
        $onlyMagelang = $request->boolean('only_magelang', true);

        $log = $this->syncService->syncFromFile(
            $uploaded->getRealPath(),
            $request->user(),
            $defaultStatus,
            $onlyMagelang,
            $originalName,
        );

        $flashType = $log->status === 'failed' ? 'error' : 'success';

        return redirect()->route('superadmin.perpusnas-sync.index')
            ->with($flashType, $log->ringkasan);
    }

    public function syncEndpoint(SyncPerpusnasEndpointRequest $request): RedirectResponse
    {
        $token = $request->filled('api_token')
            ? (string) $request->validated('api_token')
            : (config('services.perpusnas.token') ? (string) config('services.perpusnas.token') : null);

        $log = $this->syncService->syncFromEndpoint(
            (string) $request->validated('endpoint_url'),
            $token,
            $request->user(),
            (string) $request->validated('default_status'),
            $request->boolean('only_magelang', true),
            'endpoint',
        );

        $flashType = $log->status === 'failed' ? 'error' : 'success';

        return redirect()->route('superadmin.perpusnas-sync.index')
            ->with($flashType, $log->ringkasan);
    }

    public function downloadTemplate(): StreamedResponse
    {
        $filename = 'template-sinkronisasi-perpusnas-magelang.csv';

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'NPP',
                'Nama Perpustakaan',
                'Jenis Perpustakaan',
                'Sub Jenis Perpustakaan',
                'Lembaga Induk',
                'Tahun Berdiri',
                'Alamat',
                'Kecamatan',
                'Desa',
                'Kode Pos',
                'No Telepon',
                'Email',
                'Website',
                'Jumlah Judul',
                'Jumlah Koleksi',
                'Jumlah Anggota',
                'Jam Layanan',
                'Status Akreditasi',
            ]);

            fputcsv($handle, [
                '3308081000000001',
                'Perpustakaan Daerah Kabupaten Magelang (DISPUSPA)',
                'Perpustakaan Umum',
                'KABUPATEN/KOTA',
                'DINAS PERPUSTAKAAN DAN KEARSIPAN KABUPATEN MAGELANG',
                '1985',
                'Jl. Letnan Tukiyat No. 2, Kota Mungkid',
                'Mungkid',
                'Sawitan',
                '56511',
                '(0293) 788240',
                'dispuspa@magelangkab.go.id',
                'https://dispuspa.magelangkab.go.id',
                '18500',
                '42000',
                '3200',
                'Senin - Jumat, 08:00 - 16:00',
                'A',
            ]);

            fputcsv($handle, [
                '3308072A00000002',
                'Perpustakaan SMAN 1 Muntilan',
                'Perpustakaan Sekolah',
                'SMA',
                'SMA NEGERI 1 MUNTILAN',
                '1964',
                'Jl. Ngadiretno No. 1, Muntilan',
                'Muntilan',
                'Muntilan',
                '56411',
                '(0293) 587111',
                'perpus@sman1muntilan.sch.id',
                '',
                '5400',
                '11800',
                '1100',
                'Senin - Jumat, 07:00 - 15:30',
                'A',
            ]);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
