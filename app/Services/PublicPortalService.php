<?php

namespace App\Services;

use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Models\Kecamatan;
use App\Models\KunjunganBulanan;
use App\Models\Perpustakaan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class PublicPortalService
{
    public const MAP_POINTS_CACHE_KEY = 'stats:public:map-points';

    public function __construct(
        private readonly WilayahCacheService $wilayahCache,
        private readonly MasterJenisCacheService $jenisCache,
    ) {}

    /**
     * @return list<array{value: string, label: string, deskripsi: string|null, is_active: bool}>
     */
    public function getJenisOptions(): array
    {
        try {
            return $this->jenisCache->getAllOptions();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public function getAkreditasiOptions(): array
    {
        return StatusAkreditasi::accreditedOptions();
    }

    /**
     * @return list<array{id: int, kabupaten_id: int, kode: string, nama: string}>
     */
    public function getKecamatans(): array
    {
        try {
            if (! Schema::hasTable('kecamatans')) {
                return [];
            }

            return $this->wilayahCache->getKecamatans();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, list<array{id: int, kode: string, nama: string, tipe: string}>>
     */
    public function getDesasGroupedByKecamatan(): array
    {
        try {
            if (! Schema::hasTable('desas')) {
                return [];
            }

            return $this->wilayahCache->getDesasGroupedByKecamatan();
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * @return array{search: string, kecamatan: string, desa: string, jenis: string, badge: string, akreditasi: string}
     */
    public function extractFilters(Request $request): array
    {
        return [
            'search' => trim((string) $request->query('search', '')),
            'kecamatan' => trim((string) $request->query('kecamatan', '')),
            'desa' => trim((string) $request->query('desa', '')),
            'jenis' => trim((string) $request->query('jenis', '')),
            'badge' => trim((string) $request->query('badge', '')),
            'akreditasi' => trim((string) $request->query('akreditasi', '')),
        ];
    }

    /**
     * Mengembalikan statistik portal publik sebagai plain scalar array (aman untuk serializable_classes=false).
     *
     * @return array<string, mixed>
     */
    public function getPublicStats(): array
    {
        $jenisOptions = $this->getJenisOptions();
        $fallbackPerJenis = array_map(
            fn (array $opt): array => [
                'value' => (string) $opt['value'],
                'label' => (string) $opt['label'],
                'total' => 0,
            ],
            $jenisOptions,
        );
        $fallbackPerAkreditasi = array_map(
            fn (StatusAkreditasi $status): array => [
                'value' => $status->value,
                'label' => $status->label(),
                'total' => 0,
            ],
            StatusAkreditasi::accreditedCases(),
        );

        $tahunIni = (int) now()->year;
        $bulanIni = (int) now()->month;
        $periodeBulanIni = KunjunganBulanan::namaBulan($bulanIni).' '.$tahunIni;

        $fallback = [
            'total_perpustakaan' => 0,
            'terverifikasi' => 0,
            'kecamatan' => 0,
            'menunggu_verifikasi' => 0,
            'revisi' => 0,
            'total_anggota' => 0,
            'total_koleksi' => 0,
            'total_judul' => 0,
            'total_kunjungan_bulanan' => 0,
            'periode_bulan_ini' => $periodeBulanIni,
            'kunjungan_bulan_ini' => 0,
            'pelapor_bulan_ini' => 0,
            'anggota_baru_bulan_ini' => 0,
            'total_pustakawan' => 0,
            'total_tenaga_teknis' => 0,
            'badge_tpbis' => 0,
            'badge_akreditasi' => 0,
            'dengan_npp_resmi' => 0,
            'tanpa_npp_resmi' => 0,
            'per_jenis' => $fallbackPerJenis,
            'per_kecamatan' => [],
            'semua_kecamatan' => [],
            'per_akreditasi' => $fallbackPerAkreditasi,
        ];

        try {
            if (! Schema::hasTable('perpustakaans') || ! Schema::hasTable('kecamatans')) {
                return $fallback;
            }

            /** @var array<string, mixed> $stats */
            $stats = Cache::remember('stats:public', now()->addMinutes(10), function () use ($jenisOptions, $tahunIni, $bulanIni, $periodeBulanIni): array {
                $countsByJenis = Perpustakaan::query()
                    ->select('jenis_perpustakaan', DB::raw('COUNT(*) as total'))
                    ->groupBy('jenis_perpustakaan')
                    ->pluck('total', 'jenis_perpustakaan');

                $perJenis = array_map(
                    fn (array $opt): array => [
                        'value' => (string) $opt['value'],
                        'label' => (string) $opt['label'],
                        'total' => (int) ($countsByJenis->get($opt['value']) ?? 0),
                    ],
                    $jenisOptions,
                );

                $countsByAkreditasi = Perpustakaan::query()
                    ->select('status_akreditasi', DB::raw('COUNT(*) as total'))
                    ->groupBy('status_akreditasi')
                    ->pluck('total', 'status_akreditasi');

                $perAkreditasi = array_map(
                    fn (StatusAkreditasi $status): array => [
                        'value' => $status->value,
                        'label' => $status->label(),
                        'total' => (int) ($countsByAkreditasi->get($status->value) ?? 0),
                    ],
                    StatusAkreditasi::accreditedCases(),
                );

                $verifiedValue = StatusVerifikasi::Verified->value;
                $kecStatsRows = DB::table('perpustakaans')
                    ->whereNull('deleted_at')
                    ->whereNotNull('kecamatan')
                    ->where('kecamatan', '!=', '')
                    ->selectRaw('UPPER(kecamatan) as kec_key')
                    ->selectRaw('COUNT(*) as total')
                    ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as terverifikasi', [$verifiedValue])
                    ->selectRaw('SUM(CASE WHEN badge_tpbis = ? THEN 1 ELSE 0 END) as tpbis', [true])
                    ->selectRaw('SUM(CASE WHEN badge_akreditasi = ? THEN 1 ELSE 0 END) as akreditasi', [true])
                    ->groupByRaw('UPPER(kecamatan)')
                    ->get()
                    ->keyBy('kec_key');

                $allKecamatans = $this->wilayahCache->getKecamatans();
                $semuaKecamatan = [];

                foreach ($allKecamatans as $kec) {
                    $key = mb_strtoupper((string) $kec['nama'], 'UTF-8');
                    $row = $kecStatsRows->get($key);

                    $semuaKecamatan[] = [
                        'nama' => (string) $kec['nama'],
                        'total' => $row ? (int) $row->total : 0,
                        'terverifikasi' => $row ? (int) $row->terverifikasi : 0,
                        'tpbis' => $row ? (int) $row->tpbis : 0,
                        'akreditasi' => $row ? (int) $row->akreditasi : 0,
                    ];
                }

                usort($semuaKecamatan, function (array $a, array $b): int {
                    if ($b['total'] !== $a['total']) {
                        return $b['total'] <=> $a['total'];
                    }

                    return strcmp($a['nama'], $b['nama']);
                });

                $perKecamatan = array_values(array_map(
                    fn (array $item): array => [
                        'nama' => $item['nama'],
                        'total' => $item['total'],
                    ],
                    array_slice(
                        array_filter($semuaKecamatan, fn (array $item): bool => $item['total'] > 0),
                        0,
                        8,
                    ),
                ));

                $kunjunganBulanIni = 0;
                $pelaporBulanIni = 0;
                $anggotaBaruBulanIni = 0;

                if (Schema::hasTable('kunjungan_bulanans')) {
                    $rekapQuery = KunjunganBulanan::query()
                        ->where('tahun', $tahunIni)
                        ->where('bulan', $bulanIni)
                        ->whereHas('perpustakaan');

                    $kunjunganBulanIni = (int) (clone $rekapQuery)->sum('jumlah_kunjungan');
                    $pelaporBulanIni = (int) (clone $rekapQuery)->distinct()->count('perpustakaan_id');
                    $anggotaBaruBulanIni = (int) (clone $rekapQuery)->sum('jumlah_anggota_baru');
                }

                return [
                    'total_perpustakaan' => Perpustakaan::query()->count(),
                    'terverifikasi' => Perpustakaan::query()->withStatus(StatusVerifikasi::Verified)->count(),
                    'kecamatan' => Kecamatan::query()->count(),
                    'menunggu_verifikasi' => Perpustakaan::query()->withStatus(StatusVerifikasi::Pending)->count(),
                    'revisi' => Perpustakaan::query()->withStatus(StatusVerifikasi::Revision)->count(),
                    'total_anggota' => (int) Perpustakaan::query()->sum('jumlah_anggota'),
                    'total_koleksi' => (int) Perpustakaan::query()->sum('jumlah_eksemplar_buku'),
                    'total_judul' => (int) Perpustakaan::query()->sum('jumlah_judul_buku'),
                    'total_kunjungan_bulanan' => (int) Perpustakaan::query()->sum('jumlah_pengunjung_bulanan'),
                    'periode_bulan_ini' => $periodeBulanIni,
                    'kunjungan_bulan_ini' => $kunjunganBulanIni,
                    'pelapor_bulan_ini' => $pelaporBulanIni,
                    'anggota_baru_bulan_ini' => $anggotaBaruBulanIni,
                    'total_pustakawan' => (int) Perpustakaan::query()->sum('jumlah_pustakawan'),
                    'total_tenaga_teknis' => (int) Perpustakaan::query()->sum('jumlah_tenaga_teknis'),
                    'badge_tpbis' => Perpustakaan::query()->where('badge_tpbis', true)->count(),
                    'badge_akreditasi' => Perpustakaan::query()->where('badge_akreditasi', true)->count(),
                    'dengan_npp_resmi' => Perpustakaan::query()->where('npp', 'not like', 'NONPP%')->count(),
                    'tanpa_npp_resmi' => Perpustakaan::query()->where('npp', 'like', 'NONPP%')->count(),
                    'per_jenis' => $perJenis,
                    'per_kecamatan' => $perKecamatan,
                    'semua_kecamatan' => $semuaKecamatan,
                    'per_akreditasi' => $perAkreditasi,
                ];
            });

            return $stats;
        } catch (Throwable) {
            return $fallback;
        }
    }

    /**
     * @param  array{search: string, kecamatan: string, desa?: string, jenis: string, badge: string, akreditasi?: string}  $filters
     * @return array<string, mixed>
     */
    public function getDirectory(array $filters, int $perPage = 12): array
    {
        $empty = [
            'data' => [],
            'links' => [],
            'total' => 0,
            'from' => null,
            'to' => null,
        ];

        try {
            if (! Schema::hasTable('perpustakaans')) {
                return $empty;
            }

            $jenisOptions = $this->getJenisOptions();
            $allJenisCodes = array_column($jenisOptions, 'value');
            $jenisLabels = [];
            foreach ($jenisOptions as $opt) {
                $jenisLabels[$opt['value']] = $opt['label'];
            }

            $query = Perpustakaan::query()
                ->withStatus(StatusVerifikasi::Verified)
                ->orderBy('nama');

            if (($filters['search'] ?? '') !== '') {
                $searchLower = '%'.mb_strtolower($filters['search'], 'UTF-8').'%';
                $query->where(function (Builder $subQuery) use ($searchLower): void {
                    $subQuery->whereRaw('LOWER(npp) LIKE ?', [$searchLower])
                        ->orWhereRaw('LOWER(nama) LIKE ?', [$searchLower])
                        ->orWhereRaw("LOWER(COALESCE(sub_jenis_perpustakaan, '')) LIKE ?", [$searchLower])
                        ->orWhereRaw("LOWER(COALESCE(lembaga_induk, '')) LIKE ?", [$searchLower])
                        ->orWhereRaw('LOWER(kecamatan) LIKE ?', [$searchLower])
                        ->orWhereRaw('LOWER(desa) LIKE ?', [$searchLower])
                        ->orWhereRaw('LOWER(alamat) LIKE ?', [$searchLower]);
                });
            }

            if (($filters['kecamatan'] ?? '') !== '') {
                $query->whereRaw('UPPER(kecamatan) = ?', [mb_strtoupper($filters['kecamatan'], 'UTF-8')]);
            }

            if (($filters['desa'] ?? '') !== '') {
                $query->whereRaw('UPPER(desa) = ?', [mb_strtoupper($filters['desa'], 'UTF-8')]);
            }

            if (($filters['jenis'] ?? '') !== '' && in_array($filters['jenis'], $allJenisCodes, true)) {
                $query->where('jenis_perpustakaan', $filters['jenis']);
            }

            if (($filters['badge'] ?? '') === 'tpbis') {
                $query->where('badge_tpbis', true);
            } elseif (($filters['badge'] ?? '') === 'akreditasi') {
                $query->where('badge_akreditasi', true);
            }

            if (($filters['akreditasi'] ?? '') !== '' && in_array($filters['akreditasi'], StatusAkreditasi::values(), true)) {
                $query->where('status_akreditasi', $filters['akreditasi']);
            }

            return $query
                ->paginate($perPage)
                ->withQueryString()
                ->through(fn (Perpustakaan $item): array => $this->formatPublicLibrary($item, $jenisLabels))
                ->toArray();
        } catch (Throwable) {
            return $empty;
        }
    }

    /**
     * Mengembalikan daftar perpustakaan dalam satu kecamatan yang dikelompokkan berdasarkan jenis perpustakaan.
     *
     * @return array{kecamatan: string, total: int, groups: list<array{value: string, label: string, total: int, items: list<array<string, mixed>>}>}
     */
    public function getLibrariesByKecamatan(string $kecamatan): array
    {
        $kecamatan = trim($kecamatan);

        $empty = [
            'kecamatan' => $kecamatan,
            'total' => 0,
            'groups' => [],
        ];

        if ($kecamatan === '') {
            return $empty;
        }

        try {
            if (! Schema::hasTable('perpustakaans')) {
                return $empty;
            }

            $jenisOptions = $this->getJenisOptions();
            $jenisLabels = [];
            foreach ($jenisOptions as $opt) {
                $jenisLabels[$opt['value']] = $opt['label'];
            }

            $items = Perpustakaan::query()
                ->whereRaw('UPPER(kecamatan) = ?', [mb_strtoupper($kecamatan, 'UTF-8')])
                ->orderBy('nama')
                ->get()
                ->map(fn (Perpustakaan $item): array => $this->formatPublicLibrary($item, $jenisLabels))
                ->all();

            $buckets = [];
            foreach ($items as $item) {
                $code = (string) ($item['jenis_perpustakaan'] ?? '');
                $buckets[$code][] = $item;
            }

            $groups = [];
            foreach ($jenisOptions as $opt) {
                $code = (string) $opt['value'];
                if (! empty($buckets[$code])) {
                    $groups[] = [
                        'value' => $code,
                        'label' => (string) $opt['label'],
                        'total' => count($buckets[$code]),
                        'items' => array_values($buckets[$code]),
                    ];
                    unset($buckets[$code]);
                }
            }

            foreach ($buckets as $code => $bucketItems) {
                $groups[] = [
                    'value' => (string) $code,
                    'label' => (string) ($bucketItems[0]['jenis_label'] ?? ($code !== '' ? $code : 'Lainnya')),
                    'total' => count($bucketItems),
                    'items' => array_values($bucketItems),
                ];
            }

            return [
                'kecamatan' => $kecamatan,
                'total' => count($items),
                'groups' => $groups,
            ];
        } catch (Throwable) {
            return $empty;
        }
    }

    /**
     * @param  array<string, string>  $jenisLabels
     * @return array<string, mixed>
     */
    private function formatPublicLibrary(Perpustakaan $item, array $jenisLabels): array
    {
        return [
            'id' => $item->id,
            'npp' => $item->npp,
            'nama' => $item->nama,
            'jenis_perpustakaan' => $item->jenisCode(),
            'jenis_label' => $item->jenisLabel($jenisLabels),
            'sub_jenis_perpustakaan' => $item->sub_jenis_perpustakaan,
            'lembaga_induk' => $item->lembaga_induk,
            'status' => (string) ($item->status?->value ?? ''),
            'status_label' => (string) ($item->status?->label() ?? ''),
            'status_kelembagaan' => $item->status_kelembagaan,
            'nama_pengelola' => $item->nama_pengelola,
            'kontak_pengelola' => $item->kontak_pengelola,
            'email_pengelola' => $item->email_pengelola,
            'kecamatan' => $item->kecamatan,
            'desa' => $item->desa,
            'alamat' => $item->alamat,
            'latitude' => $item->latitude !== null ? (string) $item->latitude : null,
            'longitude' => $item->longitude !== null ? (string) $item->longitude : null,
            'jumlah_pustakawan' => (int) $item->jumlah_pustakawan,
            'jumlah_tenaga_teknis' => (int) $item->jumlah_tenaga_teknis,
            'jumlah_judul_buku' => (int) $item->jumlah_judul_buku,
            'jumlah_eksemplar_buku' => (int) $item->jumlah_eksemplar_buku,
            'jumlah_koleksi_digital' => (int) $item->jumlah_koleksi_digital,
            'jumlah_anggota' => (int) $item->jumlah_anggota,
            'jumlah_pengunjung_bulanan' => (int) $item->jumlah_pengunjung_bulanan,
            'luas_gedung' => $item->luas_gedung !== null ? (string) $item->luas_gedung : null,
            'jam_operasional' => $item->jam_operasional,
            'status_akreditasi' => $item->status_akreditasi?->value,
            'akreditasi_label' => $item->status_akreditasi?->label(),
            'badge_tpbis' => (bool) $item->badge_tpbis,
            'tahun_tpbis' => $item->tahun_tpbis,
            'badge_akreditasi' => (bool) $item->badge_akreditasi,
            'tahun_akreditasi' => $item->tahun_akreditasi,
            'badge_catatan' => $item->badge_catatan,
            'sumber_data' => $item->sumber_data ?? 'manual',
            'tahun_berdiri' => $item->tahun_berdiri,
            'kode_pos' => $item->kode_pos,
            'website' => $item->website,
        ];
    }

    /**
     * Mengembalikan daftar titik koordinat perpustakaan valid di wilayah Kabupaten Magelang sebagai plain scalar array.
     *
     * @return list<array<string, mixed>>
     */
    public function getMapLibraryPoints(): array
    {
        try {
            if (! Schema::hasTable('perpustakaans')) {
                return [];
            }

            /** @var list<array<string, mixed>> $points */
            $points = Cache::remember(self::MAP_POINTS_CACHE_KEY, now()->addMinutes(10), function (): array {
                $jenisLabels = $this->jenisCache->getLabelMap();

                return Perpustakaan::query()
                    ->whereNotNull('latitude')
                    ->whereNotNull('longitude')
                    ->whereBetween('latitude', [-7.80, -7.20])
                    ->whereBetween('longitude', [109.95, 110.55])
                    ->orderBy('nama')
                    ->get([
                        'id',
                        'npp',
                        'nama',
                        'jenis_perpustakaan',
                        'sub_jenis_perpustakaan',
                        'lembaga_induk',
                        'kecamatan',
                        'desa',
                        'alamat',
                        'latitude',
                        'longitude',
                        'status',
                        'badge_tpbis',
                        'badge_akreditasi',
                        'status_akreditasi',
                    ])
                    ->map(fn (Perpustakaan $item): array => [
                        'id' => (int) $item->id,
                        'npp' => (string) ($item->npp ?? ''),
                        'nama' => (string) $item->nama,
                        'jenis' => (string) $item->jenisCode(),
                        'jenis_label' => (string) $item->jenisLabel($jenisLabels),
                        'sub_jenis_perpustakaan' => (string) ($item->sub_jenis_perpustakaan ?? ''),
                        'lembaga_induk' => (string) ($item->lembaga_induk ?? ''),
                        'kecamatan' => (string) ($item->kecamatan ?? ''),
                        'desa' => (string) ($item->desa ?? ''),
                        'alamat' => (string) ($item->alamat ?? ''),
                        'lat' => (float) $item->latitude,
                        'lng' => (float) $item->longitude,
                        'status' => (string) ($item->status?->value ?? ''),
                        'status_label' => (string) ($item->status?->label() ?? ''),
                        'badge_tpbis' => (bool) $item->badge_tpbis,
                        'badge_akreditasi' => (bool) $item->badge_akreditasi,
                        'akreditasi' => (string) ($item->status_akreditasi?->value ?? ''),
                    ])
                    ->values()
                    ->all();
            });

            return $points;
        } catch (Throwable) {
            return [];
        }
    }
}
