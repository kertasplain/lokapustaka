<?php

namespace App\Services;

use App\Models\GowaNotificationLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Throwable;

class SecurityNotificationService
{
    /**
     * @var array<string, string>
     */
    private const COUNTRY_NAMES = [
        'ID' => 'Indonesia',
        'US' => 'Amerika Serikat',
        'SG' => 'Singapura',
        'MY' => 'Malaysia',
        'JP' => 'Jepang',
        'CN' => 'Tiongkok',
        'HK' => 'Hong Kong',
        'KR' => 'Korea Selatan',
        'GB' => 'Inggris',
        'DE' => 'Jerman',
        'NL' => 'Belanda',
        'FR' => 'Prancis',
        'RU' => 'Rusia',
        'AU' => 'Australia',
        'IN' => 'India',
        'VN' => 'Vietnam',
        'TH' => 'Thailand',
        'PH' => 'Filipina',
        'CA' => 'Kanada',
        'BR' => 'Brasil',
        'UA' => 'Ukraina',
        'T1' => 'Jaringan Tor',
    ];

    /**
     * @var list<string>
     */
    private const BOT_SIGNATURES = [
        'curl',
        'python-requests',
        'python-urllib',
        'httpx',
        'scrapy',
        'headlesschrome',
        'puppeteer',
        'playwright',
        'selenium',
        'phantomjs',
        'wget',
        'go-http-client',
        'nikto',
        'sqlmap',
        'zgrab',
        'masscan',
        'nuclei',
        'bot',
        'crawler',
        'spider',
    ];

    /**
     * @var list<string>
     */
    private const SENSITIVE_PATHS = [
        'login',
        'register',
        'forgot-password',
        'reset-password*',
        'dashboard',
        'superadmin*',
        'bidang*',
        'mitra*',
        'pustakawan*',
        'pemustaka-wa-tidak-valid*',
        'calendar-events*',
        'user*',
    ];

    public function __construct(
        private readonly SecurityNotificationSettingService $settings,
        private readonly GowaNotificationService $gowaNotifier,
        private readonly GowaSettingService $gowaSettings,
        private readonly SiteSettingCacheService $siteSettings,
    ) {}

    public function resolveClientIp(Request $request): string
    {
        $cfIp = trim((string) $request->header('CF-Connecting-IP', ''));
        if ($cfIp !== '' && filter_var($cfIp, FILTER_VALIDATE_IP) !== false) {
            return $cfIp;
        }

        return trim((string) ($request->ip() ?? ''));
    }

