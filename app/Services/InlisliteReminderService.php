<?php

namespace App\Services;

use App\Models\GowaNotificationLog;
use App\Models\InlisliteInvalidWhatsappMember;
use App\Models\InlisliteReminderLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Sleep;

class InlisliteReminderService
{
    public const MEMBER_SEND_DELAY_SECONDS = 10;

    public const CIRCULATION_MEMBER_SEND_DELAY_SECONDS = 20;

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
        if (preg_match('/^[A-Za-z0-9_\/][A-Za-z0-9_\/\.\-]*$/', $binary) !== 1) {
            $binary = 'mysql';
        }

        $dbHost = (string) ($config['db_host'] ?? '127.0.0.1');
        $dbPort = max(1, min(65535, (int) ($config['db_port'] ?? 3306)));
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
            $memberNos = array_values(array_unique(array_column($grouped, 'member_no')));
            $knownInvalidMap = $this->loadKnownNotOnWhatsappPhones($memberNos);

            $attemptedLogs = InlisliteReminderLog::query()
                ->where('notification_type', InlisliteReminderLog::TYPE_DUE_REMINDER)
                ->whereDate('due_date', $dueDate)
                ->whereIn('status', [
                    InlisliteReminderLog::STATUS_SENT,
                    InlisliteReminderLog::STATUS_FAILED,
                ])
                ->get(['member_no', 'status']);

            $sentMemberNos = [];
            $failedMemberNos = [];
            foreach ($attemptedLogs as $log) {
                $mNo = (string) $log->member_no;
                if ($log->status === InlisliteReminderLog::STATUS_SENT) {
                    $sentMemberNos[$mNo] = true;
                } elseif ($log->status === InlisliteReminderLog::STATUS_FAILED) {
                    $failedMemberNos[$mNo] = true;
                }
            }

