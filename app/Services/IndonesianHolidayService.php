<?php

namespace App\Services;

use Carbon\Carbon;

class IndonesianHolidayService
{
    /**
     * Hari libur nasional dengan tanggal tetap setiap tahun (format MM-DD).
     *
     * @var array<string, string>
     */
    public const FIXED_ANNUAL_HOLIDAYS = [
        '01-01' => 'Tahun Baru Masehi',
        '05-01' => 'Hari Buruh Internasional',
        '06-01' => 'Hari Lahir Pancasila',
        '08-17' => 'Hari Kemerdekaan Republik Indonesia',
        '12-25' => 'Hari Raya Natal',
    ];

    /**
     * Hari libur nasional keagamaan / tanggal berubah per tahun (SKB 3 Menteri).
     *
     * @var array<int, array<string, string>>
     */
    public const MOVABLE_HOLIDAYS_BY_YEAR = [
        2026 => [
            '01-16' => 'Isra Mikraj Nabi Muhammad SAW',
            '02-17' => 'Tahun Baru Imlek 2577 Kongzili',
            '03-19' => 'Hari Suci Nyepi (Tahun Baru Saka 1948)',
            '03-21' => 'Hari Raya Idulfitri 1447 H',
            '03-22' => 'Hari Raya Idulfitri 1447 H',
            '04-03' => 'Wafat Yesus Kristus',
            '04-05' => 'Kebangkitan Yesus Kristus (Paskah)',
            '05-14' => 'Kenaikan Yesus Kristus',
            '05-27' => 'Hari Raya Iduladha 1447 H',
            '05-31' => 'Hari Raya Waisak 2570 BE',
            '06-17' => '1 Muharam Tahun Baru Islam 1448 H',
            '08-25' => 'Maulid Nabi Muhammad SAW',
        ],
        2027 => [
            '01-05' => 'Isra Mikraj Nabi Muhammad SAW 1448 H',
            '02-06' => 'Tahun Baru Imlek 2578 Kongzili',
            '03-08' => 'Hari Suci Nyepi (Tahun Baru Saka 1949)',
            '03-10' => 'Hari Raya Idulfitri 1448 H',
            '03-11' => 'Hari Raya Idulfitri 1448 H',
            '03-26' => 'Wafat Yesus Kristus',
            '03-28' => 'Kebangkitan Yesus Kristus (Paskah)',
            '05-06' => 'Kenaikan Yesus Kristus',
            '05-17' => 'Hari Raya Iduladha 1448 H',
            '05-20' => 'Hari Raya Waisak 2571 BE',
            '06-06' => '1 Muharam Tahun Baru Islam 1449 H',
            '08-15' => 'Maulid Nabi Muhammad SAW',
        ],
    ];

    public function __construct(private readonly InlisliteSettingService $settings) {}

    public function isSkipEnabled(): bool
    {
        return (bool) ($this->settings->config()['skip_holidays'] ?? true);
    }

    /**
     * Parsing daftar libur tambahan / cuti bersama dari textarea pengaturan.
     * Mendukung format:
     *   YYYY-MM-DD | Nama Libur
     *   YYYY-MM-DD - Nama Libur
     *   YYYY-MM-DD
     *
     * @return array<string, string>
     */
    public function parseCustomHolidays(string $raw): array
    {
        $map = [];
        $lines = preg_split('/\r?\n/', $raw) ?: [];

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            if (preg_match('/^(\d{4}-\d{2}-\d{2})(?:\s*[\|\-–:]\s*(.+))?$/u', $trimmed, $matches) !== 1) {
                continue;
            }

            $date = $matches[1];
            $name = isset($matches[2]) && trim($matches[2]) !== ''
                ? trim($matches[2])
                : 'Hari Libur Tambahan / Cuti Bersama';

            try {
                $parsed = Carbon::createFromFormat('Y-m-d', $date, 'Asia/Jakarta');
                if ($parsed && $parsed->format('Y-m-d') === $date) {
                    $map[$date] = $name;
                }
            } catch (\Throwable) {
                continue;
            }
        }

        ksort($map);

        return $map;
    }

    public function getHolidayName(?Carbon $date = null): ?string
    {
        $target = ($date ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta');
        $dateKey = $target->format('Y-m-d');
        $monthDay = $target->format('m-d');
        $year = (int) $target->format('Y');

        $customHolidays = $this->parseCustomHolidays((string) ($this->settings->config()['custom_holidays'] ?? ''));
        if (isset($customHolidays[$dateKey])) {
            return $customHolidays[$dateKey];
        }

        if (isset(self::FIXED_ANNUAL_HOLIDAYS[$monthDay])) {
            return self::FIXED_ANNUAL_HOLIDAYS[$monthDay];
        }

        if (isset(self::MOVABLE_HOLIDAYS_BY_YEAR[$year][$monthDay])) {
            return self::MOVABLE_HOLIDAYS_BY_YEAR[$year][$monthDay];
        }

        return null;
    }

    public function isHoliday(?Carbon $date = null): bool
    {
        return $this->getHolidayName($date) !== null;
    }

    public function shouldSkipScheduledNotifications(?Carbon $date = null): bool
    {
        return $this->isSkipEnabled() && $this->isHoliday($date);
    }

    /**
     * Daftar hari libur nasional & custom terdekat mulai dari tanggal $from.
     *
     * @return list<array{date: string, formatted_date: string, name: string, is_custom: bool}>
     */
    public function upcomingHolidays(?Carbon $from = null, int $limit = 5): array
    {
        $start = ($from ?? now('Asia/Jakarta'))->copy()->timezone('Asia/Jakarta')->startOfDay();
        $startDateStr = $start->format('Y-m-d');
        $startYear = (int) $start->format('Y');

        $entries = [];

        foreach ([$startYear, $startYear + 1] as $year) {
            foreach (self::FIXED_ANNUAL_HOLIDAYS as $md => $name) {
                $full = sprintf('%04d-%s', $year, $md);
                $entries[$full] = ['name' => $name, 'is_custom' => false];
            }

            foreach (self::MOVABLE_HOLIDAYS_BY_YEAR[$year] ?? [] as $md => $name) {
                $full = sprintf('%04d-%s', $year, $md);
                $entries[$full] = ['name' => $name, 'is_custom' => false];
            }
        }

        $custom = $this->parseCustomHolidays((string) ($this->settings->config()['custom_holidays'] ?? ''));
        foreach ($custom as $full => $name) {
            $entries[$full] = ['name' => $name, 'is_custom' => true];
        }

        ksort($entries);

        $upcoming = [];
        foreach ($entries as $full => $meta) {
            if ($full < $startDateStr) {
                continue;
            }

            $dt = Carbon::createFromFormat('Y-m-d', $full, 'Asia/Jakarta');
            $upcoming[] = [
                'date' => $full,
                'formatted_date' => $dt ? $dt->locale('id')->translatedFormat('d F Y') : $full,
                'name' => $meta['name'],
                'is_custom' => $meta['is_custom'],
            ];

            if (count($upcoming) >= $limit) {
                break;
            }
        }

        return $upcoming;
    }
}
