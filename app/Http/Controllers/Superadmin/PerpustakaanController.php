<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusVerifikasi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\OverrideStatusPerpustakaanRequest;
use App\Models\Perpustakaan;
use App\Models\VerifikasiLog;
use App\Services\VerifikasiPerpustakaanService;
use App\Services\WilayahCacheService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PerpustakaanController extends Controller
{
    public function __construct(
        private readonly VerifikasiPerpustakaanService $verifikasiService,
        private readonly WilayahCacheService $wilayahCache,
    ) {}

    public function index(Request $request): Response
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'provinsi_id' => (string) $request->query('provinsi_id', ''),
            'kabupaten_id' => (string) $request->query('kabupaten_id', ''),
            'status' => (string) $request->query('status', ''),
            'jenis' => (string) $request->query('jenis', ''),
        ];

        $perpustakaans = $this->filteredQuery($request)
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Perpustakaan $item): array => [
                'id' => $item->id,
                'npp' => $item->npp,
                'nama' => $item->nama,
                'jenis_label' => $item->jenis_perpustakaan?->label(),
                'provinsi_nama' => $item->provinsi?->nama,
                'kabupaten_nama' => $item->kabupaten?->nama,
                'pengelola_nama' => $item->user?->name,
                'status' => $item->status?->value,
                'status_label' => $item->status?->label(),
                'updated_at' => $item->updated_at?->format('d M Y H:i'),
            ]);

        return Inertia::render('Superadmin/Perpustakaan/Index', [
            'perpustakaans' => $perpustakaans,
            'filters' => $filters,
            'provinsis' => $this->wilayahCache->getProvinsis(),
            'kabupatens' => $this->wilayahCache->getKabupatens(),
            'statusOptions' => $this->statusOptions(),
            'jenisOptions' => $this->jenisOptions(),
            'exportUrl' => route('superadmin.perpustakaan.export', array_filter($filters)),
        ]);
    }

    public function show(Perpustakaan $perpustakaan): Response
    {
        Gate::authorize('view', $perpustakaan);

        $perpustakaan->load([
            'user:id,name,email',
            'provinsi:id,nama',
            'kabupaten:id,nama',
            'verifikator:id,name',
            'verifikasiLogs.verifikator:id,name',
        ]);

        return Inertia::render('Superadmin/Perpustakaan/Show', [
            'perpustakaan' => [
                'id' => $perpustakaan->id,
                'npp' => $perpustakaan->npp,
                'nama' => $perpustakaan->nama,
                'jenis_label' => $perpustakaan->jenis_perpustakaan?->label(),
                'status_kelembagaan' => $perpustakaan->status_kelembagaan,
                'pengelola_nama' => $perpustakaan->user?->name,
                'pengelola_email' => $perpustakaan->user?->email,
                'provinsi_nama' => $perpustakaan->provinsi?->nama,
                'kabupaten_nama' => $perpustakaan->kabupaten?->nama,
                'kecamatan' => $perpustakaan->kecamatan,
                'desa' => $perpustakaan->desa,
                'alamat' => $perpustakaan->alamat,
                'latitude' => $perpustakaan->latitude,
                'longitude' => $perpustakaan->longitude,
                'jumlah_pustakawan' => $perpustakaan->jumlah_pustakawan,
                'jumlah_tenaga_teknis' => $perpustakaan->jumlah_tenaga_teknis,
                'jumlah_judul_buku' => $perpustakaan->jumlah_judul_buku,
                'jumlah_eksemplar_buku' => $perpustakaan->jumlah_eksemplar_buku,
                'jumlah_koleksi_digital' => $perpustakaan->jumlah_koleksi_digital,
                'luas_gedung' => $perpustakaan->luas_gedung,
                'jumlah_pengunjung_bulanan' => $perpustakaan->jumlah_pengunjung_bulanan,
                'akreditasi_label' => $perpustakaan->status_akreditasi?->label(),
                'jam_operasional' => $perpustakaan->jam_operasional,
                'status' => $perpustakaan->status?->value,
                'status_label' => $perpustakaan->status?->label(),
                'catatan_verifikasi' => $perpustakaan->catatan_verifikasi,
                'verified_at' => $perpustakaan->verified_at?->format('d M Y H:i'),
                'verifikator_nama' => $perpustakaan->verifikator?->name,
                'has_dokumen' => filled($perpustakaan->dokumen_sk_path),
                'dokumen_url' => filled($perpustakaan->dokumen_sk_path)
                    ? route('superadmin.perpustakaan.dokumen', $perpustakaan)
                    : null,
            ],
            'logs' => $perpustakaan->verifikasiLogs->map(fn (VerifikasiLog $log): array => [
                'id' => $log->id,
                'verifikator_nama' => $log->verifikator?->name ?? 'Sistem',
                'status_sebelumnya_label' => $log->status_sebelumnya?->label() ?? 'Baru',
                'status_sesudahnya_label' => $log->status_sesudahnya?->label(),
                'catatan' => $log->catatan,
                'created_at' => $log->created_at?->format('d M Y H:i'),
            ]),
        ]);
    }

    public function override(OverrideStatusPerpustakaanRequest $request, Perpustakaan $perpustakaan): RedirectResponse
    {
        $targetStatus = StatusVerifikasi::from($request->validated('keputusan'));

        $this->verifikasiService->verify(
            $perpustakaan,
            $request->user(),
            $targetStatus,
            $request->validated('catatan'),
        );

        return redirect()->route('superadmin.perpustakaan.show', $perpustakaan)
            ->with('success', "Status perpustakaan berhasil diperbarui menjadi {$targetStatus->label()}.");
    }

    public function destroy(Perpustakaan $perpustakaan): RedirectResponse
    {
        Gate::authorize('delete', $perpustakaan);

        $kabupatenId = $perpustakaan->kabupaten_id;
        $perpustakaan->delete();

        Cache::forget('stats:global');
        Cache::forget("stats:kabupaten:{$kabupatenId}");

        return redirect()->route('superadmin.perpustakaan.index')
            ->with('success', 'Data perpustakaan berhasil dihapus.');
    }

    public function dokumen(Perpustakaan $perpustakaan): StreamedResponse
    {
        Gate::authorize('view', $perpustakaan);

        if (! $perpustakaan->dokumen_sk_path || ! Storage::disk('local')->exists($perpustakaan->dokumen_sk_path)) {
            abort(404, 'Dokumen SK tidak ditemukan.');
        }

        return Storage::disk('local')->response($perpustakaan->dokumen_sk_path);
    }

    public function export(Request $request): StreamedResponse
    {
        $filename = 'perpustakaan-npp-'.now()->format('Y-m-d').'.csv';
        $query = $this->filteredQuery($request)->orderBy('npp');

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'NPP',
                'Nama Perpustakaan',
                'Jenis',
                'Status Kelembagaan',
                'Provinsi',
                'Kabupaten/Kota',
                'Kecamatan',
                'Desa',
                'Alamat',
                'Pustakawan',
                'Tenaga Teknis',
                'Judul Buku',
                'Eksemplar Buku',
                'Koleksi Digital',
                'Luas Gedung (m2)',
                'Pengunjung/Bulan',
                'Akreditasi',
                'Status Verifikasi',
                'Pengelola',
                'Email Pengelola',
                'Tanggal Verifikasi',
            ]);

            foreach ($query->lazy(200) as $item) {
                fputcsv($handle, [
                    $item->npp,
                    $item->nama,
                    $item->jenis_perpustakaan?->label(),
                    $item->status_kelembagaan,
                    $item->provinsi?->nama,
                    $item->kabupaten?->nama,
                    $item->kecamatan,
                    $item->desa,
                    $item->alamat,
                    $item->jumlah_pustakawan,
                    $item->jumlah_tenaga_teknis,
                    $item->jumlah_judul_buku,
                    $item->jumlah_eksemplar_buku,
                    $item->jumlah_koleksi_digital,
                    $item->luas_gedung,
                    $item->jumlah_pengunjung_bulanan,
                    $item->status_akreditasi?->label(),
                    $item->status?->label(),
                    $item->user?->name,
                    $item->user?->email,
                    $item->verified_at?->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function filteredQuery(Request $request): Builder
    {
        $search = trim((string) $request->query('search', ''));
        $provinsiId = (string) $request->query('provinsi_id', '');
        $kabupatenId = (string) $request->query('kabupaten_id', '');
        $status = (string) $request->query('status', '');
        $jenis = (string) $request->query('jenis', '');

        $query = Perpustakaan::query()
            ->with(['user:id,name,email', 'provinsi:id,nama', 'kabupaten:id,nama']);

        if ($search !== '') {
            $query->where(function (Builder $subQuery) use ($search): void {
                $subQuery->where('npp', 'like', "%{$search}%")
                    ->orWhere('nama', 'like', "%{$search}%");
            });
        }

        if ($provinsiId !== '') {
            $query->where('provinsi_id', (int) $provinsiId);
        }

        if ($kabupatenId !== '') {
            $query->where('kabupaten_id', (int) $kabupatenId);
        }

        if ($status !== '' && in_array($status, StatusVerifikasi::values(), true)) {
            $query->withStatus($status);
        }

        if ($jenis !== '' && in_array($jenis, JenisPerpustakaan::values(), true)) {
            $query->where('jenis_perpustakaan', $jenis);
        }

        return $query;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function statusOptions(): array
    {
        return array_map(
            fn (StatusVerifikasi $case): array => ['value' => $case->value, 'label' => $case->label()],
            StatusVerifikasi::cases(),
        );
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function jenisOptions(): array
    {
        return array_map(
            fn (JenisPerpustakaan $case): array => ['value' => $case->value, 'label' => $case->label()],
            JenisPerpustakaan::cases(),
        );
    }
}
