<?php

namespace App\Http\Controllers\Superadmin;

use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Http\Controllers\Controller;
use App\Http\Requests\BidangPerpustakaan\UpdateBadgePerpustakaanRequest;
use App\Http\Requests\Mitra\StoreKunjunganBulananRequest;
use App\Http\Requests\Superadmin\OverrideStatusPerpustakaanRequest;
use App\Http\Requests\Superadmin\StorePerpustakaanRequest;
use App\Http\Requests\Superadmin\UpdatePerpustakaanRequest;
use App\Models\KunjunganBulanan;
use App\Models\Perpustakaan;
use App\Models\User;
use App\Models\VerifikasiLog;
use App\Services\MasterJenisCacheService;
use App\Services\PublicPortalService;
use App\Services\VerifikasiPerpustakaanService;
use App\Services\WilayahCacheService;
use App\Support\CsvSanitizer;
use App\Support\PrivateDocumentResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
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
        private readonly MasterJenisCacheService $jenisCache,
    ) {}

    public function index(Request $request): Response
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'kecamatan' => trim((string) $request->query('kecamatan', '')),
            'desa' => trim((string) $request->query('desa', '')),
            'status' => (string) $request->query('status', ''),
            'jenis' => (string) $request->query('jenis', ''),
            'badge' => (string) $request->query('badge', ''),
        ];

        $jenisLabels = $this->jenisCache->getLabelMap();
        $perpustakaans = $this->filteredQuery($request)
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Perpustakaan $item): array => [
                'id' => $item->id,
                'npp' => $item->npp,
                'nama' => $item->nama,
                'jenis_label' => $item->jenisLabel($jenisLabels),
                'kecamatan' => $item->kecamatan,
                'desa' => $item->desa,
                'pengelola_nama' => $item->nama_pengelola ?: $item->user?->name,
                'jumlah_anggota' => $item->jumlah_anggota,
                'badge_tpbis' => (bool) $item->badge_tpbis,
                'tahun_tpbis' => $item->tahun_tpbis,
                'badge_akreditasi' => (bool) $item->badge_akreditasi,
                'tahun_akreditasi' => $item->tahun_akreditasi,
                'status' => $item->status?->value,
                'status_label' => $item->status?->label(),
                'updated_at' => $item->updated_at?->format('d M Y H:i'),
            ]);

        return Inertia::render('Superadmin/Perpustakaan/Index', [
            'perpustakaans' => $perpustakaans,
            'filters' => $filters,
            'kecamatans' => $this->wilayahCache->getKecamatans(),
            'desasByKecamatan' => $this->wilayahCache->getDesasGroupedByKecamatan(),
            'statusOptions' => $this->statusOptions(),
            'jenisOptions' => $this->jenisOptions(),
            'exportUrl' => route('superadmin.perpustakaan.export', array_filter($filters)),
        ]);
    }

    public function create(): Response
    {
        $magelang = $this->wilayahCache->getDefaultKabupaten();

        return Inertia::render('Superadmin/Perpustakaan/Form', [
            'perpustakaan' => null,
            'users' => $this->userOptions(),
            'kecamatans' => $this->wilayahCache->getKecamatans(),
            'desasByKecamatan' => $this->wilayahCache->getDesasGroupedByKecamatan(),
            'wilayah' => "{$magelang['nama']}, {$magelang['provinsi_nama']}",
            'jenisOptions' => $this->jenisOptions(),
            'akreditasiOptions' => $this->akreditasiOptions(),
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function store(StorePerpustakaanRequest $request): RedirectResponse
    {
        $magelang = $this->wilayahCache->getDefaultKabupaten();
        $payload = $request->safe()->except(['dokumen_sk']);
        $payload['jumlah_anggota'] = (int) ($payload['jumlah_anggota'] ?? 0);
        $payload['badge_tpbis'] = (bool) ($payload['badge_tpbis'] ?? false);
        $payload['tahun_tpbis'] = $payload['badge_tpbis'] ? ($payload['tahun_tpbis'] ?? null) : null;
        $payload['badge_akreditasi'] = (bool) ($payload['badge_akreditasi'] ?? false);
        $payload['tahun_akreditasi'] = $payload['badge_akreditasi'] ? ($payload['tahun_akreditasi'] ?? null) : null;
        if (! $payload['badge_akreditasi']) {
            $payload['status_akreditasi'] = StatusAkreditasi::Belum->value;
        }
        $payload['provinsi_id'] = $magelang['provinsi_id'];
        $payload['kabupaten_id'] = $magelang['id'];

        if ($payload['badge_tpbis'] || $payload['badge_akreditasi'] || filled($payload['badge_catatan'] ?? null)) {
            $payload['badge_updated_at'] = now();
            $payload['badge_updated_by'] = $request->user()->id;
        }

        $status = StatusVerifikasi::from($payload['status']);
        if ($status === StatusVerifikasi::Verified) {
            $payload['verified_at'] = now();
            $payload['verified_by'] = $request->user()->id;
        }

        $perpustakaan = DB::transaction(function () use ($request, $payload): Perpustakaan {
            if ($request->hasFile('dokumen_sk')) {
                $payload['dokumen_sk_path'] = $request->file('dokumen_sk')->store('dokumen_sk', 'local');
            }

            return Perpustakaan::create($payload);
        });

        $this->forgetStatsCache();

        return redirect()->route('superadmin.perpustakaan.show', $perpustakaan)
            ->with('success', 'Data perpustakaan berhasil ditambahkan.');
    }

    public function show(Perpustakaan $perpustakaan): Response
    {
        Gate::authorize('view', $perpustakaan);

        $perpustakaan->load([
            'user:id,name,email',
            'provinsi:id,nama',
            'kabupaten:id,nama',
            'verifikator:id,name',
            'badgeUpdater:id,name',
            'verifikasiLogs.verifikator:id,name',
            'kunjunganBulanans.user:id,name',
        ]);

        $tahunIni = (int) now()->year;
        $bulanIni = (int) now()->month;
        $rekapTahunIni = $perpustakaan->kunjunganBulanans->where('tahun', $tahunIni);

        $jenisLabels = $this->jenisCache->getLabelMap();

        return Inertia::render('Superadmin/Perpustakaan/Show', [
            'perpustakaan' => [
                'id' => $perpustakaan->id,
                'npp' => $perpustakaan->npp,
                'nama' => $perpustakaan->nama,
                'jenis_label' => $perpustakaan->jenisLabel($jenisLabels),
                'sub_jenis_perpustakaan' => $perpustakaan->sub_jenis_perpustakaan,
                'lembaga_induk' => $perpustakaan->lembaga_induk,
                'status_kelembagaan' => $perpustakaan->status_kelembagaan,
                'nama_pengelola' => $perpustakaan->nama_pengelola,
                'kontak_pengelola' => $perpustakaan->kontak_pengelola,
                'email_pengelola' => $perpustakaan->email_pengelola,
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
                'jumlah_anggota' => $perpustakaan->jumlah_anggota,
                'luas_gedung' => $perpustakaan->luas_gedung,
                'jumlah_pengunjung_bulanan' => $perpustakaan->jumlah_pengunjung_bulanan,
                'status_akreditasi' => $perpustakaan->status_akreditasi?->value,
                'akreditasi_label' => $perpustakaan->status_akreditasi?->label(),
                'badge_tpbis' => (bool) $perpustakaan->badge_tpbis,
                'tahun_tpbis' => $perpustakaan->tahun_tpbis,
                'badge_akreditasi' => (bool) $perpustakaan->badge_akreditasi,
                'tahun_akreditasi' => $perpustakaan->tahun_akreditasi,
                'badge_catatan' => $perpustakaan->badge_catatan,
                'badge_updated_at' => $perpustakaan->badge_updated_at?->format('d M Y H:i'),
                'badge_updater_nama' => $perpustakaan->badgeUpdater?->name,
                'jam_operasional' => $perpustakaan->jam_operasional,
                'status' => $perpustakaan->status?->value,
                'status_label' => $perpustakaan->status?->label(),
                'sumber_data' => $perpustakaan->sumber_data ?? 'manual',
                'perpusnas_synced_at' => $perpustakaan->perpusnas_synced_at?->format('d M Y H:i'),
                'tahun_berdiri' => $perpustakaan->tahun_berdiri,
                'kode_pos' => $perpustakaan->kode_pos,
                'website' => $perpustakaan->website,
                'catatan_verifikasi' => $perpustakaan->catatan_verifikasi,
                'verified_at' => $perpustakaan->verified_at?->format('d M Y H:i'),
                'verifikator_nama' => $perpustakaan->verifikator?->name,
                'has_dokumen' => filled($perpustakaan->dokumen_sk_path),
                'dokumen_url' => filled($perpustakaan->dokumen_sk_path)
                    ? route('superadmin.perpustakaan.dokumen', $perpustakaan)
                    : null,
            ],
            'akreditasiOptions' => $this->akreditasiOptions(),
            'kunjunganBulanans' => $perpustakaan->kunjunganBulanans
                ->map(fn (KunjunganBulanan $item): array => [
                    'id' => $item->id,
                    'tahun' => $item->tahun,
                    'bulan' => $item->bulan,
                    'periode_label' => $item->periodeLabel(),
                    'jumlah_kunjungan' => $item->jumlah_kunjungan,
                    'jumlah_anggota_baru' => $item->jumlah_anggota_baru,
                    'catatan' => $item->catatan,
                    'pencatat_nama' => $item->user?->name ?? '-',
                    'updated_at' => $item->updated_at?->format('d M Y H:i'),
                ])
                ->values()
                ->all(),
            'rekapSummary' => [
                'tahun_ini' => $tahunIni,
                'bulan_ini' => $bulanIni,
                'total_kunjungan_tahun_ini' => (int) $rekapTahunIni->sum('jumlah_kunjungan'),
                'rata_rata_bulanan' => $rekapTahunIni->isNotEmpty()
                    ? (int) round($rekapTahunIni->avg('jumlah_kunjungan'))
                    : 0,
                'bulan_options' => KunjunganBulanan::bulanOptions(),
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

    public function edit(Perpustakaan $perpustakaan): Response
    {
        $magelang = $this->wilayahCache->getDefaultKabupaten();

        return Inertia::render('Superadmin/Perpustakaan/Form', [
            'perpustakaan' => [
                'id' => $perpustakaan->id,
                'user_id' => $perpustakaan->user_id,
                'npp' => $perpustakaan->npp,
                'nama' => $perpustakaan->nama,
                'jenis_perpustakaan' => $perpustakaan->jenisCode(),
                'sub_jenis_perpustakaan' => $perpustakaan->sub_jenis_perpustakaan ?? '',
                'lembaga_induk' => $perpustakaan->lembaga_induk ?? '',
                'status_kelembagaan' => $perpustakaan->status_kelembagaan ?? '',
                'nama_pengelola' => $perpustakaan->nama_pengelola ?? '',
                'kontak_pengelola' => $perpustakaan->kontak_pengelola ?? '',
                'email_pengelola' => $perpustakaan->email_pengelola ?? '',
                'alamat' => $perpustakaan->alamat,
                'kecamatan' => $perpustakaan->kecamatan ?? '',
                'desa' => $perpustakaan->desa ?? '',
                'latitude' => $perpustakaan->latitude ?? '',
                'longitude' => $perpustakaan->longitude ?? '',
                'jumlah_pustakawan' => $perpustakaan->jumlah_pustakawan,
                'jumlah_tenaga_teknis' => $perpustakaan->jumlah_tenaga_teknis,
                'jumlah_judul_buku' => $perpustakaan->jumlah_judul_buku,
                'jumlah_eksemplar_buku' => $perpustakaan->jumlah_eksemplar_buku,
                'jumlah_koleksi_digital' => $perpustakaan->jumlah_koleksi_digital,
                'jumlah_anggota' => $perpustakaan->jumlah_anggota,
                'luas_gedung' => $perpustakaan->luas_gedung ?? '',
                'jumlah_pengunjung_bulanan' => $perpustakaan->jumlah_pengunjung_bulanan,
                'status_akreditasi' => $perpustakaan->status_akreditasi?->value,
                'badge_tpbis' => (bool) $perpustakaan->badge_tpbis,
                'tahun_tpbis' => $perpustakaan->tahun_tpbis,
                'badge_akreditasi' => (bool) $perpustakaan->badge_akreditasi,
                'tahun_akreditasi' => $perpustakaan->tahun_akreditasi,
                'badge_catatan' => $perpustakaan->badge_catatan ?? '',
                'jam_operasional' => $perpustakaan->jam_operasional ?? '',
                'status' => $perpustakaan->status?->value,
                'catatan_verifikasi' => $perpustakaan->catatan_verifikasi ?? '',
                'has_dokumen' => filled($perpustakaan->dokumen_sk_path),
                'dokumen_url' => filled($perpustakaan->dokumen_sk_path)
                    ? route('superadmin.perpustakaan.dokumen', $perpustakaan)
                    : null,
            ],
            'users' => $this->userOptions(),
            'kecamatans' => $this->wilayahCache->getKecamatans(),
            'desasByKecamatan' => $this->wilayahCache->getDesasGroupedByKecamatan(),
            'wilayah' => "{$magelang['nama']}, {$magelang['provinsi_nama']}",
            'jenisOptions' => $this->jenisOptions(),
            'akreditasiOptions' => $this->akreditasiOptions(),
            'statusOptions' => $this->statusOptions(),
        ]);
    }

    public function update(UpdatePerpustakaanRequest $request, Perpustakaan $perpustakaan): RedirectResponse
    {
        $magelang = $this->wilayahCache->getDefaultKabupaten();
        $payload = $request->safe()->except(['dokumen_sk']);
        $payload['jumlah_anggota'] = (int) ($payload['jumlah_anggota'] ?? 0);
        $payload['badge_tpbis'] = (bool) ($payload['badge_tpbis'] ?? false);
        $payload['tahun_tpbis'] = $payload['badge_tpbis'] ? ($payload['tahun_tpbis'] ?? null) : null;
        $payload['badge_akreditasi'] = (bool) ($payload['badge_akreditasi'] ?? false);
        $payload['tahun_akreditasi'] = $payload['badge_akreditasi'] ? ($payload['tahun_akreditasi'] ?? null) : null;
        if (! $payload['badge_akreditasi']) {
            $payload['status_akreditasi'] = StatusAkreditasi::Belum->value;
        }
        $payload['provinsi_id'] = $magelang['provinsi_id'];
        $payload['kabupaten_id'] = $magelang['id'];
        $payload['badge_updated_at'] = now();
        $payload['badge_updated_by'] = $request->user()->id;

        DB::transaction(function () use ($request, $perpustakaan, $payload): void {
            if ($request->hasFile('dokumen_sk')) {
                if ($perpustakaan->dokumen_sk_path && Storage::disk('local')->exists($perpustakaan->dokumen_sk_path)) {
                    Storage::disk('local')->delete($perpustakaan->dokumen_sk_path);
                }

                $payload['dokumen_sk_path'] = $request->file('dokumen_sk')->store('dokumen_sk', 'local');
            }

            $perpustakaan->update($payload);
        });

        $this->forgetStatsCache();

        return redirect()->route('superadmin.perpustakaan.show', $perpustakaan)
            ->with('success', 'Data perpustakaan berhasil diperbarui oleh Superadmin.');
    }

    public function updateBadges(UpdateBadgePerpustakaanRequest $request, Perpustakaan $perpustakaan): RedirectResponse
    {
        $isTpbis = (bool) $request->validated('badge_tpbis');
        $isAkreditasi = (bool) $request->validated('badge_akreditasi');

        $perpustakaan->update([
            'badge_tpbis' => $isTpbis,
            'tahun_tpbis' => $isTpbis ? $request->validated('tahun_tpbis') : null,
            'badge_akreditasi' => $isAkreditasi,
            'tahun_akreditasi' => $isAkreditasi ? $request->validated('tahun_akreditasi') : null,
            'status_akreditasi' => $isAkreditasi
                ? ($request->validated('status_akreditasi') ?? StatusAkreditasi::Belum->value)
                : StatusAkreditasi::Belum->value,
            'badge_catatan' => $request->validated('badge_catatan'),
            'badge_updated_at' => now(),
            'badge_updated_by' => $request->user()->id,
        ]);

        $this->forgetStatsCache();

        return redirect()->route('superadmin.perpustakaan.show', $perpustakaan)
            ->with('success', 'Status TPBIS & Akreditasi perpustakaan berhasil diperbarui.');
    }

    public function storeKunjungan(StoreKunjunganBulananRequest $request, Perpustakaan $perpustakaan): RedirectResponse
    {
        $kunjungan = KunjunganBulanan::updateOrCreate(
            [
                'perpustakaan_id' => $perpustakaan->id,
                'tahun' => (int) $request->validated('tahun'),
                'bulan' => (int) $request->validated('bulan'),
            ],
            [
                'user_id' => $request->user()->id,
                'jumlah_kunjungan' => (int) $request->validated('jumlah_kunjungan'),
                'jumlah_anggota_baru' => (int) ($request->validated('jumlah_anggota_baru') ?? 0),
                'catatan' => $request->validated('catatan'),
            ],
        );

        $perpustakaan->syncJumlahPengunjungTerbaru();
        $this->forgetStatsCache();

        return redirect()->route('superadmin.perpustakaan.show', $perpustakaan)
            ->with('success', "Rekap kunjungan periode {$kunjungan->periodeLabel()} berhasil disimpan.");
    }

    public function destroyKunjungan(Perpustakaan $perpustakaan, KunjunganBulanan $kunjungan): RedirectResponse
    {
        Gate::authorize('manageKunjungan', $perpustakaan);

        if ($kunjungan->perpustakaan_id !== $perpustakaan->id) {
            abort(404);
        }

        $kunjungan->delete();
        $perpustakaan->syncJumlahPengunjungTerbaru();
        $this->forgetStatsCache();

        return redirect()->route('superadmin.perpustakaan.show', $perpustakaan)
            ->with('success', 'Rekap kunjungan bulanan berhasil dihapus.');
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

        $perpustakaan->delete();
        $this->forgetStatsCache();

        return redirect()->route('superadmin.perpustakaan.index')
            ->with('success', 'Data perpustakaan berhasil dihapus.');
    }

    public function dokumen(Perpustakaan $perpustakaan): StreamedResponse
    {
        Gate::authorize('view', $perpustakaan);

        return PrivateDocumentResponse::serve($perpustakaan->dokumen_sk_path);
    }

    public function export(Request $request): StreamedResponse
    {
        $filename = 'perpustakaan-npp-magelang-'.now()->format('Y-m-d').'.csv';
        $query = $this->filteredQuery($request)->orderBy('npp');

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'NPP',
                'Nama Perpustakaan',
                'Jenis',
                'Sub Jenis',
                'Lembaga Induk',
                'Status Kelembagaan',
                'Nama Pengelola',
                'Kontak Pengelola',
                'Kabupaten/Kota',
                'Kecamatan',
                'Desa',
                'Alamat',
                'Pustakawan',
                'Tenaga Teknis',
                'Judul Buku',
                'Eksemplar Buku',
                'Koleksi Digital',
                'Jumlah Anggota',
                'Luas Gedung (m2)',
                'Pengunjung/Bulan',
                'Akreditasi',
                'Sudah TPBIS',
                'Tahun TPBIS',
                'Sudah Akreditasi',
                'Tahun Akreditasi',
                'Status Verifikasi',
                'Akun Mitra',
                'Email Mitra',
                'Tanggal Verifikasi',
            ]);

            foreach ($query->lazy(200) as $item) {
                fputcsv($handle, CsvSanitizer::row([
                    $item->npp,
                    $item->nama,
                    $item->jenisLabel($this->jenisCache->getLabelMap()),
                    $item->sub_jenis_perpustakaan,
                    $item->lembaga_induk,
                    $item->status_kelembagaan,
                    $item->nama_pengelola,
                    $item->kontak_pengelola,
                    $item->kabupaten?->nama ?? 'Kabupaten Magelang',
                    $item->kecamatan,
                    $item->desa,
                    $item->alamat,
                    $item->jumlah_pustakawan,
                    $item->jumlah_tenaga_teknis,
                    $item->jumlah_judul_buku,
                    $item->jumlah_eksemplar_buku,
                    $item->jumlah_koleksi_digital,
                    $item->jumlah_anggota,
                    $item->luas_gedung,
                    $item->jumlah_pengunjung_bulanan,
                    $item->status_akreditasi?->label(),
                    $item->badge_tpbis ? 'Sudah' : 'Belum',
                    $item->badge_tpbis && $item->tahun_tpbis ? (string) $item->tahun_tpbis : '-',
                    $item->badge_akreditasi ? 'Sudah' : 'Belum',
                    $item->badge_akreditasi && $item->tahun_akreditasi ? (string) $item->tahun_akreditasi : '-',
                    $item->status?->label(),
                    $item->user?->name,
                    $item->user?->email,
                    $item->verified_at?->format('Y-m-d H:i:s'),
                ]));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    private function filteredQuery(Request $request): Builder
    {
        $search = trim((string) $request->query('search', ''));
        $kecamatan = trim((string) $request->query('kecamatan', ''));
        $desa = trim((string) $request->query('desa', ''));
        $status = (string) $request->query('status', '');
        $jenis = (string) $request->query('jenis', '');
        $badge = (string) $request->query('badge', '');

        $query = Perpustakaan::query()
            ->with(['user:id,name,email', 'provinsi:id,nama', 'kabupaten:id,nama']);

        if ($search !== '') {
            $searchLower = '%'.mb_strtolower($search, 'UTF-8').'%';
            $query->where(function (Builder $subQuery) use ($searchLower): void {
                $subQuery->whereRaw('LOWER(npp) LIKE ?', [$searchLower])
                    ->orWhereRaw('LOWER(nama) LIKE ?', [$searchLower])
                    ->orWhereRaw('LOWER(desa) LIKE ?', [$searchLower])
                    ->orWhereRaw('LOWER(kecamatan) LIKE ?', [$searchLower]);
            });
        }

        if ($kecamatan !== '') {
            $query->whereRaw('UPPER(kecamatan) = ?', [mb_strtoupper($kecamatan, 'UTF-8')]);
        }

        if ($desa !== '') {
            $query->whereRaw('UPPER(desa) = ?', [mb_strtoupper($desa, 'UTF-8')]);
        }

        if ($status !== '' && in_array($status, StatusVerifikasi::values(), true)) {
            $query->withStatus($status);
        }

        if ($jenis !== '' && in_array($jenis, array_column($this->jenisCache->getAllOptions(), 'value'), true)) {
            $query->where('jenis_perpustakaan', $jenis);
        }

        if ($badge === 'tpbis') {
            $query->where('badge_tpbis', true);
        } elseif ($badge === 'akreditasi') {
            $query->where('badge_akreditasi', true);
        }

        return $query;
    }

    private function forgetStatsCache(): void
    {
        Cache::forget('stats:global');
        Cache::forget('stats:bidang');
        Cache::forget('stats:public');
        Cache::forget(PublicPortalService::MAP_POINTS_CACHE_KEY);
    }

    /**
     * @return list<array{id: int, label: string}>
     */
    private function userOptions(): array
    {
        return User::query()
            ->orderBy('name')
            ->get(['id', 'name', 'email'])
            ->map(fn (User $user): array => [
                'id' => $user->id,
                'label' => "{$user->name} ({$user->email})",
            ])
            ->values()
            ->all();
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
        return $this->jenisCache->getActiveOptions();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function akreditasiOptions(): array
    {
        return StatusAkreditasi::accreditedOptions();
    }
}
