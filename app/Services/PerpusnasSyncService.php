<?php

namespace App\Services;

use App\Enums\JenisPerpustakaan;
use App\Enums\StatusAkreditasi;
use App\Enums\StatusVerifikasi;
use App\Models\PerpusnasSyncLog;
use App\Models\Perpustakaan;
use App\Models\User;
use App\Support\Uppercase;
use App\Support\UrlSafetyValidator;
use DOMDocument;
use DOMElement;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

class PerpusnasSyncService
{
    /**
     * Pemetaan kode kecamatan Perpusnas (digit 5-6 dari NPP 3308XX) ke nama resmi Kabupaten Magelang.
     *
     * @var array<string, string>
     */
    private const KECAMATAN_CODE_MAP = [
        '01' => 'SALAMAN',
        '02' => 'BOROBUDUR',
        '03' => 'NGLUWAR',
        '04' => 'SALAM',
        '05' => 'SRUMBUNG',
        '06' => 'DUKUN',
        '07' => 'SAWANGAN',
        '08' => 'MUNTILAN',
        '09' => 'MUNGKID',
        '10' => 'MERTOYUDAN',
        '11' => 'TEMPURAN',
        '12' => 'KAJORAN',
        '13' => 'KALIANGKRIK',
        '14' => 'BANDONGAN',
        '15' => 'CANDIMULYO',
        '16' => 'PAKIS',
        '17' => 'NGABLAK',
        '18' => 'GRABAG',
        '19' => 'TEGALREJO',
        '20' => 'SECANG',
        '21' => 'WINDUSARI',
    ];

    /**
     * Normalisasi variasi ejaan nama desa/kelurahan dari ekspor data.perpusnas.go.id.
     *
     * @var array<string, string>
     */
    private const DESA_ALIASES = [
        'sukorini' => 'SOKORINI',
        'banjarretno' => 'BANJARETNO',
        'pekunden' => 'PAKUNDEN',
        'suronalan' => 'SORONALAN',
        'sumberejo' => 'SUMBERREJO',
        'suko sari' => 'SUKOSARI',
        'kajangkoso' => 'KAJANGSOKO',
        'kricing' => 'KRINCING',
    ];

    /**
     * Nama perpustakaan generik yang perlu diperjelas dengan nama Lembaga Induk.
     *
     * @var list<string>
     */
    private const GENERIC_LIBRARY_NAMES = [
        '',
        'perpustakaan',
        'perpus',
        'perpustakaan sekolah',
        'perpustakaan desa',
        'perpustakaan kelurahan',
        'perpustakaan umum',
        'sumber ilmu',
        'cahaya ilmu',
        'jendela ilmu',
        'mutiara ilmu',
        'gudang ilmu',
        'taman ilmu',
        'pelita ilmu',
        'lentera ilmu',
        'griya ilmu',
        'sinar ilmu',
        'pintu ilmu',
        'bintang pustaka',
        'pustaka ilmu',
        'pustaka cerdas',
        'cerdas',
        'ganesha',
        'pelangi',
        'tunas harapan',
        'harapan bangsa',
        'karya bakti',
        'al falah',
        'al ikhlas',
        'an nur',
        'bintang ilmu',
        'matahari',
        'melati',
        'kencana',
        'nusantara',
        'literasi',
        'taman baca',
        'tbm',
        'rumah baca',
    ];

    public function __construct(
        private readonly WilayahCacheService $wilayahCache,
        private readonly MasterJenisCacheService $jenisCache,
    ) {}

    public function syncFromFile(
        string $filePath,
        ?User $actor = null,
        string $defaultStatus = 'verified',
        bool $onlyMagelang = true,
        ?string $referensi = null,
        ?string $sumber = null,
    ): PerpusnasSyncLog {
        $content = @file_get_contents($filePath);
        $ext = strtolower(pathinfo($referensi ?? $filePath, PATHINFO_EXTENSION));

        if ($content === false) {
            return $this->recordFailure($actor, $sumber ?? ($ext !== '' ? $ext : 'file'), $referensi ?? basename($filePath), 'Gagal membaca file impor.');
        }

        $trimmedHead = strtolower(substr(ltrim($content), 0, 512));
        $isHtml = in_array($ext, ['xls', 'html', 'htm'], true)
            || str_contains($trimmedHead, '<table')
            || str_contains($trimmedHead, '<html')
            || str_contains($trimmedHead, '<!doctype html');

        if ($isHtml) {
            return $this->syncFromHtmlTableString(
                $content,
                $actor,
                $defaultStatus,
                $onlyMagelang,
                $referensi ?? basename($filePath),
                $sumber ?? ($ext === 'xls' ? 'xls' : 'html'),
            );
        }

        if ($ext === 'json' || str_starts_with(ltrim($content), '{') || str_starts_with(ltrim($content), '[')) {
            return $this->syncFromJsonString(
                $content,
                $actor,
                $defaultStatus,
                $onlyMagelang,
                $referensi ?? basename($filePath),
                $sumber ?? 'json',
            );
        }

        return $this->syncFromCsvString(
            $content,
            $actor,
            $defaultStatus,
            $onlyMagelang,
            $referensi ?? basename($filePath),
            $sumber ?? 'csv',
        );
    }

    public function syncFromXlsFile(
        string $filePath,
        ?User $actor = null,
        string $defaultStatus = 'verified',
        bool $onlyMagelang = true,
        ?string $referensi = null,
        string $sumber = 'xls',
    ): PerpusnasSyncLog {
        $content = @file_get_contents($filePath);

        if ($content === false) {
            return $this->recordFailure($actor, $sumber, $referensi ?? basename($filePath), 'Gagal membaca file XLS.');
        }

        return $this->syncFromHtmlTableString($content, $actor, $defaultStatus, $onlyMagelang, $referensi ?? basename($filePath), $sumber);
    }

    public function syncFromHtmlTableString(
        string $htmlContent,
        ?User $actor = null,
        string $defaultStatus = 'verified',
        bool $onlyMagelang = true,
        ?string $referensi = null,
        string $sumber = 'xls',
    ): PerpusnasSyncLog {
        $rows = $this->parseHtmlTable($htmlContent);

        if ($rows === []) {
            return $this->recordFailure($actor, $sumber, $referensi, 'File XLS/HTML kosong atau tidak memuat tabel daftar perpustakaan yang terbaca.');
        }

        return $this->syncRows($rows, $actor, $sumber, $referensi, $defaultStatus, $onlyMagelang);
    }

    public function syncFromCsvFile(
        string $filePath,
        ?User $actor = null,
        string $defaultStatus = 'verified',
        bool $onlyMagelang = true,
        ?string $referensi = null,
        string $sumber = 'csv',
    ): PerpusnasSyncLog {
        $content = @file_get_contents($filePath);

        if ($content === false) {
            return $this->recordFailure($actor, $sumber, $referensi ?? basename($filePath), 'Gagal membaca file CSV.');
        }

        return $this->syncFromCsvString($content, $actor, $defaultStatus, $onlyMagelang, $referensi ?? basename($filePath), $sumber);
    }

    public function syncFromCsvString(
        string $csvContent,
        ?User $actor = null,
        string $defaultStatus = 'verified',
        bool $onlyMagelang = true,
        ?string $referensi = null,
        string $sumber = 'csv',
    ): PerpusnasSyncLog {
        $rows = $this->parseCsv($csvContent);

        if ($rows === []) {
            return $this->recordFailure($actor, $sumber, $referensi, 'File CSV kosong atau format header tidak terbaca.');
        }

        return $this->syncRows($rows, $actor, $sumber, $referensi, $defaultStatus, $onlyMagelang);
    }

