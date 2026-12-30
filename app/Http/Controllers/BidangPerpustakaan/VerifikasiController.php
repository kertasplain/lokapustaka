<?php

namespace App\Http\Controllers\BidangPerpustakaan;

use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Http\Controllers\Controller;
use App\Http\Requests\BidangPerpustakaan\UpdateBadgePerpustakaanRequest;
use App\Http\Requests\BidangPerpustakaan\VerifikasiPerpustakaanRequest;
use App\Models\KunjunganBulanan;
use App\Models\Perpustakaan;
use App\Models\VerifikasiLog;
use App\Services\MasterJenisCacheService;
use App\Services\VerifikasiPerpustakaanService;
use App\Services\WilayahCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VerifikasiController extends Controller
{
    public function __construct(
        private readonly VerifikasiPerpustakaanService $verifikasiService,
        private readonly WilayahCacheService $wilayahCache,
        private readonly MasterJenisCacheService $jenisCache,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $magelang = $this->wilayahCache->getDefaultKabupaten();

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', StatusVerifikasi::Pending->value);
        $jenis = (string) $request->query('jenis', '');
        $kecamatan = trim((string) $request->query('kecamatan', ''));
        $desa = trim((string) $request->query('desa', ''));
        $badge = (string) $request->query('badge', '');

        if ($status === '') {
            $status = StatusVerifikasi::Pending->value;
        }

        $query = Perpustakaan::query()
            ->forUser($user)
            ->where('status', '!=', StatusVerifikasi::Draft->value)
            ->with(['user:id,name,email'])
            ->latest('updated_at');

        if ($search !== '') {
            $searchLower = '%'.mb_strtolower($search, 'UTF-8').'%';
            $query->where(function ($subQuery) use ($searchLower): void {
                $subQuery->whereRaw('LOWER(npp) LIKE ?', [$searchLower])
                    ->orWhereRaw('LOWER(nama) LIKE ?', [$searchLower])
                    ->orWhereRaw('LOWER(desa) LIKE ?', [$searchLower])
                    ->orWhereRaw('LOWER(kecamatan) LIKE ?', [$searchLower]);
            });
        }

        if ($status !== 'semua' && in_array($status, StatusVerifikasi::values(), true) && $status !== StatusVerifikasi::Draft->value) {
            $query->withStatus($status);
        }

        $validJenisCodes = array_column($this->jenisCache->getAllOptions(), 'value');
        if ($jenis !== '' && in_array($jenis, $validJenisCodes, true)) {
            $query->where('jenis_perpustakaan', $jenis);
        }

        if ($kecamatan !== '') {
            $query->whereRaw('UPPER(kecamatan) = ?', [mb_strtoupper($kecamatan, 'UTF-8')]);
        }

        if ($desa !== '') {
            $query->whereRaw('UPPER(desa) = ?', [mb_strtoupper($desa, 'UTF-8')]);
        }

        if ($badge === 'tpbis') {
            $query->where('badge_tpbis', true);
        } elseif ($badge === 'akreditasi') {
            $query->where('badge_akreditasi', true);
        }

        $jenisLabels = $this->jenisCache->getLabelMap();
        $perpustakaans = $query
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Perpustakaan $item): array => [
                'id' => $item->id,
                'npp' => $item->npp,
                'nama' => $item->nama,
                'kecamatan' => $item->kecamatan,
                'desa' => $item->desa,
                'jenis_perpustakaan' => $item->jenisCode(),
                'jenis_label' => $item->jenisLabel($jenisLabels),
                'pengelola_nama' => $item->nama_pengelola ?: $item->user?->name,
                'pengelola_email' => $item->email_pengelola ?: $item->user?->email,
                'jumlah_anggota' => $item->jumlah_anggota,
                'akreditasi_label' => $item->status_akreditasi?->label(),
                'badge_tpbis' => (bool) $item->badge_tpbis,
                'tahun_tpbis' => $item->tahun_tpbis,
                'badge_akreditasi' => (bool) $item->badge_akreditasi,
                'tahun_akreditasi' => $item->tahun_akreditasi,
                'status' => $item->status?->value,
                'status_label' => $item->status?->label(),
                'updated_at' => $item->updated_at?->format('d M Y H:i'),
            ]);

        $baseCountQuery = Perpustakaan::query()
            ->forUser($user)
            ->where('status', '!=', StatusVerifikasi::Draft->value);

        $statusCounts = [
            'pending' => (clone $baseCountQuery)->withStatus(StatusVerifikasi::Pending)->count(),
            'revision' => (clone $baseCountQuery)->withStatus(StatusVerifikasi::Revision)->count(),
            'verified' => (clone $baseCountQuery)->withStatus(StatusVerifikasi::Verified)->count(),
            'suspended' => (clone $baseCountQuery)->withStatus(StatusVerifikasi::Suspended)->count(),
            'semua' => (clone $baseCountQuery)->count(),
        ];

        return Inertia::render('BidangPerpustakaan/Verifikasi/Index', [
            'perpustakaans' => $perpustakaans,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'jenis' => $jenis,
                'kecamatan' => $kecamatan,
                'desa' => $desa,
                'badge' => $badge,
            ],
            'statusOptions' => $this->statusOptions(),
            'statusCounts' => $statusCounts,
            'jenisOptions' => $this->jenisOptions(),
            'kecamatans' => $this->wilayahCache->getKecamatans(),
            'desasByKecamatan' => $this->wilayahCache->getDesasGroupedByKecamatan(),
            'wilayah' => "{$magelang['nama']}, {$magelang['provinsi_nama']}",
        ]);
    }

    public function show(Request $request, Perpustakaan $perpustakaan): Response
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

        $user = $request->user();

        $jenisLabels = $this->jenisCache->getLabelMap();

        return Inertia::render('BidangPerpustakaan/Verifikasi/Show', [
            'perpustakaan' => [
                'id' => $perpustakaan->id,
                'npp' => $perpustakaan->npp,
                'nama' => $perpustakaan->nama,
                'jenis_label' => $perpustakaan->jenisLabel($jenisLabels),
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
                'catatan_verifikasi' => $perpustakaan->catatan_verifikasi,
                'verified_at' => $perpustakaan->verified_at?->format('d M Y H:i'),
                'verifikator_nama' => $perpustakaan->verifikator?->name,
                'has_dokumen' => filled($perpustakaan->dokumen_sk_path),
                'dokumen_url' => filled($perpustakaan->dokumen_sk_path)
                    ? route('bidang.verifikasi.dokumen', $perpustakaan)
                    : null,
                'can_verify' => Gate::forUser($user)->allows('verify', $perpustakaan)
                    && $perpustakaan->status !== StatusVerifikasi::Draft,
                'can_manage_badges' => Gate::forUser($user)->allows('manageBadges', $perpustakaan),
            ],
            'akreditasiOptions' => $this->akreditasiOptions(),
            'kunjunganBulanans' => $perpustakaan->kunjunganBulanans
                ->map(fn (KunjunganBulanan $item): array => [
                    'id' => $item->id,
                    'periode_label' => $item->periodeLabel(),
                    'jumlah_kunjungan' => $item->jumlah_kunjungan,
                    'jumlah_anggota_baru' => $item->jumlah_anggota_baru,
                    'catatan' => $item->catatan,
                    'pencatat_nama' => $item->user?->name ?? '-',
                    'updated_at' => $item->updated_at?->format('d M Y H:i'),
                ])
                ->values()
                ->all(),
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

    public function decide(VerifikasiPerpustakaanRequest $request, Perpustakaan $perpustakaan): RedirectResponse
    {
        if ($perpustakaan->status === StatusVerifikasi::Draft) {
            return redirect()->route('bidang.verifikasi.show', $perpustakaan)
                ->with('error', 'Data perpustakaan yang masih berstatus Draft belum dapat diverifikasi.');
        }

        $targetStatus = StatusVerifikasi::from($request->validated('keputusan'));

        $this->verifikasiService->verify(
            $perpustakaan,
            $request->user(),
            $targetStatus,
            $request->validated('catatan'),
        );

        $message = $targetStatus === StatusVerifikasi::Verified
            ? 'Data perpustakaan berhasil disetujui dan berstatus Terverifikasi.'
            : 'Data perpustakaan dikembalikan kepada Mitra untuk revisi.';

        return redirect()->route('bidang.verifikasi.show', $perpustakaan)
            ->with('success', $message);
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

        Cache::forget('stats:global');
        Cache::forget('stats:bidang');
        Cache::forget('stats:public');
        Cache::forget('stats:rekap-magelang');

        return redirect()->route('bidang.verifikasi.show', $perpustakaan)
            ->with('success', 'Status TPBIS & Akreditasi perpustakaan berhasil diperbarui.');
    }

    public function dokumen(Perpustakaan $perpustakaan): StreamedResponse
    {
        Gate::authorize('view', $perpustakaan);

        if (! $perpustakaan->dokumen_sk_path || ! Storage::disk('local')->exists($perpustakaan->dokumen_sk_path)) {
            abort(404, 'Dokumen SK tidak ditemukan.');
        }

        return Storage::disk('local')->response($perpustakaan->dokumen_sk_path);
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function statusOptions(): array
    {
        return array_values(array_map(
            fn (StatusVerifikasi $case): array => ['value' => $case->value, 'label' => $case->label()],
            array_filter(
                StatusVerifikasi::cases(),
                fn (StatusVerifikasi $case): bool => $case !== StatusVerifikasi::Draft,
            ),
        ));
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function jenisOptions(): array
    {
        return $this->jenisCache->getAllOptions();
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    private function akreditasiOptions(): array
    {
        return StatusAkreditasi::accreditedOptions();
    }
}