    public function isPrivateOrLocalIp(string $ip): bool
    {
        if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return true;
        }

        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }

    /**
     * @return array{country_code: string, country_name: string, location: string}
     */
    public function resolveGeoInfo(Request $request, string $ip): array
    {
        if ($this->isPrivateOrLocalIp($ip)) {
            return [
                'country_code' => 'LOCAL',
                'country_name' => 'Jaringan Lokal',
                'location' => 'Lokal / Privat',
            ];
        }

        $cfCountry = strtoupper(trim((string) $request->header('CF-IPCountry', '')));
        if (preg_match('/^[A-Z0-9]{2}$/', $cfCountry) === 1 && $cfCountry !== 'XX') {
            $name = self::COUNTRY_NAMES[$cfCountry] ?? $cfCountry;

            return [
                'country_code' => $cfCountry,
                'country_name' => $name,
                'location' => "{$name} ({$cfCountry})",
            ];
        }

        try {
            /** @var array{country_code: string, country_name: string, location: string} $geo */
            $geo = Cache::remember(
                "security_notif:geo:{$ip}",
                now()->addHours(24),
                function () use ($ip): array {
                    $response = Http::timeout(2)
                        ->acceptJson()
                        ->get("http://ip-api.com/json/{$ip}?fields=status,country,countryCode,city,isp");

                    if (! $response->successful() || $response->json('status') !== 'success') {
                        return [
                            'country_code' => '',
                            'country_name' => 'Tidak diketahui',
                            'location' => 'Tidak diketahui',
                        ];
                    }

                    $code = strtoupper(trim((string) $response->json('countryCode', '')));
                    $country = trim((string) $response->json('country', ''));
                    $city = trim((string) $response->json('city', ''));
                    $isp = trim((string) $response->json('isp', ''));

                    $name = self::COUNTRY_NAMES[$code] ?? ($country !== '' ? $country : ($code !== '' ? $code : 'Tidak diketahui'));
                    $parts = array_filter([$city, $code !== '' ? "{$name} ({$code})" : $name]);
                    $location = implode(', ', $parts) ?: 'Tidak diketahui';
                    if ($isp !== '') {
                        $location .= " — {$isp}";
                    }

                    return [
                        'country_code' => $code,
                        'country_name' => $name,
                        'location' => $location,
                    ];
                },
            );

            return $geo;
        } catch (Throwable) {
            return [
                'country_code' => '',
                'country_name' => 'Tidak diketahui',
                'location' => 'Tidak diketahui',
            ];
        }
    }

    public function detectBotUserAgent(?string $userAgent): ?string
    {
        $ua = trim((string) $userAgent);
        if ($ua === '') {
            return 'User-Agent kosong';
        }

        $lower = strtolower($ua);
        foreach (self::BOT_SIGNATURES as $signature) {
            if (str_contains($lower, $signature)) {
                return $signature;
            }
        }

        return null;
    }

    /**
     * @return array{ok: bool, skipped: bool, sent: int, failed: int}
     */
    public function notifyUserLogin(User $user, Request $request): array
    {
        try {
            $cfg = $this->settings->config();
            if (! $cfg['enabled'] || ! $cfg['login_enabled']) {
                return ['ok' => true, 'skipped' => true, 'sent' => 0, 'failed' => 0];
            }

            if ($cfg['login_scope'] === 'admin' && ! $user->isSuperadmin() && ! $user->isAdminBidangPerpustakaan()) {
                return ['ok' => true, 'skipped' => true, 'sent' => 0, 'failed' => 0];
            }

            $ip = $this->resolveClientIp($request);
            $cooldownKey = 'security_notif:cd:login:'.$user->id.':'.md5($ip);
            if (! Cache::add($cooldownKey, 1, now()->addMinute())) {
                return ['ok' => true, 'skipped' => true, 'sent' => 0, 'failed' => 0];
            }

            $geo = $this->resolveGeoInfo($request, $ip);
            $instansi = $this->instansiName();
            $waktu = $this->nowWibLabel();
            $ua = Str::limit(trim((string) ($request->userAgent() ?: 'Tidak diketahui')), 160);
            $role = $user->primaryRoleLabel();

            $message = implode("\n", [
                "🔐 *Notif Keamanan: Login Akun — {$instansi}*",
                '',
                "Nama: *{$user->name}*",
                "Email: {$user->email}",
                "Peran: {$role}",
                "IP: `{$ip}`",
                "Lokasi: {$geo['location']}",
                "Perangkat/UA: {$ua}",
                "Waktu: {$waktu}",
                '',
                '_Segera ubah kata sandi & periksa log bila aktivitas ini tidak dikenali._',
            ]);

            return $this->dispatchToRecipients(
                $message,
                'Superadmin (Login: '.$user->name.')',
                $user->id,
                GowaNotificationLog::SOURCE_SYSTEM,
            );
        } catch (Throwable $e) {
            Log::warning('Gagal memproses notifikasi keamanan login.', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'skipped' => true, 'sent' => 0, 'failed' => 0];
        }
    }

    /**
     * @return array{ok: bool, skipped: bool, sent: int, failed: int}
     */
    public function notifyBotLoginAttempt(Request $request, string $reason, ?string $email = null): array
    {
        try {
            $cfg = $this->settings->config();
            if (! $cfg['enabled'] || ! $cfg['bot_enabled']) {
                return ['ok' => true, 'skipped' => true, 'sent' => 0, 'failed' => 0];
            }

            $ip = $this->resolveClientIp($request);
            $cooldownKey = 'security_notif:cd:bot:'.md5($ip);
            if (! Cache::add($cooldownKey, 1, now()->addMinutes($cfg['cooldown_minutes']))) {
                return ['ok' => true, 'skipped' => true, 'sent' => 0, 'failed' => 0];
            }

            $geo = $this->resolveGeoInfo($request, $ip);
            $instansi = $this->instansiName();
            $waktu = $this->nowWibLabel();
            $targetEmail = trim((string) ($email ?? ''));
            $emailDisplay = $targetEmail !== '' ? $targetEmail : '(kosong)';
            $ua = Str::limit(trim((string) ($request->userAgent() ?: 'Kosong')), 160);
            $url = Str::limit($request->fullUrl(), 160);

            $message = implode("\n", [
                "🤖 *Peringatan Keamanan: Percobaan Login Bot — {$instansi}*",
                '',
                "Penyebab: *{$reason}*",
                "Email Sasaran: {$emailDisplay}",
                "IP: `{$ip}`",
                "Lokasi: {$geo['location']}",
                "User-Agent: {$ua}",
                "URL: {$url}",
                "Waktu: {$waktu}",
                '',
                "_Notifikasi serupa dari IP ini dijeda {$cfg['cooldown_minutes']} menit untuk mencegah spam._",
            ]);

            return $this->dispatchToRecipients(
                $message,
                'Superadmin (Bot Login: '.$ip.')',
                null,
                GowaNotificationLog::SOURCE_SYSTEM,
            );
        } catch (Throwable $e) {
            Log::warning('Gagal memproses notifikasi keamanan bot login.', [
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'skipped' => true, 'sent' => 0, 'failed' => 0];
        }
    }

    /**
     * @return array{ok: bool, skipped: bool, sent: int, failed: int}
     */
    public function inspectAndNotifyForeignIp(Request $request): array
    {
        try {
            $cfg = $this->settings->config();
            if (! $cfg['enabled'] || ! $cfg['foreign_ip_enabled']) {
                return ['ok' => true, 'skipped' => true, 'sent' => 0, 'failed' => 0];
            }

            if ($cfg['foreign_ip_scope'] === 'sensitive' && ! $this->isSensitiveRequest($request)) {
                return ['ok' => true, 'skipped' => true, 'sent' => 0, 'failed' => 0];
            }

            $ip = $this->resolveClientIp($request);
            if ($this->isPrivateOrLocalIp($ip) || $this->settings->isIpTrusted($ip)) {
                return ['ok' => true, 'skipped' => true, 'sent' => 0, 'failed' => 0];
            }

            $geo = $this->resolveGeoInfo($request, $ip);

            $shouldAlert = false;
            if ($cfg['foreign_ip_mode'] === 'non_whitelist') {
                $shouldAlert = true;
            } else {
                $code = strtoupper($geo['country_code']);
                $shouldAlert = $code !== ''
                    && $code !== 'LOCAL'
                    && ! in_array($code, $cfg['allowed_countries'], true);
            }

            if (! $shouldAlert) {
                return ['ok' => true, 'skipped' => true, 'sent' => 0, 'failed' => 0];
            }

            $cooldownKey = 'security_notif:cd:foreign_ip:'.md5($ip);
            if (! Cache::add($cooldownKey, 1, now()->addMinutes($cfg['cooldown_minutes']))) {
                return ['ok' => true, 'skipped' => true, 'sent' => 0, 'failed' => 0];
            }

            $instansi = $this->instansiName();
            $waktu = $this->nowWibLabel();
            $method = strtoupper($request->method());
            $path = '/'.ltrim($request->path(), '/');
            $user = $request->user();
            $akunLabel = $user ? "{$user->name} ({$user->email})" : 'Tamu (belum login)';
            $ua = Str::limit(trim((string) ($request->userAgent() ?: 'Kosong')), 160);
            $modeLabel = $cfg['foreign_ip_mode'] === 'non_whitelist'
                ? 'IP di luar whitelist tepercaya'
                : 'IP berasal dari luar negara yang diizinkan ('.implode(', ', $cfg['allowed_countries']).')';

            $message = implode("\n", [
                "🌍 *Peringatan Keamanan: Akses IP Luar — {$instansi}*",
                '',
                "Alasan: *{$modeLabel}*",
                "IP: `{$ip}`",
                "Negara/Lokasi: {$geo['location']}",
                "Akses: `{$method} {$path}`",
                "Akun: {$akunLabel}",
                "User-Agent: {$ua}",
                "Waktu: {$waktu}",
                '',
                "_Notifikasi serupa dari IP ini dijeda {$cfg['cooldown_minutes']} menit untuk mencegah spam._",
            ]);

            return $this->dispatchToRecipients(
                $message,
                'Superadmin (IP Luar: '.$ip.')',
                $user?->id,
                GowaNotificationLog::SOURCE_SYSTEM,
            );
        } catch (Throwable $e) {
            Log::warning('Gagal memproses notifikasi keamanan akses IP luar.', [
                'error' => $e->getMessage(),
            ]);

            return ['ok' => false, 'skipped' => true, 'sent' => 0, 'failed' => 0];
        }
    }

    /**
     * @return array{ok: bool, sent: int, failed: int, message: string}
     */
    public function sendTestNotification(User $triggeredBy): array
    {
        $gowaConfig = $this->gowaSettings->config();
        if ($gowaConfig['base_url'] === '') {
            return [
                'ok' => false,
                'sent' => 0,
                'failed' => 0,
                'message' => 'Server GOWA belum dikonfigurasi. Atur Base URL di menu Notifikasi WhatsApp (GOWA) terlebih dahulu.',
            ];
        }

        $recipients = $this->gowaNotifier->parseRecipients($this->settings->config()['recipients_raw']);
        if ($recipients === []) {
            return [
                'ok' => false,
                'sent' => 0,
                'failed' => 0,
                'message' => 'Isi dan simpan minimal 1 nomor WhatsApp / ID grup tujuan Superadmin terlebih dahulu.',
            ];
        }

        $instansi = $this->instansiName();
        $waktu = $this->nowWibLabel();
        $message = implode("\n", [
            "🛡️ *Uji Coba Notifikasi Keamanan — {$instansi}*",
            '',
            'Pengiriman uji coba notifikasi keamanan untuk Superadmin berhasil terhubung melalui GOWA.',
            "Dipicu oleh: *{$triggeredBy->name}* ({$triggeredBy->email})",
            "Waktu: {$waktu}",
            '',
            '_Peringatan login, bot login, dan akses IP luar akan dikirim ke tujuan ini._',
        ]);

        $dispatch = $this->dispatchToRecipients(
            $message,
            'Superadmin (Uji Coba Keamanan)',
            $triggeredBy->id,
            GowaNotificationLog::SOURCE_MANUAL,
        );

        return [
            'ok' => $dispatch['sent'] > 0,
            'sent' => $dispatch['sent'],
            'failed' => $dispatch['failed'],
            'message' => $dispatch['sent'] > 0
                ? "Uji coba notifikasi keamanan berhasil dikirim ke {$dispatch['sent']} tujuan".($dispatch['failed'] > 0 ? ", gagal {$dispatch['failed']} tujuan." : '.')
                : "Gagal mengirim uji coba notifikasi keamanan ({$dispatch['failed']} tujuan gagal).",
        ];
    }

    /**
     * @return array{ok: bool, skipped: bool, sent: int, failed: int}
     */
    private function dispatchToRecipients(
        string $message,
        string $recipientName,
        ?int $triggeredBy,
        string $source,
    ): array {
        $gowaConfig = $this->gowaSettings->config();
        if (! $gowaConfig['enabled'] || $gowaConfig['base_url'] === '') {
            return ['ok' => false, 'skipped' => true, 'sent' => 0, 'failed' => 0];
        }

        $recipients = $this->gowaNotifier->parseRecipients($this->settings->config()['recipients_raw']);
        if ($recipients === []) {
            return ['ok' => false, 'skipped' => true, 'sent' => 0, 'failed' => 0];
        }

        $sent = 0;
        $failed = 0;
        $lastRecipient = null;

        foreach ($recipients as $recipient) {
            if ($lastRecipient !== null && $lastRecipient !== $recipient) {
                Sleep::for(GowaNotificationService::INTER_RECIPIENT_DELAY_SECONDS)->seconds();
            }

            $res = $this->gowaNotifier->sendMessage($recipient, $message, [
                'notification_type' => GowaNotificationLog::TYPE_SECURITY_ALERT,
                'recipient_name' => $recipientName,
                'triggered_by' => $triggeredBy,
                'trigger_source' => $source,
            ]);
            $lastRecipient = $recipient;

            if ($res['ok']) {
                $sent++;
            } else {
                $failed++;
            }
        }

        return [
            'ok' => $sent > 0,
            'skipped' => false,
            'sent' => $sent,
            'failed' => $failed,
        ];
    }

    private function isSensitiveRequest(Request $request): bool
    {
        return $request->is(...self::SENSITIVE_PATHS);
    }

    private function instansiName(): string
    {
        $site = $this->siteSettings->all();

        return (string) ($site['instansi_nama'] ?? 'DISPUSPA KABUPATEN MAGELANG');
    }

    private function nowWibLabel(): string
    {
        return Carbon::now('Asia/Jakarta')->locale('id')->translatedFormat('d M Y H:i:s').' WIB';
    }
}
