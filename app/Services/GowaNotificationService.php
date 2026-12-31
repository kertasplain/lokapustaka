<?php

namespace App\Services;

use App\Models\GowaNotificationLog;
use App\Models\MitraActivationLog;
use App\Models\PerpustakaanClaimRequest;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Sleep;
use Throwable;

class GowaNotificationService
{
    public const INTER_RECIPIENT_DELAY_SECONDS = 5;

    public function __construct(private readonly GowaSettingService $settings) {}

    public function normalizeRecipient(string $raw): ?string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^([^@\s]+)@(g\.us|s\.whatsapp\.net)$/i', $trimmed, $matches) === 1) {
            return $matches[1].'@'.strtolower($matches[2]);
        }

        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        if (strlen($digits) < 9) {
            return null;
        }

        return $digits;
    }

    public function normalizePhoneNumber(string $raw): ?string
    {
        $trimmed = trim($raw);
        if ($trimmed === '' || str_contains($trimmed, '@')) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        if (strlen($digits) < 9 || strlen($digits) > 15) {
            return null;
        }

        return $digits;
    }

    public function buildMitraActivationUrl(User $user): string
    {
        return URL::temporarySignedRoute(
            'mitra.activation.show',
            now()->addHours(24),
            [
                'id' => $user->getKey(),
                'hash' => sha1($user->getEmailForVerification()),
            ],
        );
    }

    public function formatMitraActivationMessage(User $user, string $activationUrl): string
    {
        $siteSettings = app(SiteSettingCacheService::class)->all();
        $siteName = trim((string) ($siteSettings['site_name'] ?? 'SITEMO NPP'));
        $instansi = trim((string) ($siteSettings['instansi_nama'] ?? 'Dinas Perpustakaan dan Kearsipan Kabupaten Magelang'));
        $defaultPassword = User::DEFAULT_MITRA_PASSWORD;
        $openMinutes = User::ACTIVATION_OPEN_WINDOW_MINUTES;

        return <<<TEXT
Halo *{$user->name}*,

Terima kasih telah mendaftar akun Mitra Perpustakaan pada *{$siteName}* ({$instansi}).

Silakan klik tautan berikut untuk mengaktifkan akun Anda:
{$activationUrl}

⏳ *Catatan:* Setelah tautan dibuka, tautan akan kedaluwarsa dalam *{$openMinutes} menit*. (Batas maksimal sebelum dibuka: 24 jam.)

Informasi login Anda:
• Email: {$user->email}
• Kata sandi default: {$defaultPassword}

Demi keamanan, segera ubah kata sandi Anda setelah berhasil masuk melalui menu *Profil & Keamanan*.

_Abaikan pesan ini jika Anda tidak merasa melakukan pendaftaran._
TEXT;
    }

    /**
     * @return array{ok: bool, skipped: bool, status: int|null, error: string|null, url: string|null}
     */
    public function sendMitraActivationLink(User $user, string $triggerType = MitraActivationLog::TRIGGER_REGISTER): array
    {
        $config = $this->settings->config();
        $rawPhone = trim((string) ($user->whatsapp_number ?? ''));
        $phone = $this->normalizePhoneNumber($rawPhone);

        if (! $config['enabled'] || $config['base_url'] === '') {
            $error = 'Layanan WhatsApp GOWA belum diaktifkan. Hubungi administrator untuk mengaktifkan akun.';

            $this->recordActivationLog(
                $user,
                $phone ?? $rawPhone,
                $triggerType,
                MitraActivationLog::STATUS_SKIPPED,
                null,
                $error,
            );

            return [
                'ok' => false,
                'skipped' => true,
                'status' => null,
                'error' => $error,
                'url' => null,
            ];
        }

        if ($phone === null) {
            $error = 'Nomor WhatsApp tidak valid.';

            $this->recordActivationLog(
                $user,
                $rawPhone,
                $triggerType,
                MitraActivationLog::STATUS_FAILED,
                null,
                $error,
            );

            return [
                'ok' => false,
                'skipped' => false,
                'status' => null,
                'error' => $error,
                'url' => null,
            ];
        }

        $user->forceFill(['activation_link_opened_at' => null])->save();

        $url = $this->buildMitraActivationUrl($user);
        $message = $this->formatMitraActivationMessage($user, $url);
        $result = $this->sendMessage($phone, $message, [
            'notification_type' => GowaNotificationLog::TYPE_MITRA_ACTIVATION,
            'recipient_name' => (string) $user->name,
            'triggered_by' => $triggerType === MitraActivationLog::TRIGGER_ADMIN ? auth()->id() : $user->id,
            'trigger_source' => $triggerType === MitraActivationLog::TRIGGER_ADMIN
                ? GowaNotificationLog::SOURCE_MANUAL
                : GowaNotificationLog::SOURCE_SYSTEM,
        ]);

        $this->recordActivationLog(
            $user,
            $phone,
            $triggerType,
            $result['ok'] ? MitraActivationLog::STATUS_SENT : MitraActivationLog::STATUS_FAILED,
            $result['status'],
            $result['error'],
        );

        return [
            'ok' => $result['ok'],
            'skipped' => false,
            'status' => $result['status'],
            'error' => $result['error'],
            'url' => $url,
        ];
    }

    private function recordActivationLog(
        User $user,
        string $phone,
        string $triggerType,
        string $status,
        ?int $httpStatus = null,
        ?string $errorMessage = null,
    ): void {
        try {
            if (! Schema::hasTable('mitra_activation_logs')) {
                return;
            }

            MitraActivationLog::create([
                'user_id' => $user->id,
                'user_name' => (string) $user->name,
                'user_email' => (string) $user->email,
                'phone' => mb_substr(trim($phone), 0, 40),
                'trigger_type' => $triggerType,
                'status' => $status,
                'http_status' => $httpStatus,
                'error_message' => $errorMessage,
                'sent_at' => $status === MitraActivationLog::STATUS_SENT ? now() : null,
            ]);
        } catch (Throwable $e) {
            Log::warning('Gagal mencatat riwayat pengiriman link aktivasi WhatsApp.', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * @return list<string>
     */
    public function parseRecipients(string $rawList): array
    {
        $parts = preg_split('/[\r\n,;]+/', $rawList) ?: [];
        $recipients = [];

        foreach ($parts as $part) {
            $normalized = $this->normalizeRecipient($part);
            if ($normalized !== null && ! in_array($normalized, $recipients, true)) {
                $recipients[] = $normalized;
            }
        }

        return array_values($recipients);
    }

    /**
     * @param  array{
     *     notification_type?: string,
     *     recipient_name?: string|null,
     *     triggered_by?: int|null,
     *     trigger_source?: string,
     *     skip_log?: bool,
     * }  $context
     * @return array{ok: bool, status: int|null, error: string|null}
     */
    public function sendMessage(string $recipient, string $message, array $context = []): array
    {
        $config = $this->settings->config();

        if ($config['base_url'] === '') {
            $error = 'URL server GOWA belum dikonfigurasi.';
            $this->recordNotificationLog($recipient, $message, false, null, $error, $context);

            return [
                'ok' => false,
                'status' => null,
                'error' => $error,
            ];
        }

        $normalized = $this->normalizeRecipient($recipient);
        if ($normalized === null) {
            $error = 'Format nomor WhatsApp / ID grup tujuan tidak valid.';
            $this->recordNotificationLog($recipient, $message, false, null, $error, $context);

            return [
                'ok' => false,
                'status' => null,
                'error' => $error,
            ];
        }

        $endpoint = rtrim($config['base_url'], '/').'/send/message';

        try {
            $client = Http::timeout($config['timeout'])
                ->acceptJson()
                ->asJson();

            if ($config['username'] !== '' || $config['password'] !== '') {
                $client = $client->withBasicAuth($config['username'], $config['password']);
            }

            if ($config['device_id'] !== '') {
                $client = $client->withHeaders([
                    'X-Device-Id' => $config['device_id'],
                ]);
            }

            $response = $client->post($endpoint, [
                'phone' => $normalized,
                'message' => $message,
            ]);

            if ($response->successful()) {
                $this->recordNotificationLog($normalized, $message, true, $response->status(), null, $context);

                return [
                    'ok' => true,
                    'status' => $response->status(),
                    'error' => null,
                ];
            }

            $jsonMessage = $response->json('message') ?? $response->json('error');
            $rawDetail = is_string($jsonMessage) ? trim($jsonMessage) : '';

            $errorMessage = 'Server GOWA mengembalikan status HTTP '.$response->status().'.';
            if ($rawDetail !== '') {
                $errorMessage .= ' '.$rawDetail;
            }

            if ($response->status() === 400) {
                $errorMessage = 'Nomor tidak ada di Whatsapp';
            }

            Log::warning('Gagal mengirim pesan WhatsApp melalui GOWA.', [
                'endpoint' => $endpoint,
                'recipient' => $normalized,
                'status' => $response->status(),
                'detail' => $rawDetail,
                'error' => $errorMessage,
            ]);

            $this->recordNotificationLog($normalized, $message, false, $response->status(), $errorMessage, $context);

            return [
                'ok' => false,
                'status' => $response->status(),
                'error' => $errorMessage,
            ];
        } catch (Throwable $e) {
            $errorMessage = 'Tidak dapat terhubung ke server GOWA: '.$e->getMessage();

            Log::warning('Gagal mengirim pesan WhatsApp melalui GOWA.', [
                'endpoint' => $endpoint,
                'recipient' => $normalized,
                'exception' => $e::class,
                'error' => $e->getMessage(),
            ]);

            $this->recordNotificationLog($normalized, $message, false, null, $errorMessage, $context);

            return [
                'ok' => false,
                'status' => null,
                'error' => $errorMessage,
            ];
        }
    }

    /**
     * @param  array{
     *     notification_type?: string,
     *     recipient_name?: string|null,
     *     triggered_by?: int|null,
     *     trigger_source?: string,
     *     skip_log?: bool,
     * }  $context
     */
    private function recordNotificationLog(
        string $phone,
        string $message,
        bool $ok,
        ?int $httpStatus,
        ?string $errorMessage,
        array $context = [],
    ): void {
        if (($context['skip_log'] ?? false) === true) {
            return;
        }

        try {
            if (! Schema::hasTable('gowa_notification_logs')) {
                return;
            }

            $triggeredBy = isset($context['triggered_by']) && is_numeric($context['triggered_by'])
                ? (int) $context['triggered_by']
                : null;

            $triggerSource = (string) ($context['trigger_source'] ?? (
                $triggeredBy !== null
                    ? GowaNotificationLog::SOURCE_MANUAL
                    : GowaNotificationLog::SOURCE_SYSTEM
            ));

            $recipientName = isset($context['recipient_name']) && trim((string) $context['recipient_name']) !== ''
                ? mb_substr(trim((string) $context['recipient_name']), 0, 191)
                : null;

            GowaNotificationLog::create([
                'notification_type' => mb_substr((string) ($context['notification_type'] ?? GowaNotificationLog::TYPE_GENERAL), 0, 40),
                'recipient_name' => $recipientName,
                'phone' => mb_substr(trim($phone), 0, 80),
                'message' => $message,
                'status' => $ok ? GowaNotificationLog::STATUS_SENT : GowaNotificationLog::STATUS_FAILED,
                'http_status' => $httpStatus,
                'error_message' => $errorMessage,
                'triggered_by' => $triggeredBy,
                'trigger_source' => mb_substr($triggerSource, 0, 40),
                'sent_at' => $ok ? now() : null,
            ]);
        } catch (Throwable $e) {
            Log::warning('Gagal mencatat riwayat pengiriman notifikasi GOWA.', [
                'phone' => $phone,
                'type' => $context['notification_type'] ?? GowaNotificationLog::TYPE_GENERAL,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function formatClaimMessage(PerpustakaanClaimRequest $claim): string
    {
        $claim->loadMissing(['user', 'perpustakaan']);

        $config = $this->settings->config();
        $wilayah = collect([
            $claim->perpustakaan?->desa,
            $claim->perpustakaan?->kecamatan,
        ])->filter()->implode(', ') ?: '-';

        $replacements = [
            '{nama_pemohon}' => (string) ($claim->user?->name ?? '-'),
            '{email_pemohon}' => (string) ($claim->user?->email ?? '-'),
            '{nama_perpustakaan}' => (string) ($claim->perpustakaan?->nama ?? '-'),
            '{npp}' => (string) ($claim->perpustakaan?->npp ?? '-'),
            '{wilayah}' => $wilayah,
            '{catatan}' => (string) ($claim->catatan_pemohon ?: '-'),
            '{link_persetujuan}' => route('bidang.klaim.index'),
        ];

        return strtr($config['message_template'], $replacements);
    }

    /**
     * @return array{skipped: bool, sent: int, failed: int}
     */
    public function notifyAdminBidangNewClaim(PerpustakaanClaimRequest $claim): array
    {
        $config = $this->settings->config();

        if (! $config['enabled'] || $config['base_url'] === '') {
            return ['skipped' => true, 'sent' => 0, 'failed' => 0];
        }

        $recipients = $this->parseRecipients($config['admin_bidang_phones']);
        if ($recipients === []) {
            return ['skipped' => true, 'sent' => 0, 'failed' => 0];
        }

        $message = $this->formatClaimMessage($claim);
        $sent = 0;
        $failed = 0;
        $lastRecipient = null;

        foreach ($recipients as $recipient) {
            if ($lastRecipient !== null && $lastRecipient !== $recipient) {
                Sleep::for(self::INTER_RECIPIENT_DELAY_SECONDS)->seconds();
            }

            $result = $this->sendMessage($recipient, $message, [
                'notification_type' => GowaNotificationLog::TYPE_CLAIM_NEW,
                'recipient_name' => 'Admin Bidang ('.($claim->perpustakaan?->nama ?? 'Klaim Baru').')',
                'triggered_by' => $claim->user_id,
                'trigger_source' => GowaNotificationLog::SOURCE_SYSTEM,
            ]);
            $lastRecipient = $recipient;

            if ($result['ok']) {
                $sent++;
            } else {
                $failed++;
            }
        }

        return [
            'skipped' => false,
            'sent' => $sent,
            'failed' => $failed,
        ];
    }

    public function extractPhoneFromJid(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        $withoutDomain = preg_replace('/@(s\.whatsapp\.net|c\.us|lid)$/i', '', $trimmed) ?? $trimmed;
        $withoutDevice = explode(':', $withoutDomain)[0];

        return preg_replace('/\D+/', '', $withoutDevice) ?? '';
    }

    /**
     * @return array{ok: bool, connected: bool, account_name: string, phone: string, message: string}
     */
    public function checkAccountStatus(): array
    {
        $config = $this->settings->config();

        if ($config['base_url'] === '') {
            $this->settings->saveAccountStatus(false);

            return [
                'ok' => false,
                'connected' => false,
                'account_name' => '',
                'phone' => '',
                'message' => 'Base URL server GOWA belum dikonfigurasi.',
            ];
        }

        $baseUrl = rtrim($config['base_url'], '/');
        $deviceId = $config['device_id'];

        $candidates = $deviceId !== ''
            ? [
                '/devices/'.rawurlencode($deviceId).'/status',
                '/devices',
                '/app/devices',
                '/app/status',
            ]
            : [
                '/app/devices',
                '/devices',
                '/app/status',
            ];

        $lastStatus = null;
        $serverReachable = false;
        $queue = $candidates;
        $visited = [];

        while ($queue !== []) {
            $path = array_shift($queue);
            if (in_array($path, $visited, true)) {
                continue;
            }
            $visited[] = $path;
            $endpoint = $baseUrl.$path;

            try {
                $client = Http::timeout(min($config['timeout'], 10))
                    ->acceptJson();

                if ($config['username'] !== '' || $config['password'] !== '') {
                    $client = $client->withBasicAuth($config['username'], $config['password']);
                }

                if ($deviceId !== '') {
                    $client = $client->withHeaders([
                        'X-Device-Id' => $deviceId,
                    ]);
                }

                $response = $client->get($endpoint);
            } catch (Throwable $e) {
                Log::warning('Gagal memeriksa status akun GOWA.', [
                    'endpoint' => $endpoint,
                    'exception' => $e::class,
                    'error' => $e->getMessage(),
                ]);

                if ($serverReachable) {
                    continue;
                }

                $this->settings->saveAccountStatus(false);

                return [
                    'ok' => false,
                    'connected' => false,
                    'account_name' => '',
                    'phone' => '',
                    'message' => 'Tidak dapat terhubung ke server GOWA: '.$e->getMessage(),
                ];
            }

            $lastStatus = $response->status();

            if (in_array($lastStatus, [401, 403], true)) {
                $this->settings->saveAccountStatus(false);

                return [
                    'ok' => false,
                    'connected' => false,
                    'account_name' => '',
                    'phone' => '',
                    'message' => 'Autentikasi server GOWA gagal (HTTP '.$lastStatus.'). Periksa Username dan Password Basic Auth.',
                ];
            }

            if (in_array($lastStatus, [404, 405], true)) {
                continue;
            }

            if (! $response->successful()) {
                continue;
            }

            $payload = $response->json();
            if (! is_array($payload)) {
                continue;
            }

            $serverReachable = true;
            $parsed = $this->parseDeviceStatusPayload($payload, $deviceId);

            if (! $parsed['connected']) {
                if ($parsed['phone'] === '' && $parsed['detected_device_id'] !== '') {
                    array_unshift($queue, '/devices/'.rawurlencode($parsed['detected_device_id']).'/status');
                }

                continue;
            }

            $this->settings->saveAccountStatus(true, $parsed['account_name'], $parsed['phone']);

            if ($parsed['connected']) {
                $label = $parsed['account_name'] !== '' ? $parsed['account_name'] : 'Akun WhatsApp';
                $nomor = $parsed['phone'] !== '' ? ' ('.$parsed['phone'].')' : '';

                return [
                    'ok' => true,
                    'connected' => true,
                    'account_name' => $parsed['account_name'],
                    'phone' => $parsed['phone'],
                    'message' => "Akun WhatsApp terhubung: {$label}{$nomor}.",
                ];
            }
        }

        $this->settings->saveAccountStatus(false);

        if ($serverReachable) {
            return [
                'ok' => true,
                'connected' => false,
                'account_name' => '',
                'phone' => '',
                'message' => 'Server GOWA aktif, tetapi belum ada nomor WhatsApp yang terhubung / login.',
            ];
        }

        return [
            'ok' => false,
            'connected' => false,
            'account_name' => '',
            'phone' => '',
            'message' => 'Endpoint status perangkat GOWA tidak ditemukan'.($lastStatus ? ' (HTTP '.$lastStatus.')' : '').'. Pastikan Base URL benar.',
        ];
    }

    /**
     * @param  array<mixed>  $payload
     * @return array{connected: bool, account_name: string, phone: string, detected_device_id: string}
     */
    private function parseDeviceStatusPayload(array $payload, string $deviceId): array
    {
        $empty = ['connected' => false, 'account_name' => '', 'phone' => '', 'detected_device_id' => ''];
        $results = $payload['results'] ?? null;

        if (is_array($results) && ! array_is_list($results) && (isset($results['data']) || isset($results['devices']))) {
            $data = $results['data'] ?? $results['devices'];
        } else {
            $data = $results ?? $payload['data'] ?? $payload;
        }

        if (! is_array($data) || $data === []) {
            return $empty;
        }

        if (array_is_list($data)) {

            $selected = null;

            if ($deviceId !== '') {
                foreach ($data as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $itemDeviceId = (string) ($item['device_id'] ?? $item['id'] ?? '');
                    if ($itemDeviceId === $deviceId) {
                        $selected = $item;
                        break;
                    }
                }
            }

            if ($selected === null) {
                foreach ($data as $item) {
                    if (! is_array($item)) {
                        continue;
                    }
                    $itemPhone = $this->extractAccountPhone($item);
                    if ($itemPhone !== '' && $this->resolveConnectedFlag($item, $itemPhone)) {
                        $selected = $item;
                        break;
                    }
                }
            }

            if ($selected === null) {
                $selected = is_array($data[0]) ? $data[0] : [];
            }

            $data = $selected;
        }

        $phone = $this->extractAccountPhone($data);
        $rawDeviceId = $data['device_id'] ?? $data['id'] ?? '';

        return [
            'connected' => $this->resolveConnectedFlag($data, $phone),
            'account_name' => $this->extractAccountName($data),
            'phone' => $phone,
            'detected_device_id' => is_scalar($rawDeviceId) ? trim((string) $rawDeviceId) : '',
        ];
    }

    /**
     * @param  array<mixed>  $item
     */
    private function extractAccountPhone(array $item): string
    {
        foreach (['phone_number', 'phoneNumber', 'phone', 'jid', 'device', 'user_jid', 'number'] as $key) {
            $value = $item[$key] ?? null;
            if (is_scalar($value) && trim((string) $value) !== '') {
                $phone = $this->extractPhoneFromJid((string) $value);
                if ($phone !== '') {
                    return $phone;
                }
            }
        }

        foreach (['device_id', 'id'] as $key) {
            $value = $item[$key] ?? null;
            if (is_scalar($value) && preg_match('/^\d{9,}(:\d+)?(@|$)/', trim((string) $value)) === 1) {
                return $this->extractPhoneFromJid((string) $value);
            }
        }

        return '';
    }

    /**
     * @param  array<mixed>  $item
     */
    private function extractAccountName(array $item): string
    {
        foreach (['name', 'display_name', 'displayName', 'push_name', 'pushName', 'verified_name'] as $key) {
            $value = $item[$key] ?? null;
            if (is_scalar($value) && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return '';
    }

    /**
     * @param  array<mixed>  $item
     */
    private function resolveConnectedFlag(array $item, string $phone): bool
    {
        $foundFlag = false;
        $connected = true;

        foreach (['is_logged_in', 'is_loggedIn', 'isLoggedIn', 'logged_in', 'is_connected', 'isConnected'] as $key) {
            if (array_key_exists($key, $item)) {
                $foundFlag = true;
                $connected = $connected && (bool) $item[$key];
            }
        }

        foreach (['state', 'status'] as $key) {
            $value = $item[$key] ?? null;
            if (is_string($value) && trim($value) !== '') {
                $foundFlag = true;
                $connected = $connected && in_array(strtolower(trim($value)), ['logged_in', 'loggedin', 'connected', 'online', 'ready', 'open'], true);
            }
        }

        if (! $foundFlag) {
            return $phone !== '';
        }

        return $connected;
    }
}
