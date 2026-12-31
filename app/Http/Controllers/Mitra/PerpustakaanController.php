<?php

namespace App\Http\Controllers\Mitra;

use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Http\Controllers\Controller;
use App\Http\Requests\Mitra\StorePerpustakaanRequest;
use App\Http\Requests\Mitra\UpdatePerpustakaanRequest;
use App\Models\KunjunganBulanan;
use App\Models\Perpustakaan;
use App\Models\VerifikasiLog;
use App\Services\MasterJenisCacheService;
use App\Services\PublicPortalService;
use App\Services\WilayahCacheService;
use App\Support\PrivateDocumentResponse;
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
        private readonly WilayahCacheService $wilayahCache,
        private readonly MasterJenisCacheService $jenisCache,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $tahun = (int) now()->year;
        $bulan = (int) now()->month;
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $query = Perpustakaan::query()
            ->forUser($user)
            ->withExists([
                'kunjunganBulanans as sudah_rekap_bulan_ini' => fn ($subQuery) => $subQuery
                    ->where('tahun', $tahun)
                    ->where('bulan', $bulan),
            ])
            ->latest();

        if ($search !== '') {
            $searchLower = '%'.mb_strtolower($search, 'UTF-8').'%';
            $query->where(function ($subQuery) use ($searchLower): void {
                $subQuery->whereRaw('LOWER(npp) LIKE ?', [$searchLower])
                    ->orWhereRaw('LOWER(nama) LIKE ?', [$searchLower])
                    ->orWhereRaw('LOWER(desa) LIKE ?', [$searchLower])
                    ->orWhereRaw('LOWER(kecamatan) LIKE ?', [$searchLower]);
            });
        }

        if ($status !== '' && in_array($status, StatusVerifikasi::values(), true)) {
            $query->withStatus($status);
        }

        $jenisLabels = $this->jenisCache->getLabelMap();
        $perpustakaans = $query
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Perpustakaan $item): array => [
                'id' => $item->id,
                'npp' => $item->npp,
                'nama' => $item->nama,
                'jenis_perpustakaan' => $item->jenisCode(),
                'jenis_label' => $item->jenisLabel($jenisLabels),
                'kecamatan' => $item->kecamatan,
                'desa' => $item->desa,
                'jumlah_anggota' => $item->jumlah_anggota,
                'badge_tpbis' => (bool) $item->badge_tpbis,
                'tahun_tpbis' => $item->tahun_tpbis,
                'badge_akreditasi' => (bool) $item->badge_akreditasi,
                'tahun_akreditasi' => $item->tahun_akreditasi,
                'sudah_rekap_bulan_ini' => (bool) $item->sudah_rekap_bulan_ini,
                'status' => $item->status?->value,
                'status_label' => $item->status?->label(),
                'can_edit' => Gate::forUser($user)->allows('update', $item),
                'can_delete' => Gate::forUser($user)->allows('delete', $item),
            ]);

        return Inertia::render('Mitra/Perpustakaan/Index', [
            'perpustakaans' => $perpustakaans,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'statusOptions' => $this->statusOptions(),
            'periodeBulanIni' => KunjunganBulanan::namaBulan($bulan).' '.$tahun,
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Perpustakaan::class);

        $magelang = $this->wilayahCache->getDefaultKabupaten();

        return Inertia::render('Mitra/Perpustakaan/Form', [
            'perpustakaan' => null,
            'kecamatans' => $this->wilayahCache->getKecamatans(),
            'desasByKecamatan' => $this->wilayahCache->getDesasGroupedByKecamatan(),
            'wilayah' => "{$magelang['nama']}, {$magelang['provinsi_nama']}",
            'jenisOptions' => $this->jenisOptions(),
            'akreditasiOptions' => $this->akreditasiOptions(),
        ]);
    }

    public function store(StorePerpustakaanRequest $request): RedirectResponse
    {
        $targetStatus = StatusVerifikasi::from($request->validated('submit_action'));
        $payload = $request->safe()->except(['dokumen_sk', 'submit_action']);
        $payload['jumlah_anggota'] = (int) ($payload['jumlah_anggota'] ?? 0);
        $magelang = $this->wilayahCache->getDefaultKabupaten();

        $perpustakaan = DB::transaction(function () use ($request, $payload, $targetStatus, $magelang): Perpustakaan {
            if ($request->hasFile('dokumen_sk')) {
                $payload['dokumen_sk_path'] = $request->file('dokumen_sk')->store('dokumen_sk', 'local');
            }

            $payload['user_id'] = $request->user()->id;
            $payload['provinsi_id'] = $magelang['provinsi_id'];
            $payload['kabupaten_id'] = $magelang['id'];
            $payload['status'] = $targetStatus;

            $created = Perpustakaan::create($payload);

            if ($targetStatus === StatusVerifikasi::Pending) {
                VerifikasiLog::create([
                    'perpustakaan_id' => $created->id,
                    'verifikator_id' => $request->user()->id,
                    'status_sebelumnya' => null,
                    'status_sesudahnya' => StatusVerifikasi::Pending,
                    'catatan' => 'Pengajuan verifikasi pertama oleh Mitra.',
                ]);
            }

            return $created;
        });

        $this->forgetStatsCache();

        $message = $targetStatus === StatusVerifikasi::Pending
            ? 'Data perpustakaan berhasil disimpan dan diajukan untuk verifikasi.'
            : 'Data perpustakaan berhasil disimpan sebagai draft.';

        return redirect()->route('mitra.perpustakaan.show', $perpustakaan)
            ->with('success', $message);
    }

    public function show(Request $request, Perpustakaan $perpustakaan): Response
    {
        Gate::authorize('view', $perpustakaan);

        $perpustakaan->load([
            'provinsi:id,nama',
            'kabupaten:id,nama',
            'verifikator:id,name',
            'badgeUpdater:id,name',
            'verifikasiLogs.verifikator:id,name',
            'kunjunganBulanans.user:id,name',
        ]);

        $user = $request->user();
        $tahunIni = (int) now()->year;
        $bulanIni = (int) now()->month;
        $rekapTahunIni = $perpustakaan->kunjunganBulanans->where('tahun', $tahunIni);
        $sudahBulanIni = $perpustakaan->kunjunganBulanans
            ->contains(fn (KunjunganBulanan $item): bool => $item->tahun === $tahunIni && $item->bulan === $bulanIni);

        $jenisLabels = $this->jenisCache->getLabelMap();

        return Inertia::render('Mitra/Perpustakaan/Show', [
            'perpustakaan' => [
                'id' => $perpustakaan->id,
                'npp' => $perpustakaan->npp,
                'nama' => $perpustakaan->nama,
                'jenis_perpustakaan' => $perpustakaan->jenisCode(),
                'jenis_label' => $perpustakaan->jenisLabel($jenisLabels),
                'sub_jenis_perpustakaan' => $perpustakaan->sub_jenis_perpustakaan,
                'lembaga_induk' => $perpustakaan->lembaga_induk,
                'status_kelembagaan' => $perpustakaan->status_kelembagaan,
                'nama_pengelola' => $perpustakaan->nama_pengelola,
                'kontak_pengelola' => $perpustakaan->kontak_pengelola,
                'email_pengelola' => $perpustakaan->email_pengelola,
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
                'catatan_verifikasi' => $perpustakaan->catatan_verifikasi,
                'verified_at' => $perpustakaan->verified_at?->format('d M Y H:i'),
                'verifikator_nama' => $perpustakaan->verifikator?->name,
                'has_dokumen' => filled($perpustakaan->dokumen_sk_path),
                'dokumen_url' => filled($perpustakaan->dokumen_sk_path)
                    ? route('mitra.perpustakaan.dokumen', $perpustakaan)
                    : null,
                'can_edit' => Gate::forUser($user)->allows('update', $perpustakaan),
                'can_delete' => Gate::forUser($user)->allows('delete', $perpustakaan),
                'can_manage_kunjungan' => Gate::forUser($user)->allows('manageKunjungan', $perpustakaan),
            ],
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
                'periode_bulan_ini_label' => KunjunganBulanan::namaBulan($bulanIni).' '.$tahunIni,
                'sudah_bulan_ini' => $sudahBulanIni,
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
        Gate::authorize('update', $perpustakaan);

        $magelang = $this->wilayahCache->getDefaultKabupaten();

        return Inertia::render('Mitra/Perpustakaan/Form', [
            'perpustakaan' => [
                'id' => $perpustakaan->id,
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
                'jam_operasional' => $perpustakaan->jam_operasional ?? '',
                'status' => $perpustakaan->status?->value,
                'catatan_verifikasi' => $perpustakaan->catatan_verifikasi,
                'has_dokumen' => filled($perpustakaan->dokumen_sk_path),
                'dokumen_url' => filled($perpustakaan->dokumen_sk_path)
                    ? route('mitra.perpustakaan.dokumen', $perpustakaan)
                    : null,
            ],
            'kecamatans' => $this->wilayahCache->getKecamatans(),
            'desasByKecamatan' => $this->wilayahCache->getDesasGroupedByKecamatan(),
            'wilayah' => "{$magelang['nama']}, {$magelang['provinsi_nama']}",
            'jenisOptions' => $this->jenisOptions(),
            'akreditasiOptions' => $this->akreditasiOptions(),
        ]);
    }

    public function update(UpdatePerpustakaanRequest $request, Perpustakaan $perpustakaan): RedirectResponse
    {
        $wasVerified = $perpustakaan->status === StatusVerifikasi::Verified;
        $targetStatus = $wasVerified
            ? StatusVerifikasi::Verified
            : StatusVerifikasi::from($request->validated('submit_action'));
        $payload = $request->safe()->except(['dokumen_sk', 'submit_action']);
        $payload['jumlah_anggota'] = (int) ($payload['jumlah_anggota'] ?? 0);
        $magelang = $this->wilayahCache->getDefaultKabupaten();

        if ($wasVerified) {
            unset($payload['npp']);
        }

        DB::transaction(function () use ($request, $perpustakaan, $payload, $targetStatus, $magelang, $wasVerified): void {
            $previousStatus = $perpustakaan->status;

            if ($request->hasFile('dokumen_sk')) {
                if ($perpustakaan->dokumen_sk_path && Storage::disk('local')->exists($perpustakaan->dokumen_sk_path)) {
                    Storage::disk('local')->delete($perpustakaan->dokumen_sk_path);
                }

                $payload['dokumen_sk_path'] = $request->file('dokumen_sk')->store('dokumen_sk', 'local');
            }

            $payload['provinsi_id'] = $magelang['provinsi_id'];
            $payload['kabupaten_id'] = $magelang['id'];
            $payload['status'] = $targetStatus;

            if (! $wasVerified && $targetStatus === StatusVerifikasi::Pending) {
                $payload['catatan_verifikasi'] = null;
            }

            $perpustakaan->update($payload);

            if (! $wasVerified && $targetStatus === StatusVerifikasi::Pending) {
                VerifikasiLog::create([
                    'perpustakaan_id' => $perpustakaan->id,
                    'verifikator_id' => $request->user()->id,
                    'status_sebelumnya' => $previousStatus,
                    'status_sesudahnya' => StatusVerifikasi::Pending,
                    'catatan' => $previousStatus === StatusVerifikasi::Revision
                        ? 'Pengajuan ulang setelah perbaikan oleh Mitra.'
                        : 'Pengajuan verifikasi oleh Mitra.',
                ]);
            }
        });

        $this->forgetStatsCache();

        if ($wasVerified) {
            $message = 'Pembaruan data perpustakaan berhasil disimpan.';
        } elseif ($targetStatus === StatusVerifikasi::Pending) {
            $message = 'Perubahan data berhasil disimpan dan diajukan untuk verifikasi.';
        } else {
            $message = 'Perubahan draft perpustakaan berhasil disimpan.';
        }

        return redirect()->route('mitra.perpustakaan.show', $perpustakaan)
            ->with('success', $message);
    }

    public function destroy(Perpustakaan $perpustakaan): RedirectResponse
    {
        Gate::authorize('delete', $perpustakaan);

        $perpustakaan->delete();
        $this->forgetStatsCache();

        return redirect()->route('mitra.perpustakaan.index')
            ->with('success', 'Draft perpustakaan berhasil dihapus.');
    }

    public function dokumen(Perpustakaan $perpustakaan): StreamedResponse
    {
        Gate::authorize('view', $perpustakaan);

        return PrivateDocumentResponse::serve($perpustakaan->dokumen_sk_path);
    }

    private function forgetStatsCache(): void
    {
        Cache::forget('stats:global');
        Cache::forget('stats:public');
        Cache::forget('stats:bidang');
        Cache::forget(PublicPortalService::MAP_POINTS_CACHE_KEY);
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
}
