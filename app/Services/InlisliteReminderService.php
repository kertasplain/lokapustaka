<?php

namespace App\Services;

use App\Models\InlisliteReminderLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;

class InlisliteReminderService
{
    public const MEMBER_SEND_DELAY_SECONDS = 10;

    public function __construct(
        private readonly InlisliteSettingService $settings,
        private readonly InlisliteSshClient $sshClient,
        private readonly GowaNotificationService $gowaNotifier,
        private readonly GowaSettingService $gowaSettings,
        private readonly SiteSettingCacheService $siteSettings,
        private readonly InvalidWhatsappMemberService $invalidWhatsappService,
    ) {}

    /**
     * @param  array<string, mixed>  $config
     */
    public function buildMysqlCommand(array $config, string $sql): string
    {
        $binary = trim((string) ($config['mysql_binary'] ?? 'mysql'));
        if (preg_match('/^[A-Za-z0-9_\/\.\-]+$/', $binary) !== 1) {
            $binary = 'mysql';
        }

        $dbHost = (string) ($config['db_host'] ?? '127.0.0.1');
        $dbPort = (int) ($config['db_port'] ?? 3306);
        $dbUser = (string) ($config['db_username'] ?? 'root');
        $dbPassword = (string) ($config['db_password'] ?? '');
        $dbName = (string) ($config['db_database'] ?? 'inlislite_v3');

        $parts = [];
        if ($dbPassword !== '') {
            $parts[] = 'MYSQL_PWD='.escapeshellarg($dbPassword);
        }

        $parts[] = $binary;
        $parts[] = '--batch';
        $parts[] = '--raw';
        $parts[] = '--skip-column-names';
        $parts[] = '--default-character-set=utf8mb4';
        $parts[] = '-h '.escapeshellarg($dbHost);
        $parts[] = '-P '.escapeshellarg((string) $dbPort);
        $parts[] = '-u '.escapeshellarg($dbUser);
        $parts[] = escapeshellarg($dbName);
        $parts[] = '-e '.escapeshellarg($sql);

        return implode(' ', $parts);
    }