            foreach ($grouped as &$item) {
                sort($item['loan_dates']);
                $formattedDates = array_map(
                    fn (string $d): string => Carbon::createFromFormat('Y-m-d', $d)->format('d/m/Y'),
                    $item['loan_dates'],
                );
                $item['loan_date'] = $item['loan_dates'][0] ?? '';
                $item['loan_date_formatted'] = implode(', ', $formattedDates);
                $alreadySent = isset($sentMemberNos[$item['member_no']]);
                $alreadyFailed = ! $alreadySent && isset($failedMemberNos[$item['member_no']]);
                $item['already_sent'] = $alreadySent;
                $item['already_failed'] = $alreadyFailed;
                $item['already_attempted'] = $alreadySent || $alreadyFailed;
                $item['known_not_on_whatsapp'] = $item['has_valid_phone']
                    && isset($knownInvalidMap[$item['member_no']][$item['normalized_phone']]);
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
            if (! $force && (! empty($group['already_sent']) || ! empty($group['already_failed']) || ! empty($group['already_attempted']))) {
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
                    'notification_type' => InlisliteReminderLog::TYPE_DUE_REMINDER,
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

            if (! $force && ! empty($group['known_not_on_whatsapp'])) {
                InlisliteReminderLog::create([
                    'notification_type' => InlisliteReminderLog::TYPE_DUE_REMINDER,
                    'due_date' => $fetch['due_date'],
                    'member_no' => $group['member_no'],
                    'member_name' => $group['member_name'],
                    'phone' => $group['normalized_phone'],
                    'books_count' => count($group['books']),
                    'books_summary' => $booksSummary,
                    'loan_item_ids' => $loanItemIds ?: null,
                    'status' => InlisliteReminderLog::STATUS_FAILED,
                    'error_message' => 'Nomor sudah tercatat tidak ada di WhatsApp (dilewati otomatis demi keamanan akun WA).',
                    'sent_at' => null,
                    'triggered_by' => $triggeredBy?->id,
                ]);
                $failed++;

                continue;
            }

            if ($hasDispatched) {
                Sleep::for(self::MEMBER_SEND_DELAY_SECONDS)->seconds();
            }

            $message = $this->formatReminderMessage($group, $fetch['due_date']);
            $sendResult = $this->gowaNotifier->sendMessage($group['normalized_phone'], $message, [
                'notification_type' => GowaNotificationLog::TYPE_DUE_REMINDER,
                'recipient_name' => $group['member_name'].' ('.$group['member_no'].')',
                'triggered_by' => $triggeredBy?->id,
                'trigger_source' => $triggeredBy
                    ? GowaNotificationLog::SOURCE_MANUAL
                    : GowaNotificationLog::SOURCE_SCHEDULED,
            ]);
            $hasDispatched = true;

            if ($sendResult['ok']) {
                InlisliteReminderLog::create([
                    'notification_type' => InlisliteReminderLog::TYPE_DUE_REMINDER,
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
                    'notification_type' => InlisliteReminderLog::TYPE_DUE_REMINDER,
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
            'message' => "Proses reminder jatuh tempo {$fetch['due_date']} selesai. Terkirim: {$sent}, Dilewati (sudah terkirim/gagal): {$skipped}, Gagal: {$failed}.",
        ];
    }

    /**
     * Membaca transaksi peminjaman ('loan') atau pengembalian ('return') buku harian dari INLISLite v3.3.
     *
     * @return array{
     *     ok: bool,
     *     type: string,
     *     event_date: string,
     *     items: list<array<string, mixed>>,
     *     total_members: int,
     *     total_books: int,
     *     message: string
     * }
     */
    public function fetchCirculationEvents(string $type, ?Carbon $targetDate = null): array
    {
        $type = $type === InlisliteReminderLog::TYPE_RETURN
            ? InlisliteReminderLog::TYPE_RETURN
            : InlisliteReminderLog::TYPE_LOAN;
        $label = $type === InlisliteReminderLog::TYPE_RETURN ? 'pengembalian' : 'peminjaman';

        $config = $this->settings->config();
        $eventDate = ($targetDate ?? now('Asia/Jakarta'))->format('Y-m-d');

        if (! $config['is_configured']) {
            return [
                'ok' => false,
                'type' => $type,
                'event_date' => $eventDate,
                'items' => [],
                'total_members' => 0,
                'total_books' => 0,
                'message' => 'Pengaturan SSH dan database INLISLite v3.3 belum lengkap.',
            ];
        }

        if ($type === InlisliteReminderLog::TYPE_LOAN) {
            $sql = implode(' ', [
                'SELECT',
                'cli.ID,',
                "COALESCE(m.MemberNo, ''),",
                "COALESCE(REPLACE(REPLACE(TRIM(m.Fullname), '\\t', ' '), '\\n', ' '), ''),",
                "COALESCE(NULLIF(TRIM(m.NoHp), ''), NULLIF(TRIM(m.Phone), ''), ''),",
                "COALESCE(REPLACE(REPLACE(TRIM(cat.Title), '\\t', ' '), '\\n', ' '), ''),",
                "COALESCE(col.NomorBarcode, ''),",
                "COALESCE(DATE_FORMAT(cli.LoanDate, '%Y-%m-%d'), ''),",
                "COALESCE(DATE_FORMAT(cli.DueDate, '%Y-%m-%d'), '')",
                'FROM collectionloanitems cli',
                'INNER JOIN collections col ON cli.Collection_id = col.ID',
                'INNER JOIN catalogs cat ON col.Catalog_id = cat.ID',
                'INNER JOIN members m ON cli.Member_id = m.ID',
                'WHERE cli.LoanDate IS NOT NULL',
                "AND DATE(cli.LoanDate) = '{$eventDate}'",
                "AND cli.LoanStatus = 'Loan'",
                'AND cli.ActualReturn IS NULL',
                'ORDER BY m.Fullname ASC, cli.ID ASC',
            ]);
        } else {
            $sql = implode(' ', [
                'SELECT',
                'cli.ID,',
                "COALESCE(m.MemberNo, ''),",
                "COALESCE(REPLACE(REPLACE(TRIM(m.Fullname), '\\t', ' '), '\\n', ' '), ''),",
                "COALESCE(NULLIF(TRIM(m.NoHp), ''), NULLIF(TRIM(m.Phone), ''), ''),",
                "COALESCE(REPLACE(REPLACE(TRIM(cat.Title), '\\t', ' '), '\\n', ' '), ''),",
                "COALESCE(col.NomorBarcode, ''),",
                "COALESCE(DATE_FORMAT(cli.ActualReturn, '%Y-%m-%d'), ''),",
                "COALESCE(DATE_FORMAT(cli.LoanDate, '%Y-%m-%d'), '')",
                'FROM collectionloanitems cli',
                'INNER JOIN collections col ON cli.Collection_id = col.ID',
                'INNER JOIN catalogs cat ON col.Catalog_id = cat.ID',
                'INNER JOIN members m ON cli.Member_id = m.ID',
                'WHERE cli.ActualReturn IS NOT NULL',
                "AND DATE(cli.ActualReturn) = '{$eventDate}'",
                'ORDER BY m.Fullname ASC, cli.ID ASC',
            ]);
        }

        $command = $this->buildMysqlCommand($config, $sql);
        $result = $this->sshClient->execute($config, $command, 20);

        if (! $result['ok']) {
            return [
                'ok' => false,
                'type' => $type,
                'event_date' => $eventDate,
                'items' => [],
                'total_members' => 0,
                'total_books' => 0,
                'message' => $result['error'] ?? "Gagal membaca data {$label} dari INLISLite.",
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
            $rawEventDate = trim((string) ($cols[6] ?? $eventDate));
            $rowEventDate = ($rawEventDate !== '' && strtoupper($rawEventDate) !== 'NULL' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawEventDate) === 1)
                ? $rawEventDate
                : $eventDate;
            $rawSecondaryDate = trim((string) ($cols[7] ?? ''));
            $secondaryDate = ($rawSecondaryDate !== '' && strtoupper($rawSecondaryDate) !== 'NULL' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawSecondaryDate) === 1)
                ? $rawSecondaryDate
                : '';
            $formattedSecondary = $secondaryDate !== ''
                ? Carbon::createFromFormat('Y-m-d', $secondaryDate)->format('d/m/Y')
                : '';

            $key = $memberNo.'|'.$rowEventDate;
            if (! isset($grouped[$key])) {
                $normalizedPhone = $this->gowaNotifier->normalizeRecipient($rawPhone);
                $grouped[$key] = [
                    'member_no' => $memberNo,
                    'member_name' => $memberName,
                    'raw_phone' => $rawPhone,
                    'normalized_phone' => $normalizedPhone ?? '',
                    'has_valid_phone' => $normalizedPhone !== null,
                    'event_date' => $rowEventDate,
                    'due_date' => $type === InlisliteReminderLog::TYPE_LOAN ? $secondaryDate : '',
                    'due_date_formatted' => $type === InlisliteReminderLog::TYPE_LOAN ? $formattedSecondary : '',
                    'due_dates' => [],
                    'loan_date' => $type === InlisliteReminderLog::TYPE_RETURN ? $secondaryDate : $rowEventDate,
                    'loan_date_formatted' => '',
                    'loan_dates' => [],
                    'loan_item_ids' => [],
                    'books' => [],
                    'already_sent' => false,
                ];
            }

            if ($type === InlisliteReminderLog::TYPE_LOAN && $secondaryDate !== '' && ! in_array($secondaryDate, $grouped[$key]['due_dates'], true)) {
                $grouped[$key]['due_dates'][] = $secondaryDate;
            }
            if ($type === InlisliteReminderLog::TYPE_RETURN && $secondaryDate !== '' && ! in_array($secondaryDate, $grouped[$key]['loan_dates'], true)) {
                $grouped[$key]['loan_dates'][] = $secondaryDate;
            }

            $grouped[$key]['loan_item_ids'][] = $loanItemId;
            $grouped[$key]['books'][] = [
                'loan_item_id' => $loanItemId,
                'title' => $bookTitle,
                'barcode' => $barcode,
                'due_date' => $type === InlisliteReminderLog::TYPE_LOAN ? $secondaryDate : '',
                'due_date_formatted' => $type === InlisliteReminderLog::TYPE_LOAN ? $formattedSecondary : '',
                'loan_date' => $type === InlisliteReminderLog::TYPE_RETURN ? $secondaryDate : $rowEventDate,
                'loan_date_formatted' => $type === InlisliteReminderLog::TYPE_RETURN
                    ? $formattedSecondary
                    : Carbon::createFromFormat('Y-m-d', $rowEventDate)->format('d/m/Y'),
            ];
            $totalBooks++;
        }

        if ($grouped !== []) {
            $memberNos = array_values(array_unique(array_column($grouped, 'member_no')));
            $knownInvalidMap = $this->loadKnownNotOnWhatsappPhones($memberNos);

            $attemptedLogs = InlisliteReminderLog::query()
                ->where('notification_type', $type)
                ->whereDate('due_date', $eventDate)
                ->whereIn('status', [
                    InlisliteReminderLog::STATUS_SENT,
                    InlisliteReminderLog::STATUS_FAILED,
                ])
                ->get(['member_no', 'loan_item_ids', 'status']);

            $sentItemIdsByMember = [];
            $failedItemIdsByMember = [];
            $failedAllByMember = [];
            foreach ($attemptedLogs as $log) {
                $memberKey = (string) $log->member_no;
                $ids = array_values(array_filter(array_map('trim', explode(',', (string) ($log->loan_item_ids ?? '')))));
                if ($log->status === InlisliteReminderLog::STATUS_SENT) {
                    if (! isset($sentItemIdsByMember[$memberKey])) {
                        $sentItemIdsByMember[$memberKey] = [];
                    }
                    foreach ($ids as $id) {
                        $sentItemIdsByMember[$memberKey][$id] = true;
                    }
                } elseif ($log->status === InlisliteReminderLog::STATUS_FAILED) {
                    if ($ids === []) {
                        $failedAllByMember[$memberKey] = true;
                    } else {
                        if (! isset($failedItemIdsByMember[$memberKey])) {
                            $failedItemIdsByMember[$memberKey] = [];
                        }
                        foreach ($ids as $id) {
                            $failedItemIdsByMember[$memberKey][$id] = true;
                        }
                    }
                }
            }

            foreach ($grouped as &$item) {
                $sentMap = $sentItemIdsByMember[$item['member_no']] ?? [];
                $failedMap = $failedItemIdsByMember[$item['member_no']] ?? [];
                $failedAll = ! empty($failedAllByMember[$item['member_no']]);
                $unsentBooks = [];
                $unsentIds = [];
                $allSent = $item['books'] !== [];

                foreach ($item['books'] as $book) {
                    $itemId = (string) ($book['loan_item_id'] ?? '');
                    $isSent = $itemId !== '' && isset($sentMap[$itemId]);
                    if (! $isSent) {
                        $allSent = false;
                    }
                    $isFailed = $failedAll || ($itemId !== '' && isset($failedMap[$itemId]));
                    if ($isSent || $isFailed) {
                        continue;
                    }
                    $unsentBooks[] = $book;
                    if ($itemId !== '') {
                        $unsentIds[] = $itemId;
                    }
                }

                $item['already_sent'] = $allSent;
                $item['already_failed'] = ! $allSent && $item['books'] !== [] && $unsentBooks === [];
                $item['already_attempted'] = $item['books'] !== [] && $unsentBooks === [];
                $item['known_not_on_whatsapp'] = $item['has_valid_phone']
                    && isset($knownInvalidMap[$item['member_no']][$item['normalized_phone']]);
                $item['unsent_books'] = $unsentBooks;
                $item['unsent_loan_item_ids'] = $unsentIds;
                $item['unsent_books_count'] = count($unsentBooks);

                sort($item['due_dates']);
                $item['due_date_formatted'] = implode(', ', array_map(
                    fn (string $d): string => Carbon::createFromFormat('Y-m-d', $d)->format('d/m/Y'),
                    $item['due_dates'],
                ));
                sort($item['loan_dates']);
                $item['loan_date_formatted'] = $type === InlisliteReminderLog::TYPE_RETURN
                    ? implode(', ', array_map(
                        fn (string $d): string => Carbon::createFromFormat('Y-m-d', $d)->format('d/m/Y'),
                        $item['loan_dates'],
                    ))
                    : Carbon::createFromFormat('Y-m-d', $item['event_date'])->format('d/m/Y');

                $item['books_count'] = count($item['books']);
            }
            unset($item);
        }

        $items = array_values($grouped);

        return [
            'ok' => true,
            'type' => $type,
            'event_date' => $eventDate,
            'items' => $items,
            'total_members' => count($items),
            'total_books' => $totalBooks,
            'message' => count($items) > 0
                ? 'Ditemukan '.count($items)." anggota dengan {$totalBooks} transaksi {$label} pada {$eventDate}."
                : "Tidak ada transaksi {$label} buku pada {$eventDate}.",
        ];
    }

    /**
     * @param  array<string, mixed>  $group
     */
    public function formatCirculationMessage(string $type, array $group, string $eventDate): string
    {
        $config = $this->settings->config();
        $site = $this->siteSettings->all();
        $template = $type === InlisliteReminderLog::TYPE_RETURN
            ? $config['return_notif_template']
            : $config['loan_notif_template'];

        $books = $group['books'] ?? [];
        $bookLines = [];
        foreach ($books as $index => $book) {
            $num = $index + 1;
            $title = (string) ($book['title'] ?? '-');
            $barcode = trim((string) ($book['barcode'] ?? ''));
            $meta = [];
            if ($barcode !== '') {
                $meta[] = "Barcode: {$barcode}";
            }
            if ($type === InlisliteReminderLog::TYPE_LOAN && ! empty($book['due_date_formatted'])) {
                $meta[] = "Jatuh Tempo: {$book['due_date_formatted']}";
            }
            if ($type === InlisliteReminderLog::TYPE_RETURN && ! empty($book['loan_date_formatted'])) {
                $meta[] = "Tgl Pinjam: {$book['loan_date_formatted']}";
            }
            $bookLines[] = $meta !== []
                ? "{$num}. {$title} (".implode(', ', $meta).')'
                : "{$num}. {$title}";
        }

        $eventCarbon = Carbon::createFromFormat('Y-m-d', $eventDate, 'Asia/Jakarta')->startOfDay();
        $hour = (int) now('Asia/Jakarta')->format('G');
        $salamWaktu = match (true) {
            $hour >= 4 && $hour <= 10 => 'Selamat pagi',
            $hour >= 11 && $hour <= 14 => 'Selamat siang',
            $hour >= 15 && $hour <= 17 => 'Selamat sore',
            default => 'Selamat malam',
        };

        $dueDateFormatted = trim((string) ($group['due_date_formatted'] ?? '')) ?: '-';
        $loanDateFormatted = trim((string) ($group['loan_date_formatted'] ?? '')) ?: $eventCarbon->format('d/m/Y');

        return strtr($template, [
            '{nama_instansi}' => (string) ($site['instansi_nama'] ?? 'DISPUSPA KABUPATEN MAGELANG'),
            '{salam_waktu}' => $salamWaktu,
            '{nama_anggota}' => (string) ($group['member_name'] ?? '-'),
            '{nomor_anggota}' => (string) ($group['member_no'] ?? '-'),
            '{tanggal_transaksi}' => $eventCarbon->format('d/m/Y'),
            '{hari_transaksi}' => $eventCarbon->copy()->locale('id')->translatedFormat('l, j F Y'),
            '{tanggal_jatuh_tempo}' => $dueDateFormatted,
            '{tanggal_pinjam}' => $loanDateFormatted,
            '{jumlah_buku}' => (string) count($books),
            '{daftar_buku}' => implode("\n", $bookLines),
            '{alamat_perpustakaan}' => (string) ($site['kontak_alamat'] ?? '-'),
            '{telepon_perpustakaan}' => (string) ($site['kontak_telepon'] ?? '-'),
            '{email_perpustakaan}' => (string) ($site['kontak_email'] ?? '-'),
            '{website}' => rtrim((string) config('app.url', ''), '/'),
        ]);
    }

    /**
     * @return array{ok: bool, type: string, event_date: string, total_members: int, sent: int, skipped: int, failed: int, message: string}
     */
    public function sendCirculationNotifications(
        string $type,
        ?User $triggeredBy = null,
        ?Carbon $targetDate = null,
        bool $force = false,
        bool $delayBeforeFirst = false,
    ): array {
        $type = $type === InlisliteReminderLog::TYPE_RETURN
            ? InlisliteReminderLog::TYPE_RETURN
            : InlisliteReminderLog::TYPE_LOAN;
        $label = $type === InlisliteReminderLog::TYPE_RETURN ? 'Buku Kembali' : 'Buku Terpinjam';

        $gowaConfig = $this->gowaSettings->config();
        $eventDate = ($targetDate ?? now('Asia/Jakarta'))->format('Y-m-d');

        if ($gowaConfig['base_url'] === '') {
            return [
                'ok' => false,
                'type' => $type,
                'event_date' => $eventDate,
                'total_members' => 0,
                'sent' => 0,
                'skipped' => 0,
                'failed' => 0,
                'message' => 'Server GOWA belum dikonfigurasi. Atur Base URL di menu Notifikasi WhatsApp (GOWA) terlebih dahulu.',
            ];
        }

        $fetch = $this->fetchCirculationEvents($type, $targetDate);
        if (! $fetch['ok']) {
            return [
                'ok' => false,
                'type' => $type,
                'event_date' => $fetch['event_date'],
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
        $hasDispatched = $delayBeforeFirst;

        foreach ($fetch['items'] as $group) {
            if (! $force && (! empty($group['already_sent']) || ! empty($group['already_failed']) || ! empty($group['already_attempted']))) {
                $skipped++;

                continue;
            }

            $targetBooks = $force ? ($group['books'] ?? []) : ($group['unsent_books'] ?? ($group['books'] ?? []));
            $targetItemIds = $force ? ($group['loan_item_ids'] ?? []) : ($group['unsent_loan_item_ids'] ?? ($group['loan_item_ids'] ?? []));

            if ($targetBooks === []) {
                $skipped++;

                continue;
            }

            $payloadGroup = $group;
            $payloadGroup['books'] = $targetBooks;
            $payloadGroup['loan_item_ids'] = $targetItemIds;

            $booksSummary = collect($targetBooks)
                ->map(function (array $b) use ($type): string {
                    $meta = [];
                    if (! empty($b['barcode'])) {
                        $meta[] = $b['barcode'];
                    }
                    if ($type === InlisliteReminderLog::TYPE_LOAN && ! empty($b['due_date_formatted'])) {
                        $meta[] = 'Tempo: '.$b['due_date_formatted'];
                    }
                    if ($type === InlisliteReminderLog::TYPE_RETURN && ! empty($b['loan_date_formatted'])) {
                        $meta[] = 'Pinjam: '.$b['loan_date_formatted'];
                    }

                    return $meta !== [] ? "{$b['title']} (".implode(', ', $meta).')' : $b['title'];
                })
                ->implode('; ');
            $loanItemIdsStr = implode(',', array_filter($targetItemIds));

            if (empty($group['has_valid_phone'])) {
                InlisliteReminderLog::create([
                    'notification_type' => $type,
                    'due_date' => $fetch['event_date'],
                    'member_no' => $group['member_no'],
                    'member_name' => $group['member_name'],
                    'phone' => $group['raw_phone'] ?: null,
                    'books_count' => count($targetBooks),
                    'books_summary' => $booksSummary,
                    'loan_item_ids' => $loanItemIdsStr ?: null,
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
                    $fetch['event_date'],
                    $booksSummary,
                );
                $failed++;

                continue;
            }

            if (! $force && ! empty($group['known_not_on_whatsapp'])) {
                InlisliteReminderLog::create([
                    'notification_type' => $type,
                    'due_date' => $fetch['event_date'],
                    'member_no' => $group['member_no'],
                    'member_name' => $group['member_name'],
                    'phone' => $group['normalized_phone'],
                    'books_count' => count($targetBooks),
                    'books_summary' => $booksSummary,
                    'loan_item_ids' => $loanItemIdsStr ?: null,
                    'status' => InlisliteReminderLog::STATUS_FAILED,
                    'error_message' => 'Nomor sudah tercatat tidak ada di WhatsApp (dilewati otomatis demi keamanan akun WA).',
                    'sent_at' => null,
                    'triggered_by' => $triggeredBy?->id,
                ]);
                $failed++;

                continue;
            }

            if ($hasDispatched) {
                Sleep::for(self::CIRCULATION_MEMBER_SEND_DELAY_SECONDS)->seconds();
            }

            $message = $this->formatCirculationMessage($type, $payloadGroup, $fetch['event_date']);
            $sendResult = $this->gowaNotifier->sendMessage($group['normalized_phone'], $message, [
                'notification_type' => $type === InlisliteReminderLog::TYPE_RETURN
                    ? GowaNotificationLog::TYPE_RETURN
                    : GowaNotificationLog::TYPE_LOAN,
                'recipient_name' => $group['member_name'].' ('.$group['member_no'].')',
                'triggered_by' => $triggeredBy?->id,
                'trigger_source' => $triggeredBy
                    ? GowaNotificationLog::SOURCE_MANUAL
                    : GowaNotificationLog::SOURCE_SCHEDULED,
            ]);
            $hasDispatched = true;

            if ($sendResult['ok']) {
                InlisliteReminderLog::create([
                    'notification_type' => $type,
                    'due_date' => $fetch['event_date'],
                    'member_no' => $group['member_no'],
                    'member_name' => $group['member_name'],
                    'phone' => $group['normalized_phone'],
                    'books_count' => count($targetBooks),
                    'books_summary' => $booksSummary,
                    'loan_item_ids' => $loanItemIdsStr ?: null,
                    'status' => InlisliteReminderLog::STATUS_SENT,
                    'error_message' => null,
                    'sent_at' => now(),
                    'triggered_by' => $triggeredBy?->id,
                ]);
                $this->invalidWhatsappService->autoResolveOnSuccess($group['member_no']);
                $sent++;
            } else {
                Log::warning("Gagal mengirim notifikasi {$label} INLISLite ke anggota.", [
                    'type' => $type,
                    'event_date' => $fetch['event_date'],
                    'member_no' => $group['member_no'],
                    'phone' => $group['normalized_phone'],
                    'error' => $sendResult['error'],
                ]);

                InlisliteReminderLog::create([
                    'notification_type' => $type,
                    'due_date' => $fetch['event_date'],
                    'member_no' => $group['member_no'],
                    'member_name' => $group['member_name'],
                    'phone' => $group['normalized_phone'],
                    'books_count' => count($targetBooks),
                    'books_summary' => $booksSummary,
                    'loan_item_ids' => $loanItemIdsStr ?: null,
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
                    $fetch['event_date'],
                    $booksSummary,
                );
                $failed++;
            }
        }

        return [
            'ok' => true,
            'type' => $type,
            'event_date' => $fetch['event_date'],
            'total_members' => $fetch['total_members'],
            'sent' => $sent,
            'skipped' => $skipped,
            'failed' => $failed,
            'message' => "Proses notifikasi {$label} {$fetch['event_date']} selesai. Terkirim: {$sent}, Dilewati (sudah terkirim/gagal): {$skipped}, Gagal: {$failed}.",
        ];
    }

    /**
     * @param  list<string>  $memberNos
     * @return array<string, array<string, bool>>
     */
    private function loadKnownNotOnWhatsappPhones(array $memberNos): array
    {
        if ($memberNos === [] || ! Schema::hasTable('inlislite_invalid_whatsapp_members')) {
            return [];
        }

        $rows = InlisliteInvalidWhatsappMember::query()
            ->where('status', InlisliteInvalidWhatsappMember::STATUS_PENDING)
            ->where('failure_type', InlisliteInvalidWhatsappMember::TYPE_NOT_ON_WHATSAPP)
            ->whereIn('member_no', $memberNos)
            ->get(['member_no', 'phone']);

        $map = [];
        foreach ($rows as $row) {
            $normalized = $this->gowaNotifier->normalizeRecipient((string) ($row->phone ?? ''));
            if ($normalized !== null) {
                $map[(string) $row->member_no][$normalized] = true;
            }
        }

        return $map;
    }
}