    public function syncFromJsonString(
        string $jsonContent,
        ?User $actor = null,
        string $defaultStatus = 'verified',
        bool $onlyMagelang = true,
        ?string $referensi = null,
        string $sumber = 'json',
    ): PerpusnasSyncLog {
        $decoded = json_decode($jsonContent, true);

        if (! is_array($decoded)) {
            return $this->recordFailure($actor, $sumber, $referensi, 'Format JSON tidak valid.');
        }

        $rows = $this->extractJsonRows($decoded);

        if ($rows === []) {
            return $this->recordFailure($actor, $sumber, $referensi, 'Data JSON kosong atau tidak memuat array daftar perpustakaan.');
        }

        return $this->syncRows($rows, $actor, $sumber, $referensi, $defaultStatus, $onlyMagelang);
    }

    public function syncFromEndpoint(
        string $url,
        ?string $token = null,
        ?User $actor = null,
        string $defaultStatus = 'verified',
        bool $onlyMagelang = true,
        string $sumber = 'endpoint',
    ): PerpusnasSyncLog {
        if (! UrlSafetyValidator::isSafePublicHttpUrl($url)) {
            return $this->recordFailure(
                $actor,
                $sumber,
                $url,
                'URL endpoint ditolak demi keamanan (hanya alamat publik HTTP/HTTPS yang diizinkan).',
            );
        }

        $timeout = (int) config('services.perpusnas.timeout', 30);

        try {
            $request = Http::timeout($timeout)
                ->withOptions([
                    'allow_redirects' => [
                        'max' => 3,
                        'strict' => true,
                        'protocols' => ['http', 'https'],
                    ],
                ])
                ->accept('application/json, text/csv, text/html, text/plain, */*');

            if (filled($token)) {
                $request = $request->withToken((string) $token);
            }

            $response = $request->get($url);

            if (! $response->successful()) {
                return $this->recordFailure(
                    $actor,
                    $sumber,
                    $url,
                    "Endpoint mengembalikan status HTTP {$response->status()}.",
                );
            }

            $contentType = strtolower((string) $response->header('Content-Type'));
            $body = $response->body();

            if (str_contains($contentType, 'json') || str_starts_with(ltrim($body), '{') || str_starts_with(ltrim($body), '[')) {
                return $this->syncFromJsonString($body, $actor, $defaultStatus, $onlyMagelang, $url, $sumber);
            }

            if (str_contains($contentType, 'html') || str_contains(strtolower(substr(ltrim($body), 0, 512)), '<table')) {
                return $this->syncFromHtmlTableString($body, $actor, $defaultStatus, $onlyMagelang, $url, $sumber);
            }

            return $this->syncFromCsvString($body, $actor, $defaultStatus, $onlyMagelang, $url, $sumber);
        } catch (Throwable $exception) {
            return $this->recordFailure(
                $actor,
                $sumber,
                $url,
                'Gagal terhubung ke endpoint Perpusnas: '.$exception->getMessage(),
            );
        }
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function syncRows(
        array $rows,
        ?User $actor,
        string $sumber,
        ?string $referensi,
        string $defaultStatus = 'verified',
        bool $onlyMagelang = true,
    ): PerpusnasSyncLog {
        $magelang = $this->wilayahCache->getDefaultKabupaten();
        $kabKode = (string) config('services.perpusnas.kabupaten_kode', '3308');
        $defaultOwner = $this->resolveDefaultOwner($actor);
        $validStatus = $defaultStatus === StatusVerifikasi::Pending->value
            ? StatusVerifikasi::Pending
            : StatusVerifikasi::Verified;

        $kecamatanMap = [];
        foreach ($this->wilayahCache->getKecamatans() as $kec) {
            $kecamatanMap[strtolower($kec['nama'])] = $kec['nama'];
        }

        $desasByKecamatan = $this->wilayahCache->getDesasGroupedByKecamatan();
        $jenisMap = $this->buildJenisLookupMap();

        $totalDiproses = 0;
        $totalDilewatiValidasi = 0;
        $errors = [];
        $candidates = [];

        foreach ($rows as $index => $rawRow) {
            if (! is_array($rawRow)) {
                continue;
            }

            $totalDiproses++;
            $row = $this->normalizeRowKeys($rawRow);
            $rowNumber = $index + 1;

            $candidate = $this->buildCandidate($row, $rowNumber, $kabKode, $onlyMagelang, $kecamatanMap, $desasByKecamatan, $jenisMap, $errors);
            if ($candidate === null) {
                $totalDilewatiValidasi++;

                continue;
            }

            $candidates[] = $candidate;
        }

        $clusters = $this->deduplicateCandidates($candidates);
        $duplicatesMerged = max(0, count($candidates) - count($clusters));

        $totalDibuat = 0;
        $totalDiperbarui = 0;
        $withOfficialNpp = 0;
        $withoutOfficialNpp = 0;

        foreach ($clusters as $record) {
            if ($onlyMagelang && ! $record['in_magelang_scope']) {
                $totalDilewatiValidasi++;
                $this->pushError($errors, "Baris {$record['row_number']}: \"{$record['nama']}\" dilewati karena tanpa NPP dan tidak terdeteksi di wilayah Kabupaten Magelang.");

                continue;
            }

            $hasOfficialNpp = $record['has_official_npp'];
            $npp = $record['npp'];

            if ($hasOfficialNpp) {
                $withOfficialNpp++;
            } else {
                $withoutOfficialNpp++;
                $npp = $this->generatePlaceholderNpp($record);
            }

            $existing = Perpustakaan::query()->withTrashed()->where('npp', $npp)->first();

            if ($existing) {
                $updates = [
                    'nama' => $record['nama'],
                    'provinsi_id' => $magelang['provinsi_id'],
                    'kabupaten_id' => $magelang['id'],
                    'sumber_data' => 'perpusnas',
                    'perpusnas_synced_at' => now(),
                ];

                $optionalColumns = [
                    'jenis_perpustakaan',
                    'status_kelembagaan',
                    'tahun_berdiri',
                    'nama_pengelola',
                    'kontak_pengelola',
                    'email_pengelola',
                    'website',
                    'sub_jenis_perpustakaan',
                    'lembaga_induk',
                    'kecamatan',
                    'desa',
                    'kode_pos',
                    'latitude',
                    'longitude',
                    'jam_operasional',
                    'status_akreditasi',
                ];

                foreach ($optionalColumns as $col) {
                    if ($record[$col] !== null && $record[$col] !== '') {
                        $updates[$col] = $record[$col];
                    }
                }

                if ($record['alamat'] !== '') {
                    $updates['alamat'] = $record['alamat'];
                }

                $numericColumns = [
                    'jumlah_pustakawan',
                    'jumlah_tenaga_teknis',
                    'jumlah_judul_buku',
                    'jumlah_eksemplar_buku',
                    'jumlah_koleksi_digital',
                    'jumlah_anggota',
                    'jumlah_pengunjung_bulanan',
                    'luas_gedung',
                ];

                foreach ($numericColumns as $col) {
                    if ($record[$col] !== null) {
                        $updates[$col] = $record[$col];
                    }
                }

                if ($existing->trashed()) {
                    $existing->restore();
                }

                // Pertahankan badge lokal (badge_tpbis, badge_akreditasi, badge_catatan), dokumen SK, dan rekap bulanan.
                $existing->update($updates);
                $totalDiperbarui++;

                continue;
            }

            $targetStatus = $hasOfficialNpp ? $validStatus : StatusVerifikasi::Pending;
            $badgeAkreditasi = (bool) $record['akreditasi_sudah'];

            Perpustakaan::create([
                'user_id' => $defaultOwner->id,
                'provinsi_id' => $magelang['provinsi_id'],
                'kabupaten_id' => $magelang['id'],
                'npp' => $npp,
                'nama' => $record['nama'],
                'jenis_perpustakaan' => $record['jenis_perpustakaan'] ?? JenisPerpustakaan::Umum->value,
                'sub_jenis_perpustakaan' => $record['sub_jenis_perpustakaan'],
                'lembaga_induk' => $record['lembaga_induk'],
                'status_kelembagaan' => $record['status_kelembagaan'],
                'tahun_berdiri' => $record['tahun_berdiri'],
                'nama_pengelola' => $record['nama_pengelola'],
                'kontak_pengelola' => $record['kontak_pengelola'],
                'email_pengelola' => $record['email_pengelola'],
                'website' => $record['website'],
                'alamat' => $record['alamat'] !== '' ? $record['alamat'] : 'KABUPATEN MAGELANG, JAWA TENGAH',
                'kecamatan' => $record['kecamatan'],
                'desa' => $record['desa'],
                'kode_pos' => $record['kode_pos'],
                'latitude' => $record['latitude'],
                'longitude' => $record['longitude'],
                'jumlah_pustakawan' => $record['jumlah_pustakawan'] ?? 0,
                'jumlah_tenaga_teknis' => $record['jumlah_tenaga_teknis'] ?? 0,
                'jumlah_judul_buku' => $record['jumlah_judul_buku'] ?? 0,
                'jumlah_eksemplar_buku' => $record['jumlah_eksemplar_buku'] ?? 0,
                'jumlah_koleksi_digital' => $record['jumlah_koleksi_digital'] ?? 0,
                'jumlah_anggota' => $record['jumlah_anggota'] ?? 0,
                'jumlah_pengunjung_bulanan' => $record['jumlah_pengunjung_bulanan'] ?? 0,
                'luas_gedung' => $record['luas_gedung'],
                'status_akreditasi' => $record['status_akreditasi'] ?? StatusAkreditasi::Belum,
                'badge_akreditasi' => $badgeAkreditasi,
                'badge_catatan' => $badgeAkreditasi ? 'TERAKREDITASI MENURUT DATA.PERPUSNAS.GO.ID.' : null,
                'badge_updated_at' => $badgeAkreditasi ? now() : null,
                'badge_updated_by' => $badgeAkreditasi ? $actor?->id : null,
                'jam_operasional' => $record['jam_operasional'],
                'status' => $targetStatus,
                'sumber_data' => 'perpusnas',
                'perpusnas_synced_at' => now(),
                'catatan_verifikasi' => $hasOfficialNpp
                    ? 'DISINKRONKAN DARI DATA.PERPUSNAS.GO.ID.'
                    : 'DIIMPOR DARI DATA.PERPUSNAS.GO.ID (BELUM MEMILIKI NPP RESMI).',
                'verified_at' => $targetStatus === StatusVerifikasi::Verified ? now() : null,
                'verified_by' => $targetStatus === StatusVerifikasi::Verified ? $actor?->id : null,
            ]);

            $totalDibuat++;
        }

        if ($totalDibuat > 0 || $totalDiperbarui > 0) {
            Cache::forget('stats:global');
            Cache::forget('stats:bidang');
            Cache::forget('stats:public');
            Cache::forget(PublicPortalService::MAP_POINTS_CACHE_KEY);
        }

        $totalDilewati = $totalDilewatiValidasi + $duplicatesMerged;
        $status = 'success';
        if ($totalDibuat === 0 && $totalDiperbarui === 0 && $totalDilewati > 0) {
            $status = 'failed';
        } elseif ($totalDilewati > 0) {
            $status = 'partial';
        }

        $ringkasan = "Diproses: {$totalDiproses}, Dibuat: {$totalDibuat}, Diperbarui: {$totalDiperbarui}, Dilewati: {$totalDilewati}";
        if ($duplicatesMerged > 0 || $withoutOfficialNpp > 0) {
            $ringkasan .= " (Duplikat digabungkan: {$duplicatesMerged} baris, NPP resmi: {$withOfficialNpp}, Tanpa NPP: {$withoutOfficialNpp})";
        }
        $ringkasan .= '.';

        return PerpusnasSyncLog::create([
            'user_id' => $actor?->id,
            'sumber' => $sumber,
            'referensi' => $referensi,
            'status' => $status,
            'total_diproses' => $totalDiproses,
            'total_dibuat' => $totalDibuat,
            'total_diperbarui' => $totalDiperbarui,
            'total_dilewati' => $totalDilewati,
            'ringkasan' => $ringkasan,
            'detail_errors' => $errors !== [] ? $errors : null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, string>  $kecamatanMap
     * @param  array<string, list<array{id: int, kode: string, nama: string, tipe: string}>>  $desasByKecamatan
     * @param  array<string, string>  $jenisMap
     * @param  list<string>  $errors
     * @return array<string, mixed>|null
     */
    private function buildCandidate(
        array $row,
        int $rowNumber,
        string $kabKode,
        bool $onlyMagelang,
        array $kecamatanMap,
        array $desasByKecamatan,
        array $jenisMap,
        array &$errors,
    ): ?array {
        $rawNpp = strtoupper(preg_replace('/\s+/', '', (string) $this->pickValue($row, ['npp', 'nomor_pokok_perpustakaan'])) ?? '');
        $hasOfficialNpp = false;

        if ($rawNpp !== '') {
            if (! preg_match('/^[A-Z0-9]{15,16}$/', $rawNpp)) {
                $this->pushError($errors, "Baris {$rowNumber}: NPP \"{$rawNpp}\" tidak valid (wajib 15 atau 16 karakter alfanumerik).");

                return null;
            }

            $hasOfficialNpp = true;

            if ($onlyMagelang && ! str_starts_with($rawNpp, $kabKode)) {
                $this->pushError($errors, "Baris {$rowNumber}: NPP {$rawNpp} dilewati karena di luar kode wilayah {$kabKode} (Kabupaten Magelang).");

                return null;
            }
        }

        $lembagaInduk = $this->cleanText($this->pickValue($row, ['lembaga_induk', 'nama_lembaga_induk', 'instansi_induk']), 200);
        $rawNama = $this->cleanText($this->pickValue($row, ['nama_perpustakaan', 'nama', 'name']), 200);
        $nama = $this->disambiguateLibraryName($rawNama, $lembagaInduk);

        if ($nama === null || $nama === '') {
            $label = $hasOfficialNpp ? "NPP {$rawNpp}" : "baris {$rowNumber}";
            $this->pushError($errors, "Baris {$rowNumber}: Nama perpustakaan kosong untuk {$label}.");

            return null;
        }

        $alamat = $this->cleanText($this->pickValue($row, ['alamat', 'alamat_lengkap']), 1000) ?? '';
        $kabKota = strtolower((string) $this->pickValue($row, ['kabkota', 'kab_kota', 'kabupaten', 'kabupaten_kota']));
        $kodePos = $this->cleanKodePos($this->pickValue($row, ['kode_pos', 'kodepos']));

        $kecamatan = $this->resolveKecamatan(
            (string) $this->pickValue($row, ['kecamatan', 'nama_kecamatan']),
            $alamat,
            $lembagaInduk ?? '',
            $nama,
            $hasOfficialNpp ? $rawNpp : '',
            $kabKode,
            $kecamatanMap,
        );

        $inMagelangScope = $hasOfficialNpp
            ? str_starts_with($rawNpp, $kabKode)
            : (str_contains($kabKota, 'magelang')
                || $kecamatan !== null
                || ($kodePos !== null && (str_starts_with($kodePos, '561') || str_starts_with($kodePos, '564') || str_starts_with($kodePos, '565'))));

        $rawDesa = trim((string) $this->pickValue($row, ['desa', 'kelurahan', 'desa_kelurahan', 'nama_desa']));
        $cleanDesa = preg_replace('/^(ds\.?|desa|kel\.?|kelurahan)\s+/i', '', $rawDesa) ?? $rawDesa;
        $desa = $this->matchDesa($kecamatan, trim($cleanDesa), $desasByKecamatan);

        $rawJenis = (string) $this->pickValue($row, ['jenis_perpustakaan', 'jenis', 'kategori']);
        $rawSubjenis = (string) $this->pickValue($row, ['subjenis', 'sub_jenis', 'sub_jenis_perpustakaan']);
        $subJenisPerpustakaan = $this->cleanSubjenis($rawSubjenis);
        $jenisKode = $this->resolveJenisCode($rawJenis !== '' ? $rawJenis : $rawSubjenis, $jenisMap);
        $subjenisGroup = $this->resolveSubjenisGroup($rawSubjenis, $rawJenis, $nama, $lembagaInduk ?? '');

        $rawAkreditasi = strtoupper(trim((string) $this->pickValue($row, ['akreditasi_perpus', 'status_akreditasi', 'akreditasi', 'peringkat_akreditasi'])));
        $akreditasi = $this->resolveAkreditasi($rawAkreditasi);
        $akreditasiSudah = $rawAkreditasi === 'SUDAH' || in_array($akreditasi, [StatusAkreditasi::A, StatusAkreditasi::B, StatusAkreditasi::C], true);

        $perpusnasId = $this->parseIntOrNull($this->pickValue($row, ['id', 'perpusnas_id']));
        $npsn = $this->cleanNpsn($this->pickValue($row, ['npsn']));
        $tahunBerdiri = $this->cleanTahunBerdiri($this->pickValue($row, ['tahun_berdiri', 'tahun']));
        $website = $this->cleanText($this->pickValue($row, ['website', 'situs', 'url']), 255);
        $kontak = Uppercase::nullableText($this->cleanKontak($this->pickValue($row, ['kontak_pengelola', 'no_telepon', 'telepon', 'telp', 'no_hp', 'hp'])));
        $email = Uppercase::lowercaseEmail($this->cleanText($this->pickValue($row, ['email_pengelola', 'email']), 150));
        $pengelola = Uppercase::nullableText($this->cleanText($this->pickValue($row, ['nama_kepala_perpus', 'nama_pengelola', 'pengelola', 'kepala_perpustakaan']), 150));
        $jamOperasional = Uppercase::nullableText($this->cleanText($this->pickValue($row, ['jam_operasional', 'jam_layanan']), 150));
        $statusKelembagaan = Uppercase::nullableText($this->cleanText($this->pickValue($row, ['status_lembaga', 'status_kelembagaan', 'status_perpustakaan', 'kelembagaan']), 50));
        $updatedAtRaw = $this->cleanText($this->pickValue($row, ['updated_at', 'created_at']), 50);

        $nama = Uppercase::text($nama) ?? $nama;
        $rawNama = Uppercase::nullableText($rawNama) ?? $nama;
        $lembagaInduk = Uppercase::nullableText($lembagaInduk);
        $alamat = Uppercase::text($alamat) ?? '';
        $kecamatan = Uppercase::nullableText($kecamatan);
        $desa = Uppercase::nullableText($desa);
        $kodePos = Uppercase::nullableText($kodePos);

        $latitude = $this->cleanCoordinate($this->pickValue($row, ['latitude', 'lat']), -90.0, 90.0);
        $longitude = $this->cleanCoordinate($this->pickValue($row, ['longitude', 'lng', 'lon']), -180.0, 180.0);
        if ($latitude === null || $longitude === null) {
            $latitude = null;
            $longitude = null;
        }

        $record = [
            'row_number' => $rowNumber,
            'perpusnas_id' => $perpusnasId,
            'has_official_npp' => $hasOfficialNpp,
            'in_magelang_scope' => $inMagelangScope,
            'npp' => $hasOfficialNpp ? $rawNpp : '',
            'npsn' => $npsn,
            'lembaga_induk' => $lembagaInduk,
            'raw_nama' => $rawNama ?? $nama,
            'nama' => $nama,
            'jenis_perpustakaan' => $jenisKode,
            'sub_jenis_perpustakaan' => $subJenisPerpustakaan,
            'subjenis_group' => $subjenisGroup,
            'status_kelembagaan' => $statusKelembagaan,
            'tahun_berdiri' => $tahunBerdiri,
            'nama_pengelola' => $pengelola,
            'kontak_pengelola' => $kontak,
            'email_pengelola' => $email,
            'website' => $website,
            'alamat' => $alamat,
            'kecamatan' => $kecamatan,
            'desa' => $desa,
            'kode_pos' => $kodePos,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'jumlah_pustakawan' => $this->parseIntOrNull($this->pickValue($row, ['jumlah_pustakawan', 'pustakawan'])),
            'jumlah_tenaga_teknis' => $this->parseIntOrNull($this->pickValue($row, ['jumlah_tenaga_teknis', 'tenaga_teknis'])),
            'jumlah_judul_buku' => $this->parseIntOrNull($this->pickValue($row, ['jumlah_judul_koleksi', 'jumlah_judul_buku', 'jumlah_judul', 'total_judul'])),
            'jumlah_eksemplar_buku' => $this->parseIntOrNull($this->pickValue($row, ['jumlah_eksemplar_koleksi', 'jumlah_eksemplar_buku', 'jumlah_koleksi', 'eksemplar', 'total_eksemplar'])),
            'jumlah_koleksi_digital' => $this->parseIntOrNull($this->pickValue($row, ['jumlah_koleksi_digital', 'koleksi_digital'])),
            'jumlah_anggota' => $this->parseIntOrNull($this->pickValue($row, ['jumlah_anggota', 'anggota'])),
            'jumlah_pengunjung_bulanan' => $this->parseIntOrNull($this->pickValue($row, ['jumlah_kunjungan', 'jumlah_pengunjung_bulanan', 'pengunjung_bulanan', 'pengunjung'])),
            'luas_gedung' => $this->parseFloatOrNull($this->pickValue($row, ['luas_gedung', 'luas'])),
            'status_akreditasi' => $akreditasi,
            'akreditasi_sudah' => $akreditasiSudah,
            'jam_operasional' => $jamOperasional,
            'updated_at_raw' => $updatedAtRaw ?? '',
        ];

        $record['score'] = $this->calculateCompletenessScore($record);

        return $record;
    }

    /**
     * Gabungkan duplikat menggunakan Union-Find berdasarkan NPP, NPSN, (Nama/Lembaga Induk + Kecamatan + Kelompok Subjenis),
     * atau (Alamat lengkap + Kecamatan + Kelompok Subjenis), lalu pilih 1 baris terlengkap dan isi field kosong dari duplikat.
     *
     * @param  list<array<string, mixed>>  $candidates
     * @return list<array<string, mixed>>
     */
    private function deduplicateCandidates(array $candidates): array
    {
        $count = count($candidates);
        if ($count <= 1) {
            return $candidates;
        }

        $parent = range(0, $count - 1);

        $find = function (int $i) use (&$parent): int {
            while ($parent[$i] !== $i) {
                $parent[$i] = $parent[$parent[$i]];
                $i = $parent[$i];
            }

            return $i;
        };

        $union = function (int $a, int $b) use (&$parent, $find): void {
            $ra = $find($a);
            $rb = $find($b);
            if ($ra !== $rb) {
                $parent[$rb] = $ra;
            }
        };

        $buckets = [];

        foreach ($candidates as $idx => $c) {
            $keys = [];

            if ($c['has_official_npp'] && $c['npp'] !== '') {
                $keys[] = 'npp:'.$c['npp'];
            }

            if ($c['npsn'] !== null && $c['npsn'] !== '') {
                $keys[] = 'npsn:'.$c['npsn'];
            }

            $kecKey = strtolower((string) ($c['kecamatan'] ?? ''));
            $group = (string) $c['subjenis_group'];

            $entitySource = $this->pickDedupEntityName($c);
            $normEntity = $this->normalizeEntityName($entitySource);
            if ($normEntity !== '' && strlen($normEntity) >= 5 && $kecKey !== '') {
                $keys[] = "name:{$normEntity}|{$kecKey}|{$group}";
            }

            $normAlamat = $this->normalizeAlamatForDedup((string) $c['alamat'], $kecKey, strtolower((string) ($c['desa'] ?? '')));
            if ($normAlamat !== null && $kecKey !== '') {
                $keys[] = "addr:{$normAlamat}|{$kecKey}|{$group}";
            }

            foreach ($keys as $key) {
                if (isset($buckets[$key])) {
                    $union($buckets[$key], $idx);
                } else {
                    $buckets[$key] = $idx;
                }
            }
        }

        $groups = [];
        foreach ($candidates as $idx => $c) {
            $root = $find($idx);
            $groups[$root][] = $c;
        }

        $merged = [];
        foreach ($groups as $members) {
            usort($members, function (array $a, array $b): int {
                if ($a['score'] !== $b['score']) {
                    return $b['score'] <=> $a['score'];
                }

                $cmpTime = strcmp((string) $b['updated_at_raw'], (string) $a['updated_at_raw']);
                if ($cmpTime !== 0) {
                    return $cmpTime;
                }

                $lenDiff = strlen((string) $b['alamat']) <=> strlen((string) $a['alamat']);
                if ($lenDiff !== 0) {
                    return $lenDiff;
                }

                return strlen((string) $b['nama']) <=> strlen((string) $a['nama']);
            });

            $winner = $members[0];

            if (count($members) > 1) {
                $stringFields = [
                    'npsn',
                    'lembaga_induk',
                    'jenis_perpustakaan',
                    'sub_jenis_perpustakaan',
                    'status_kelembagaan',
                    'tahun_berdiri',
                    'nama_pengelola',
                    'kontak_pengelola',
                    'email_pengelola',
                    'website',
                    'alamat',
                    'kecamatan',
                    'desa',
                    'kode_pos',
                    'jam_operasional',
                    'status_akreditasi',
                ];

                $positiveNumericFields = [
                    'jumlah_pustakawan',
                    'jumlah_tenaga_teknis',
                    'jumlah_judul_buku',
                    'jumlah_eksemplar_buku',
                    'jumlah_koleksi_digital',
                    'jumlah_anggota',
                    'jumlah_pengunjung_bulanan',
                    'luas_gedung',
                ];

                for ($i = 1, $total = count($members); $i < $total; $i++) {
                    $peer = $members[$i];

                    if (! $winner['has_official_npp'] && $peer['has_official_npp']) {
                        $winner['has_official_npp'] = true;
                        $winner['npp'] = $peer['npp'];
                    }

                    if (! $winner['akreditasi_sudah'] && $peer['akreditasi_sudah']) {
                        $winner['akreditasi_sudah'] = true;
                    }

                    if (! $winner['in_magelang_scope'] && $peer['in_magelang_scope']) {
                        $winner['in_magelang_scope'] = true;
                    }

                    foreach ($stringFields as $field) {
                        if (($winner[$field] === null || $winner[$field] === '') && $peer[$field] !== null && $peer[$field] !== '') {
                            $winner[$field] = $peer[$field];
                        }
                    }

                    if ($winner['latitude'] === null && $peer['latitude'] !== null && $peer['longitude'] !== null) {
                        $winner['latitude'] = $peer['latitude'];
                        $winner['longitude'] = $peer['longitude'];
                    }

                    foreach ($positiveNumericFields as $field) {
                        $winnerVal = $winner[$field];
                        $peerVal = $peer[$field];
                        if (($winnerVal === null || (float) $winnerVal <= 0) && $peerVal !== null && (float) $peerVal > 0) {
                            $winner[$field] = $peerVal;
                        }
                    }

                    if ($winner['perpusnas_id'] === null && $peer['perpusnas_id'] !== null) {
                        $winner['perpusnas_id'] = $peer['perpusnas_id'];
                    }
                }
            }

            $merged[] = $winner;
        }

        return $merged;
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function calculateCompletenessScore(array $record): int
    {
        $score = 0;

        if ($record['has_official_npp']) {
            $score += 100;
        }
        if ($record['npsn'] !== null && $record['npsn'] !== '') {
            $score += 12;
        }
        if ($record['akreditasi_sudah']) {
            $score += 10;
        }
        if (($record['jumlah_judul_buku'] ?? 0) > 0) {
            $score += 8;
        }
        if (($record['jumlah_eksemplar_buku'] ?? 0) > 0) {
            $score += 8;
        }

        $metaFields = [
            'kecamatan',
            'desa',
            'kode_pos',
            'nama_pengelola',
            'kontak_pengelola',
            'email_pengelola',
            'website',
            'tahun_berdiri',
            'jam_operasional',
            'status_kelembagaan',
            'jenis_perpustakaan',
        ];

        foreach ($metaFields as $field) {
            if ($record[$field] !== null && $record[$field] !== '') {
                $score += 5;
            }
        }

        if (strlen((string) $record['alamat']) >= 12) {
            $score += 5;
        }
        if ($record['latitude'] !== null && $record['longitude'] !== null) {
            $score += 5;
        }
        if (($record['jumlah_anggota'] ?? 0) > 0) {
            $score += 5;
        }
        if (($record['jumlah_pengunjung_bulanan'] ?? 0) > 0) {
            $score += 5;
        }
        if (($record['jumlah_pustakawan'] ?? 0) > 0) {
            $score += 5;
        }
        if (($record['jumlah_tenaga_teknis'] ?? 0) > 0) {
            $score += 5;
        }

        return $score;
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function pickDedupEntityName(array $record): string
    {
        $rawNama = trim((string) ($record['raw_nama'] ?? ''));
        $lembagaInduk = trim((string) ($record['lembaga_induk'] ?? ''));

        if ($lembagaInduk !== '' && $this->isGenericName($rawNama)) {
            return $lembagaInduk;
        }

        return $lembagaInduk !== '' ? $lembagaInduk : (string) $record['nama'];
    }

    private function normalizeEntityName(string $name): string
    {
        $s = strtolower(trim($name));
        $s = str_replace(["'", '`', '’'], '', $s);
        $s = preg_replace('/[^a-z0-9]+/', ' ', $s) ?? $s;
        $s = trim($s);

        // Hilangkan awalan umum perpustakaan
        $s = preg_replace('/^(perpustakaan|perpus|taman bacaan masyarakat|taman baca masyarakat|taman bacaan|taman baca|tbm)\s+/i', '', $s) ?? $s;
        $s = preg_replace('/\s+(kabupaten|kab)\s+magelang$/i', '', $s) ?? $s;
        $s = preg_replace('/\s+(kecamatan|kec)\s+[a-z]+$/i', '', $s) ?? $s;

        // Standarisasi singkatan sekolah/madrasah yang sering berbeda penulisan
        $replacements = [
            '/\bsd\s+negeri\b/' => 'sdn',
            '/\bsdn\s+0+(\d+)\b/' => 'sdn $1',
            '/\bsd\s+n\s+/' => 'sdn ',
            '/\bsmp\s+negeri\b/' => 'smpn',
            '/\bsmp\s+n\s+/' => 'smpn ',
            '/\bsma\s+negeri\b/' => 'sman',
            '/\bsma\s+n\s+/' => 'sman ',
            '/\bsmk\s+negeri\b/' => 'smkn',
            '/\bsmk\s+n\s+/' => 'smkn ',
            '/\bmts\s+negeri\b/' => 'mtsn',
            '/\bma\s+negeri\b/' => 'man',
            '/\bmi\s+negeri\b/' => 'min',
            '/\bmuhammadiyah\b/' => 'muh',
            '/\bmaarif\b/' => 'maarif',
            '/\bdesa\b/' => '',
            '/\bkelurahan\b/' => '',
        ];

        foreach ($replacements as $pattern => $replacement) {
            $s = preg_replace($pattern, $replacement, $s) ?? $s;
        }

        $s = preg_replace('/\s+/', ' ', trim($s)) ?? '';

        return $s;
    }

    private function normalizeAlamatForDedup(string $alamat, string $kecKey, string $desaKey): ?string
    {
        $s = strtolower(trim($alamat));
        if ($s === '' || $s === '-' || $s === '0') {
            return null;
        }

        $s = preg_replace('/\b(jl\.?|jln\.?)\b/', 'jalan', $s) ?? $s;
        $s = preg_replace('/\b(dsn\.?)\b/', 'dusun', $s) ?? $s;
        $s = preg_replace('/\b(ds\.?)\b/', 'desa', $s) ?? $s;
        $s = preg_replace('/\b(kec\.?)\b/', 'kecamatan', $s) ?? $s;
        $s = preg_replace('/\b(kab\.?)\b/', 'kabupaten', $s) ?? $s;
        $s = preg_replace('/\bno\.?\s*/', 'no ', $s) ?? $s;
        $s = preg_replace('/[^a-z0-9]+/', ' ', $s) ?? $s;
        $s = trim(preg_replace('/\s+/', ' ', $s) ?? '');

        if (strlen($s) < 14) {
            return null;
        }

        // Hindari menggabungkan alamat generik yang hanya berisi nama desa/kecamatan/kabupaten
        $stripped = preg_replace('/\b(desa|kelurahan|kecamatan|kabupaten|magelang|jawa|tengah|indonesia|rt|rw|0+|\d{5})\b/', '', $s) ?? $s;
        if ($kecKey !== '') {
            $stripped = str_replace($kecKey, '', $stripped);
        }
        if ($desaKey !== '') {
            $stripped = str_replace($desaKey, '', $stripped);
        }
        $stripped = trim(preg_replace('/\s+/', ' ', $stripped) ?? '');

        if (strlen($stripped) < 6) {
            return null;
        }

        return $s;
    }

    private function disambiguateLibraryName(?string $rawNama, ?string $lembagaInduk): ?string
    {
        if ($rawNama === null || $rawNama === '') {
            return $lembagaInduk;
        }

        if ($lembagaInduk === null || $lembagaInduk === '') {
            return mb_substr($rawNama, 0, 200);
        }

        if (! $this->isGenericName($rawNama)) {
            return mb_substr($rawNama, 0, 200);
        }

        $lowerNama = strtolower($rawNama);
        $lowerLembaga = strtolower($lembagaInduk);

        if (str_contains($lowerNama, $lowerLembaga)) {
            return mb_substr($rawNama, 0, 200);
        }

        return mb_substr(trim("{$rawNama} - {$lembagaInduk}"), 0, 200);
    }

    private function isGenericName(string $name): bool
    {
        $s = strtolower(trim($name));
        $s = str_replace(["'", '`', '’', '-'], ' ', $s);
        $s = preg_replace('/[^a-z0-9]+/', ' ', $s) ?? $s;
        $s = trim(preg_replace('/^(perpustakaan|perpus|taman bacaan masyarakat|taman baca|tbm)\s+/i', '', $s) ?? $s);
        $s = trim(preg_replace('/^(desa|kelurahan)\s+/i', '', $s) ?? $s);

        return in_array($s, self::GENERIC_LIBRARY_NAMES, true) || strlen($s) <= 5;
    }

    /**
     * @param  array<string, string>  $kecamatanMap
     */
    private function resolveKecamatan(
        string $rawKecamatan,
        string $alamat,
        string $lembagaInduk,
        string $nama,
        string $officialNpp,
        string $kabKode,
        array $kecamatanMap,
    ): ?string {
        // 1. Dari kolom Kecamatan
        $clean = trim(preg_replace('/^(kec\.?|kecamatan)\s+/i', '', trim($rawKecamatan)) ?? $rawKecamatan);
        if ($clean !== '' && isset($kecamatanMap[strtolower($clean)])) {
            return $kecamatanMap[strtolower($clean)];
        }

        // 2. Dari teks Alamat, Lembaga Induk, atau Nama (prioritaskan nama kecamatan terpanjang)
        $haystack = strtolower(implode(' ', [$alamat, $lembagaInduk, $nama]));
        if (trim($haystack) !== '') {
            $sortedNames = array_values($kecamatanMap);
            usort($sortedNames, fn (string $a, string $b): int => strlen($b) <=> strlen($a));

            foreach ($sortedNames as $kecNama) {
                if (preg_match('/\b'.preg_quote(strtolower($kecNama), '/').'\b/', $haystack)) {
                    return $kecNama;
                }
            }
        }

        // 3. Otoritatif dari digit 5-6 kode NPP 3308XX
        if (strlen($officialNpp) >= 6 && str_starts_with($officialNpp, $kabKode)) {
            $kodeKec = substr($officialNpp, 4, 2);
            if (isset(self::KECAMATAN_CODE_MAP[$kodeKec])) {
                return self::KECAMATAN_CODE_MAP[$kodeKec];
            }
        }

        return null;
    }

    private function cleanSubjenis(?string $raw): ?string
    {
        $cleaned = $this->cleanText($raw, 120);
        if ($cleaned === null) {
            return null;
        }

        $upper = mb_strtoupper(trim($cleaned), 'UTF-8');
        if (in_array($upper, ['SUB JENIS PERPUSTAKAAN', 'SUBJENIS', 'SUB JENIS', 'JENIS', '-', '0', 'NULL', 'N/A'], true)) {
            return null;
        }

        return Uppercase::nullableText($cleaned);
    }

    private function resolveSubjenisGroup(string $rawSubjenis, string $rawJenis, string $nama, string $lembagaInduk): string
    {
        $sub = strtoupper(trim($rawSubjenis));
        $jen = strtoupper(trim($rawJenis));
        $text = strtolower("{$nama} {$lembagaInduk}");

        if (in_array($sub, ['SD', 'SDLB', 'MI'], true)) {
            return 'sd_mi';
        }
        if (in_array($sub, ['SMP', 'MTS'], true)) {
            return 'smp_mts';
        }
        if (in_array($sub, ['SMA', 'MA'], true)) {
            return 'sma_ma';
        }
        if ($sub === 'SMK') {
            return 'smk';
        }
        if (in_array($sub, ['POLITEKNIK', 'SEKOLAH TINGGI', 'UNIVERSITAS', 'INSTITUT', 'AKADEMI'], true) || str_contains($jen, 'PERGURUAN')) {
            return 'pt';
        }
        if (in_array($sub, ['RUMAH IBADAH', 'INSTANSI DAERAH', 'KHUSUS LAINNYA'], true) || str_contains($jen, 'KHUSUS')) {
            return 'khusus';
        }
        if (str_contains($sub, 'TBM') || str_contains($sub, 'KOMUNITAS') || preg_match('/\b(tbm|taman baca|rumah literasi)\b/', $text)) {
            return 'tbm';
        }
        if (in_array($sub, ['KELURAHAN/DESA', 'KABUPATEN/KOTA'], true)) {
            return 'umum_desa';
        }

        // Fallback dari nama/lembaga induk (misal saat kolom Subjenis bernilai "Sub Jenis Perpustakaan" atau kosong)
        if (preg_match('/\b(smkn|smk)\b/', $text)) {
            return 'smk';
        }
        if (preg_match('/\b(sman|sma|man)\b/', $text) || preg_match('/\bMA\b/', "{$nama} {$lembagaInduk}")) {
            return 'sma_ma';
        }
        if (preg_match('/\b(smpn|smp|smpit|mtsn|mts)\b/', $text)) {
            return 'smp_mts';
        }
        if (preg_match('/\b(sdn|sd|sdit|sdk|sdlb|sdslb|min|mim|mis)\b/', $text) || preg_match('/\bMI\b/', "{$nama} {$lembagaInduk}")) {
            return 'sd_mi';
        }
        if (preg_match('/\b(perpus|perpustakaan)\s+desa\b/', $text)) {
            return 'umum_desa';
        }

        return 'umum';
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function generatePlaceholderNpp(array $record): string
    {
        $perpusnasId = $record['perpusnas_id'] ?? null;
        if (is_int($perpusnasId) && $perpusnasId > 0 && $perpusnasId <= 9999999999) {
            return sprintf('NONPP%010d', $perpusnasId);
        }

        $hash = strtoupper(substr(md5(implode('|', [
            strtolower((string) $record['nama']),
            strtolower((string) ($record['kecamatan'] ?? '')),
            strtolower((string) $record['alamat']),
        ])), 0, 10));

        return "NONPP{$hash}";
    }

    /**
     * Parse ekspor HTML-table (.xls) dari data.perpusnas.go.id.
     *
     * @return list<array<string, string>>
     */
    private function parseHtmlTable(string $htmlContent): array
    {
        $previous = libxml_use_internal_errors(true);

        try {
            $dom = new DOMDocument;
            $loaded = $dom->loadHTML('<?xml encoding="UTF-8">'.$htmlContent, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            if (! $loaded) {
                return [];
            }

            $tables = $dom->getElementsByTagName('table');
            if ($tables->length === 0) {
                return [];
            }

            $bestTable = null;
            $bestRowCount = 0;

            foreach ($tables as $table) {
                if (! $table instanceof DOMElement) {
                    continue;
                }

                $trCount = $table->getElementsByTagName('tr')->length;
                if ($trCount > $bestRowCount) {
                    $bestRowCount = $trCount;
                    $bestTable = $table;
                }
            }

            if (! $bestTable) {
                return [];
            }

            $trList = $bestTable->getElementsByTagName('tr');
            if ($trList->length < 2) {
                return [];
            }

            $headers = [];
            $headerRowIndex = 0;

            foreach ($trList as $index => $tr) {
                if (! $tr instanceof DOMElement) {
                    continue;
                }

                $cells = $this->extractTrCells($tr);
                if (count($cells) >= 2) {
                    $headers = $cells;
                    $headerRowIndex = $index;

                    break;
                }
            }

            if (count($headers) < 2) {
                return [];
            }

            $rows = [];
            foreach ($trList as $index => $tr) {
                if ($index <= $headerRowIndex || ! $tr instanceof DOMElement) {
                    continue;
                }

                $cells = $this->extractTrCells($tr);
                if ($cells === [] || count(array_filter($cells, fn (string $v): bool => $v !== '')) === 0) {
                    continue;
                }

                $assoc = [];
                foreach ($headers as $colIdx => $header) {
                    $assoc[$header] = $cells[$colIdx] ?? '';
                }
                $rows[] = $assoc;
            }

            return $rows;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    /**
     * @return list<string>
     */
    private function extractTrCells(DOMElement $tr): array
    {
        $cells = [];

        foreach ($tr->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->nodeName);
            if ($tag !== 'th' && $tag !== 'td') {
                continue;
            }

            $text = str_replace(["\xC2\xA0", '&nbsp;'], ' ', $child->textContent);
            $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
            $cells[] = trim($text);
        }

        return $cells;
    }

    /**
     * @return list<array<string, string>>
     */
    private function parseCsv(string $csvContent): array
    {
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $csvContent) ?? $csvContent;
        $lines = preg_split('/\r\n|\n|\r/', trim($content)) ?: [];

        if ($lines === []) {
            return [];
        }

        $firstLine = $lines[0];
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $headers = str_getcsv($firstLine, $delimiter);
        if (! is_array($headers) || count($headers) < 2) {
            return [];
        }

        $rows = [];
        for ($i = 1, $count = count($lines); $i < $count; $i++) {
            $line = trim($lines[$i]);
            if ($line === '') {
                continue;
            }

            $values = str_getcsv($line, $delimiter);
            if (! is_array($values)) {
                continue;
            }

            $assoc = [];
            foreach ($headers as $colIndex => $header) {
                $assoc[(string) $header] = isset($values[$colIndex]) ? (string) $values[$colIndex] : '';
            }
            $rows[] = $assoc;
        }

        return $rows;
    }

    /**
     * @param  array<mixed>  $decoded
     * @return list<array<string, mixed>>
     */
    private function extractJsonRows(array $decoded): array
    {
        if (array_is_list($decoded)) {
            return $decoded;
        }

        foreach (['data', 'items', 'records', 'perpustakaans', 'results'] as $wrapper) {
            if (isset($decoded[$wrapper]) && is_array($decoded[$wrapper]) && array_is_list($decoded[$wrapper])) {
                return $decoded[$wrapper];
            }
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function normalizeRowKeys(array $row): array
    {
        $normalized = [];

        foreach ($row as $key => $value) {
            $cleanKey = strtolower(trim((string) $key));
            $cleanKey = preg_replace('/[^a-z0-9]+/', '_', $cleanKey) ?? $cleanKey;
            $cleanKey = trim($cleanKey, '_');
            $normalized[$cleanKey] = $value;
        }

        return $normalized;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $candidates
     */
    private function pickValue(array $row, array $candidates): mixed
    {
        foreach ($candidates as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== null && $row[$key] !== '') {
                return $row[$key];
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private function buildJenisLookupMap(): array
    {
        $map = [];

        foreach ($this->jenisCache->getAllOptions() as $opt) {
            $map[strtolower($opt['value'])] = $opt['value'];
            $map[strtolower($opt['label'])] = $opt['value'];
        }

        return $map;
    }

    /**
     * @param  array<string, string>  $jenisMap
     */
    private function resolveJenisCode(string $rawJenis, array $jenisMap): ?string
    {
        $clean = strtolower(trim($rawJenis));
        if ($clean === '') {
            return null;
        }

        if (isset($jenisMap[$clean])) {
            return $jenisMap[$clean];
        }

        return match (true) {
            str_contains($clean, 'perguruan'), str_contains($clean, 'universitas'), str_contains($clean, 'institut'), str_contains($clean, 'politeknik'), str_contains($clean, 'akademi'), str_contains($clean, 'sekolah tinggi') => JenisPerpustakaan::PerguruanTinggi->value,
            str_contains($clean, 'sekolah'), str_contains($clean, 'madrasah'), str_contains($clean, 'sd'), str_contains($clean, 'smp'), str_contains($clean, 'sma'), str_contains($clean, 'smk'), str_contains($clean, 'mts'), str_contains($clean, 'ma ') => JenisPerpustakaan::Sekolah->value,
            str_contains($clean, 'khusus'), str_contains($clean, 'instansi'), str_contains($clean, 'pesantren'), str_contains($clean, 'rumah ibadah') => JenisPerpustakaan::Khusus->value,
            str_contains($clean, 'umum'), str_contains($clean, 'desa'), str_contains($clean, 'kelurahan'), str_contains($clean, 'tbm'), str_contains($clean, 'taman baca'), str_contains($clean, 'komunitas'), str_contains($clean, 'kabupaten') => JenisPerpustakaan::Umum->value,
            default => null,
        };
    }

    private function resolveAkreditasi(string $raw): ?StatusAkreditasi
    {
        $clean = strtoupper(trim($raw));
        if ($clean === '' || $clean === 'SUDAH') {
            return null;
        }

        return match (true) {
            $clean === 'A', str_contains($clean, 'AKREDITASI A') => StatusAkreditasi::A,
            $clean === 'B', str_contains($clean, 'AKREDITASI B') => StatusAkreditasi::B,
            $clean === 'C', str_contains($clean, 'AKREDITASI C') => StatusAkreditasi::C,
            str_contains($clean, 'BELUM'), $clean === '-' => StatusAkreditasi::Belum,
            default => null,
        };
    }

    /**
     * @param  array<string, list<array{id: int, kode: string, nama: string, tipe: string}>>  $desasByKecamatan
     */
    private function matchDesa(?string $kecamatan, string $rawDesa, array $desasByKecamatan): ?string
    {
        if ($rawDesa === '') {
            return null;
        }

        $lower = strtolower(trim($rawDesa));
        if (isset(self::DESA_ALIASES[$lower])) {
            $rawDesa = self::DESA_ALIASES[$lower];
            $lower = strtolower($rawDesa);
        }

        $compact = preg_replace('/[\s\-]+/', '', $lower) ?? $lower;

        if ($kecamatan !== null) {
            $matchedKey = null;
            foreach (array_keys($desasByKecamatan) as $key) {
                if (strtolower($key) === strtolower($kecamatan)) {
                    $matchedKey = $key;
                    break;
                }
            }

            if ($matchedKey !== null) {
                foreach ($desasByKecamatan[$matchedKey] as $desa) {
                    $desaLower = strtolower($desa['nama']);
                    $desaCompact = preg_replace('/[\s\-]+/', '', $desaLower) ?? $desaLower;
                    if ($desaLower === $lower || $desaCompact === $compact) {
                        return Uppercase::text($desa['nama']);
                    }
                }
            }
        }

        return null;
    }

    private function resolveDefaultOwner(?User $actor): User
    {
        return User::query()->where('email', 'mitra@sitemo.test')->first()
            ?? $actor
            ?? User::query()->firstOrFail();
    }

    private function cleanText(mixed $value, int $maxLength): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '' || in_array(strtolower($trimmed), ['0', '-', '--', 'n/a', 'na', 'null', 'tidak ada'], true)) {
            return null;
        }

        return mb_substr($trimmed, 0, $maxLength);
    }

    private function cleanKodePos(mixed $value): ?string
    {
        $text = $this->cleanText($value, 20);
        if ($text === null) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $text) ?? '';
        if ($digits === '' || strlen($digits) < 4) {
            return null;
        }

        return substr($digits, 0, 10);
    }

    private function cleanNpsn(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '' || preg_match('/^\d+(\.\d+)?E[+-]?\d+$/i', $trimmed)) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $trimmed) ?? '';
        if (strlen($digits) !== 8 || preg_match('/^0+$/', $digits)) {
            return null;
        }

        return $digits;
    }

    private function cleanTahunBerdiri(mixed $value): ?int
    {
        $year = $this->parseIntOrNull($value);
        if ($year === null || $year < 1800 || $year > 2100) {
            return null;
        }

        return $year;
    }

    private function cleanKontak(mixed $value): ?string
    {
        $text = $this->cleanText($value, 100);
        if ($text === null || preg_match('/^\d+(\.\d+)?E[+-]?\d+$/i', $text)) {
            return null;
        }

        return mb_substr($text, 0, 50);
    }

    private function cleanCoordinate(mixed $value, float $min, float $max): ?float
    {
        $num = $this->parseFloatOrNull($value);
        if ($num === null || $num == 0.0 || $num < $min || $num > $max) {
            return null;
        }

        return round($num, 7);
    }

    private function parseIntOrNull(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $raw = trim((string) $value);
        if ($raw === '' || preg_match('/^\d+(\.\d+)?E[+-]?\d+$/i', $raw)) {
            return null;
        }

        $digits = preg_replace('/[^\d-]/', '', $raw);
        if ($digits === null || $digits === '' || $digits === '-') {
            return null;
        }

        $int = (int) $digits;
        if ($int < 0) {
            return 0;
        }

        return min($int, 2147483647);
    }

    private function parseFloatOrNull(mixed $value): ?float
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return null;
        }

        $normalized = str_replace(',', '.', $trimmed);

        return is_numeric($normalized) ? (float) $normalized : null;
    }

    /**
     * @param  list<string>  $errors
     */
    private function pushError(array &$errors, string $message): void
    {
        if (count($errors) < 25) {
            $errors[] = $message;
        }
    }

    private function recordFailure(?User $actor, string $sumber, ?string $referensi, string $message): PerpusnasSyncLog
    {
        return PerpusnasSyncLog::create([
            'user_id' => $actor?->id,
            'sumber' => $sumber,
            'referensi' => $referensi,
            'status' => 'failed',
            'total_diproses' => 0,
            'total_dibuat' => 0,
            'total_diperbarui' => 0,
            'total_dilewati' => 0,
            'ringkasan' => $message,
            'detail_errors' => [$message],
        ]);
    }
}