    /**
     * @return array{ok: bool, database: string, active_loans: int, message: string}
     */
    public function testConnection(): array
    {
        $config = $this->settings->config();

        if (! $config['is_configured']) {
            return [
                'ok' => false,
                'database' => '',
                'active_loans' => 0,
                'message' => 'Konfigurasi koneksi server INLISLite belum lengkap. Periksa file .env server terlebih dahulu.',
            ];
        }

        $sql = "SELECT DATABASE(), COUNT(*) FROM collectionloanitems WHERE LoanStatus = 'Loan' AND ActualReturn IS NULL";
        $command = $this->buildMysqlCommand($config, $sql);
        $result = $this->sshClient->execute($config, $command, 15);

        if (! $result['ok']) {
            return [
                'ok' => false,
                'database' => '',
                'active_loans' => 0,
                'message' => $result['error'] ?? 'Gagal terhubung ke database INLISLite melalui SSH.',
            ];
        }

        $lines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $result['stdout']) ?: [])));
        $lastLine = end($lines) ?: '';
        $cols = explode("\t", $lastLine);
        $database = trim((string) ($cols[0] ?? $config['db_database']));
        $activeLoans = isset($cols[1]) ? (int) $cols[1] : 0;

        return [
            'ok' => true,
            'database' => $database,
            'active_loans' => $activeLoans,
            'message' => 'Koneksi ke server INLISLite berhasil! Saat ini terdapat '.number_format($activeLoans, 0, ',', '.').' eksemplar buku yang sedang dipinjam.',
        ];
    }

    /**
     * @return array{
     *     ok: bool,
     *     due_date: string,
     *     items: list<array<string, mixed>>,
     *     total_members: int,
     *     total_books: int,
     *     message: string
     * }
     */
    public function fetchDueLoans(?Carbon $targetDate = null): array
    {
        $config = $this->settings->config();
        $dueDate = ($targetDate ?? now('Asia/Jakarta')->addDays($config['days_before']))->format('Y-m-d');

        if (! $config['is_configured']) {
            return [
                'ok' => false,
                'due_date' => $dueDate,
                'items' => [],
                'total_members' => 0,
                'total_books' => 0,
                'message' => 'Pengaturan SSH dan database INLISLite v3.3 belum lengkap.',
            ];
        }

        $sql = implode(' ', [
            'SELECT',
            'cli.ID,',
            "COALESCE(m.MemberNo, ''),",
            "COALESCE(REPLACE(REPLACE(TRIM(m.Fullname), '\\t', ' '), '\\n', ' '), ''),",
            "COALESCE(NULLIF(TRIM(m.NoHp), ''), NULLIF(TRIM(m.Phone), ''), ''),",
            "COALESCE(REPLACE(REPLACE(TRIM(cat.Title), '\\t', ' '), '\\n', ' '), ''),",
            "COALESCE(col.NomorBarcode, ''),",
            'DATE(cli.DueDate),',
            "COALESCE(DATE_FORMAT(cli.LoanDate, '%Y-%m-%d'), '')",
            'FROM collectionloanitems cli',
            'INNER JOIN collections col ON cli.Collection_id = col.ID',
            'INNER JOIN catalogs cat ON col.Catalog_id = cat.ID',
            'INNER JOIN members m ON cli.Member_id = m.ID',
            "WHERE cli.LoanStatus = 'Loan'",
            'AND cli.ActualReturn IS NULL',
            "AND DATE(cli.DueDate) = '{$dueDate}'",
            'ORDER BY m.Fullname ASC, cli.ID ASC',
        ]);

        $command = $this->buildMysqlCommand($config, $sql);
        $result = $this->sshClient->execute($config, $command, 20);

        if (! $result['ok']) {
            return [
                'ok' => false,
                'due_date' => $dueDate,
                'items' => [],
                'total_members' => 0,
                'total_books' => 0,
                'message' => $result['error'] ?? 'Gagal membaca data peminjaman dari INLISLite.',
            ];
        }

        $grouped = [];
        $totalBooks = 0;
        $lines = preg_split('/\r?\n/', trim($result['stdout'])) ?: [];

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }

            $cols = explode("\t", $line);
            if (count($cols) < 5) {
                continue;
            }

            $loanItemId = trim((string) ($cols[0] ?? ''));
            $memberNo = trim((string) ($cols[1] ?? '')) ?: 'TANPA-NO';
            $memberName = trim((string) ($cols[2] ?? '')) ?: 'Anggota';
            $rawPhone = trim((string) ($cols[3] ?? ''));
            $bookTitle = trim((string) ($cols[4] ?? '')) ?: '(Tanpa Judul)';
            $barcode = trim((string) ($cols[5] ?? ''));
            $rowDueDate = trim((string) ($cols[6] ?? $dueDate)) ?: $dueDate;
            $rawLoanDate = trim((string) ($cols[7] ?? ''));
            $rowLoanDate = ($rawLoanDate !== '' && strtoupper($rawLoanDate) !== 'NULL' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawLoanDate) === 1)
                ? $rawLoanDate
                : '';
            $formattedLoanDate = $rowLoanDate !== ''
                ? Carbon::createFromFormat('Y-m-d', $rowLoanDate)->format('d/m/Y')
                : '';

            $key = $memberNo.'|'.$rowDueDate;
            if (! isset($grouped[$key])) {
                $normalizedPhone = $this->gowaNotifier->normalizeRecipient($rawPhone);
                $grouped[$key] = [
                    'member_no' => $memberNo,
                    'member_name' => $memberName,
                    'raw_phone' => $rawPhone,
                    'normalized_phone' => $normalizedPhone ?? '',
                    'has_valid_phone' => $normalizedPhone !== null,
                    'due_date' => $rowDueDate,
                    'loan_date' => '',
                    'loan_date_formatted' => '',
                    'loan_dates' => [],
                    'loan_item_ids' => [],
                    'books' => [],
                    'already_sent' => false,
                ];
            }

            if ($loanItemId !== '') {
                $grouped[$key]['loan_item_ids'][] = $loanItemId;
            }

            if ($rowLoanDate !== '' && ! in_array($rowLoanDate, $grouped[$key]['loan_dates'], true)) {
                $grouped[$key]['loan_dates'][] = $rowLoanDate;
            }

            $grouped[$key]['books'][] = [
                'title' => $bookTitle,
                'barcode' => $barcode,
                'loan_date' => $rowLoanDate,
                'loan_date_formatted' => $formattedLoanDate,
            ];
            $totalBooks++;
        }

        if ($grouped !== []) {
            $sentMemberNos = InlisliteReminderLog::query()
                ->whereDate('due_date', $dueDate)
                ->where('status', InlisliteReminderLog::STATUS_SENT)
                ->pluck('member_no')
                ->all();

            foreach ($grouped as &$item) {
                sort($item['loan_dates']);
                $formattedDates = array_map(
                    fn (string $d): string => Carbon::createFromFormat('Y-m-d', $d)->format('d/m/Y'),
                    $item['loan_dates'],
                );
                $item['loan_date'] = $item['loan_dates'][0] ?? '';
                $item['loan_date_formatted'] = implode(', ', $formattedDates);
                $item['already_sent'] = in_array($item['member_no'], $sentMemberNos, true);
                $item['books_count'] = count($item['books']);
            }
            unset($item);
        }

        $items = array_values($grouped);

        return [
            'ok' => true,
            'due_date' => $dueDate,
            'items' => $items,
            'total_members' => count($items),
            'total_books' => $totalBooks,
            'message' => count($items) > 0
                ? 'Ditemukan '.count($items).' anggota dengan '.$totalBooks.' buku jatuh tempo pada '.$dueDate.'.'
                : 'Tidak ada peminjaman buku yang jatuh tempo pada '.$dueDate.'.',
        ];
    }

    /**
     * @param  array<string, mixed>  $group
     */
    public function formatReminderMessage(array $group, string $dueDate): string
    {
        $config = $this->settings->config();
        $site = $this->siteSettings->all();

        $bookLines = [];
        foreach (($group['books'] ?? []) as $index => $book) {
            $num = $index + 1;
            $title = (string) ($book['title'] ?? '-');
            $barcode = trim((string) ($book['barcode'] ?? ''));
            $loanDateFormatted = trim((string) ($book['loan_date_formatted'] ?? ''));
            $meta = [];
            if ($barcode !== '') {
                $meta[] = "Barcode: {$barcode}";
            }
            if ($loanDateFormatted !== '') {
                $meta[] = "Tgl Pinjam: {$loanDateFormatted}";
            }
            $bookLines[] = $meta !== []
                ? "{$num}. {$title} (".implode(', ', $meta).')'
                : "{$num}. {$title}";
        }

        $dueCarbon = Carbon::createFromFormat('Y-m-d', $dueDate, 'Asia/Jakarta')->startOfDay();
        $todayCarbon = now('Asia/Jakarta')->startOfDay();
        $diffDays = (int) $todayCarbon->diffInDays($dueCarbon, false);

        $sisaHari = match (true) {
            $diffDays === 0 => 'hari ini',
            $diffDays === 1 => 'besok',
            $diffDays === 2 => 'lusa',
            $diffDays > 2 => "{$diffDays} hari lagi",
            default => abs($diffDays).' hari yang lalu',
        };

        $hour = (int) now('Asia/Jakarta')->format('G');
        $salamWaktu = match (true) {
            $hour >= 4 && $hour <= 10 => 'Selamat pagi',
            $hour >= 11 && $hour <= 14 => 'Selamat siang',
            $hour >= 15 && $hour <= 17 => 'Selamat sore',
            default => 'Selamat malam',
        };

        $formattedDueDate = $dueCarbon->format('d/m/Y');
        $hariJatuhTempo = $dueCarbon->copy()->locale('id')->translatedFormat('l, j F Y');
        $formattedLoanDate = trim((string) ($group['loan_date_formatted'] ?? '')) ?: '-';

        return strtr($config['message_template'], [
            '{nama_instansi}' => (string) ($site['instansi_nama'] ?? 'DISPUSPA KABUPATEN MAGELANG'),
            '{salam_waktu}' => $salamWaktu,
            '{nama_anggota}' => (string) ($group['member_name'] ?? '-'),
            '{nomor_anggota}' => (string) ($group['member_no'] ?? '-'),
            '{tanggal_pinjam}' => $formattedLoanDate,
            '{tanggal_jatuh_tempo}' => $formattedDueDate,
            '{hari_jatuh_tempo}' => $hariJatuhTempo,
            '{sisa_hari}' => $sisaHari,
            '{jumlah_buku}' => (string) count($group['books'] ?? []),
            '{daftar_buku}' => implode("\n", $bookLines),
            '{alamat_perpustakaan}' => (string) ($site['kontak_alamat'] ?? '-'),
            '{telepon_perpustakaan}' => (string) ($site['kontak_telepon'] ?? '-'),
            '{email_perpustakaan}' => (string) ($site['kontak_email'] ?? '-'),
            '{website}' => rtrim((string) config('app.url', ''), '/'),
        ]);
    }

    /**
     * @return array{ok: bool, due_date: string, total_members: int, sent: int, skipped: int, failed: int, message: string}
     */
    public function sendDueReminders(?User $triggeredBy = null, ?Carbon $targetDate = null, bool $force = false): array
    {
        $gowaConfig = $this->gowaSettings->config();
        $dueDate = ($targetDate ?? now('Asia/Jakarta')->addDays($this->settings->config()['days_before']))->format('Y-m-d');

        if ($gowaConfig['base_url'] === '') {
            return [
                'ok' => false,
                'due_date' => $dueDate,
                'total_members' => 0,
                'sent' => 0,
                'skipped' => 0,
                'failed' => 0,
                'message' => 'Server GOWA belum dikonfigurasi. Atur Base URL di menu Notifikasi WhatsApp (GOWA) terlebih dahulu.',
            ];
        }

        $fetch = $this->fetchDueLoans($targetDate);
        if (! $fetch['ok']) {
            return [
                'ok' => false,
                'due_date' => $fetch['due_date'],
                'total_members' => 0,
                'sent' => 0,
                'skipped' => 0,
                'failed' => 0,
                'message' => $fetch['message'],
            ];
        }

        @set_time_limit(0);

        $sent = 0;
        $skipped = 0;
        $failed = 0;
        $hasDispatched = false;

        foreach ($fetch['items'] as $group) {
            if (! $force && ! empty($group['already_sent'])) {
                $skipped++;

                continue;
            }

            $booksSummary = collect($group['books'])
                ->map(function (array $b): string {
                    $meta = [];
                    if (! empty($b['barcode'])) {
                        $meta[] = $b['barcode'];
                    }
                    if (! empty($b['loan_date_formatted'])) {
                        $meta[] = 'Pinjam: '.$b['loan_date_formatted'];
                    }

                    return $meta !== [] ? "{$b['title']} (".implode(', ', $meta).')' : $b['title'];
                })
                ->implode('; ');
            $loanItemIds = implode(',', $group['loan_item_ids'] ?? []);

            if (empty($group['has_valid_phone'])) {
                InlisliteReminderLog::create([
                    'due_date' => $fetch['due_date'],
                    'member_no' => $group['member_no'],
                    'member_name' => $group['member_name'],
                    'phone' => $group['raw_phone'] ?: null,
                    'books_count' => count($group['books']),
                    'books_summary' => $booksSummary,
                    'loan_item_ids' => $loanItemIds ?: null,
                    'status' => InlisliteReminderLog::STATUS_FAILED,
                    'error_message' => 'Nomor WhatsApp anggota kosong atau tidak valid.',
                    'sent_at' => null,
                    'triggered_by' => $triggeredBy?->id,
                ]);
                $this->invalidWhatsappService->recordFailure(
                    $group['member_no'],
                    $group['member_name'],
                    $group['raw_phone'] ?: null,
                    'Nomor WhatsApp anggota kosong atau tidak valid.',
                    null,
                    $fetch['due_date'],
                    $booksSummary,
                );
                $failed++;

                continue;
            }

            if ($hasDispatched) {
                Sleep::for(self::MEMBER_SEND_DELAY_SECONDS)->seconds();
            }

            $message = $this->formatReminderMessage($group, $fetch['due_date']);
            $sendResult = $this->gowaNotifier->sendMessage($group['normalized_phone'], $message);
            $hasDispatched = true;

            if ($sendResult['ok']) {
                InlisliteReminderLog::create([
                    'due_date' => $fetch['due_date'],
                    'member_no' => $group['member_no'],
                    'member_name' => $group['member_name'],
                    'phone' => $group['normalized_phone'],
                    'books_count' => count($group['books']),
                    'books_summary' => $booksSummary,
                    'loan_item_ids' => $loanItemIds ?: null,
                    'status' => InlisliteReminderLog::STATUS_SENT,
                    'error_message' => null,
                    'sent_at' => now(),
                    'triggered_by' => $triggeredBy?->id,
                ]);
                $this->invalidWhatsappService->autoResolveOnSuccess($group['member_no']);
                $sent++;
            } else {
                Log::warning('Gagal mengirim reminder INLISLite ke anggota.', [
                    'due_date' => $fetch['due_date'],
                    'member_no' => $group['member_no'],
                    'phone' => $group['normalized_phone'],
                    'error' => $sendResult['error'],
                ]);

                InlisliteReminderLog::create([
                    'due_date' => $fetch['due_date'],
                    'member_no' => $group['member_no'],
                    'member_name' => $group['member_name'],
                    'phone' => $group['normalized_phone'],
                    'books_count' => count($group['books']),
                    'books_summary' => $booksSummary,
                    'loan_item_ids' => $loanItemIds ?: null,
                    'status' => InlisliteReminderLog::STATUS_FAILED,
                    'error_message' => $sendResult['error'] ?? 'Gagal mengirim pesan WhatsApp melalui GOWA.',
                    'sent_at' => null,
                    'triggered_by' => $triggeredBy?->id,
                ]);
                $this->invalidWhatsappService->recordFailure(
                    $group['member_no'],
                    $group['member_name'],
                    $group['normalized_phone'],
                    $sendResult['error'],
                    $sendResult['status'],
                    $fetch['due_date'],
                    $booksSummary,
                );
                $failed++;
            }
        }

        return [
            'ok' => true,
            'due_date' => $fetch['due_date'],
            'total_members' => $fetch['total_members'],
            'sent' => $sent,
            'skipped' => $skipped,
            'failed' => $failed,
            'message' => "Proses reminder jatuh tempo {$fetch['due_date']} selesai. Terkirim: {$sent}, Dilewati (sudah terkirim): {$skipped}, Gagal: {$failed}.",
        ];
    }
}
