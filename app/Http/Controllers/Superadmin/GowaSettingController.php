<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\TestGowaNotificationRequest;
use App\Http\Requests\Superadmin\UpdateGowaSettingsRequest;
use App\Models\GowaNotificationLog;
use App\Models\MitraActivationLog;
use App\Models\User;
use App\Services\GowaNotificationService;
use App\Services\GowaSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class GowaSettingController extends Controller
{
    public function __construct(
        private readonly GowaSettingService $gowaSettings,
        private readonly GowaNotificationService $gowaNotifier,
    ) {}

    public function edit(Request $request): Response
    {
        $allowedPerPage = [6, 12, 24, 50];

        $logSearch = trim((string) $request->query('log_search', ''));
        $logStatus = trim((string) $request->query('log_status', ''));
        $logPerPage = (int) $request->query('log_per_page', 6);
        if (! in_array($logPerPage, $allowedPerPage, true)) {
            $logPerPage = 6;
        }
        $tab = trim((string) $request->query('tab', ''));

        $notifSearch = trim((string) $request->query('notif_search', ''));
        $notifType = trim((string) $request->query('notif_type', ''));
        $notifStatus = trim((string) $request->query('notif_status', ''));
        $notifPerPage = (int) $request->query('notif_per_page', 6);
        if (! in_array($notifPerPage, $allowedPerPage, true)) {
            $notifPerPage = 6;
        }

        $notificationStats = [
            'total' => 0,
            'sent' => 0,
            'failed' => 0,
        ];

        $notificationLogs = [
            'data' => [],
            'links' => [],
            'from' => null,
            'to' => null,
            'total' => 0,
        ];

        if (Schema::hasTable('gowa_notification_logs')) {
            $notificationStats = [
                'total' => GowaNotificationLog::query()->count(),
                'sent' => GowaNotificationLog::query()->where('status', GowaNotificationLog::STATUS_SENT)->count(),
                'failed' => GowaNotificationLog::query()->where('status', GowaNotificationLog::STATUS_FAILED)->count(),
            ];

            $notifQuery = GowaNotificationLog::query()
                ->with('triggeredBy:id,name')
                ->latest('id');

            if ($notifSearch !== '') {
                $searchLower = '%'.mb_strtolower($notifSearch, 'UTF-8').'%';
                $notifQuery->where(function ($subQuery) use ($searchLower): void {
                    $subQuery->whereRaw("LOWER(COALESCE(recipient_name, '')) LIKE ?", [$searchLower])
                        ->orWhere('phone', 'like', $searchLower)
                        ->orWhereRaw('LOWER(message) LIKE ?', [$searchLower]);
                });
            }

            $validTypes = array_column(GowaNotificationLog::typeOptions(), 'value');
            if ($notifType !== '' && in_array($notifType, $validTypes, true)) {
                $notifQuery->where('notification_type', $notifType);
            }

            if (in_array($notifStatus, [
                GowaNotificationLog::STATUS_SENT,
                GowaNotificationLog::STATUS_FAILED,
            ], true)) {
                $notifQuery->where('status', $notifStatus);
            }

            $formatNotificationLog = fn (GowaNotificationLog $log): array => [
                'id' => $log->id,
                'notification_type' => $log->notification_type,
                'type_label' => $log->typeLabel(),
                'recipient_name' => $log->recipient_name,
                'phone' => $log->phone,
                'message' => $log->message,
                'message_excerpt' => Str::limit(trim((string) preg_replace('/\s+/', ' ', $log->message)), 110),
                'status' => $log->status,
                'status_label' => $log->statusLabel(),
                'http_status' => $log->http_status,
                'error_message' => $log->error_message,
                'triggered_by_name' => $log->triggeredBy?->name ?? $log->sourceLabel(),
                'source_label' => $log->sourceLabel(),
                'sent_at' => $log->sent_at?->format('d M Y H:i'),
                'created_at' => $log->created_at?->format('d M Y H:i'),
            ];

            $notificationLogs = $notifQuery
                ->paginate($notifPerPage, ['*'], 'notif_page')
                ->withQueryString()
                ->through($formatNotificationLog)
                ->toArray();
        }

        $activationStats = [
            'total' => 0,
            'sent' => 0,
            'failed' => 0,
            'skipped' => 0,
        ];

        $activationLogs = [
            'data' => [],
            'links' => [],
            'from' => null,
            'to' => null,
            'total' => 0,
        ];

        if (Schema::hasTable('mitra_activation_logs')) {
            $activationStats = [
                'total' => MitraActivationLog::query()->count(),
                'sent' => MitraActivationLog::query()->where('status', MitraActivationLog::STATUS_SENT)->count(),
                'failed' => MitraActivationLog::query()->where('status', MitraActivationLog::STATUS_FAILED)->count(),
                'skipped' => MitraActivationLog::query()->where('status', MitraActivationLog::STATUS_SKIPPED)->count(),
            ];

            $query = MitraActivationLog::query()
                ->with('user:id,email_verified_at,whatsapp_number')
                ->latest('id');

            if ($logSearch !== '') {
                $searchLower = '%'.mb_strtolower($logSearch, 'UTF-8').'%';
                $query->where(function ($subQuery) use ($searchLower): void {
                    $subQuery->whereRaw('LOWER(user_name) LIKE ?', [$searchLower])
                        ->orWhereRaw('LOWER(user_email) LIKE ?', [$searchLower])
                        ->orWhere('phone', 'like', $searchLower);
                });
            }

            if (in_array($logStatus, [
                MitraActivationLog::STATUS_SENT,
                MitraActivationLog::STATUS_FAILED,
                MitraActivationLog::STATUS_SKIPPED,
            ], true)) {
                $query->where('status', $logStatus);
            }

            $activationLogs = $query
                ->paginate($logPerPage)
                ->withQueryString()
                ->through(fn (MitraActivationLog $log): array => [
                    'id' => $log->id,
                    'user_id' => $log->user_id,
                    'user_name' => $log->user_name,
                    'user_email' => $log->user_email,
                    'phone' => $log->phone,
                    'trigger_type' => $log->trigger_type,
                    'trigger_label' => $log->triggerLabel(),
                    'status' => $log->status,
                    'status_label' => $log->statusLabel(),
                    'http_status' => $log->http_status,
                    'error_message' => $log->error_message,
                    'created_at' => $log->created_at?->format('d M Y H:i'),
                    'sent_at' => $log->sent_at?->format('d M Y H:i'),
                    'user_exists' => $log->user !== null,
                    'user_verified' => $log->user !== null && $log->user->hasVerifiedEmail(),
                    'can_resend' => $log->user !== null && ! $log->user->hasVerifiedEmail(),
                ])
                ->toArray();
        }

        return Inertia::render('Superadmin/Gowa/Index', [
            'gowa' => $this->gowaSettings->forFrontend(),
            'activationLogs' => $activationLogs,
            'activationStats' => $activationStats,
            'logFilters' => [
                'search' => $logSearch,
                'status' => $logStatus,
                'per_page' => $logPerPage,
                'tab' => $tab,
            ],
            'notificationLogs' => $notificationLogs,
            'notificationStats' => $notificationStats,
            'notificationTypeOptions' => GowaNotificationLog::typeOptions(),
            'notifFilters' => [
                'search' => $notifSearch,
                'type' => $notifType,
                'status' => $notifStatus,
                'per_page' => $notifPerPage,
            ],
        ]);
    }

    public function update(UpdateGowaSettingsRequest $request): RedirectResponse
    {
        $this->gowaSettings->update($request->validated());

        return redirect()->route('superadmin.gowa.edit')
            ->with('success', 'Pengaturan notifikasi WhatsApp (GOWA) berhasil disimpan.');
    }

    public function test(TestGowaNotificationRequest $request): RedirectResponse
    {
        $config = $this->gowaSettings->config();
        $target = trim((string) ($request->validated('test_phone') ?? ''));

        if ($target === '') {
            $recipients = $this->gowaNotifier->parseRecipients($config['admin_bidang_phones']);
            $target = $recipients[0] ?? '';
        }

        if ($target === '') {
            return redirect()->route('superadmin.gowa.edit')
                ->with('error', 'Isi nomor tujuan uji coba atau simpan daftar nomor WhatsApp Admin Bidang terlebih dahulu.');
        }

        $message = trim((string) ($request->validated('test_message') ?? ''));
        if ($message === '') {
            $message = 'Uji coba notifikasi GOWA dari SITEMO NPP DISPUSPA Kabupaten Magelang berhasil.';
        }

        $result = $this->gowaNotifier->sendMessage($target, $message, [
            'notification_type' => GowaNotificationLog::TYPE_TEST,
            'recipient_name' => 'Penerima Uji Coba',
            'triggered_by' => $request->user()?->id,
            'trigger_source' => GowaNotificationLog::SOURCE_MANUAL,
        ]);

        if ($result['ok']) {
            return redirect()->route('superadmin.gowa.edit')
                ->with('success', 'Pesan uji coba berhasil dikirim melalui GOWA ke '.$this->gowaNotifier->normalizeRecipient($target).'.');
        }

        return redirect()->route('superadmin.gowa.edit')
            ->with('error', $result['error'] ?? 'Gagal mengirim pesan uji coba melalui GOWA.');
    }

    public function status(): JsonResponse
    {
        $result = $this->gowaNotifier->checkAccountStatus();

        return response()->json([
            ...$result,
            'checked_at' => $this->gowaSettings->config()['account_checked_at'],
        ]);
    }

    public function checkStatus(): RedirectResponse
    {
        $result = $this->gowaNotifier->checkAccountStatus();

        if ($result['connected']) {
            return redirect()->route('superadmin.gowa.edit')
                ->with('success', $result['message']);
        }

        return redirect()->route('superadmin.gowa.edit')
            ->with('error', $result['message']);
    }

    public function resendActivation(User $user): RedirectResponse
    {
        if ($user->hasVerifiedEmail()) {
            return redirect()->route('superadmin.gowa.edit', ['tab' => 'riwayat'])
                ->with('success', 'Akun Mitra tersebut sudah aktif.');
        }

        $result = $this->gowaNotifier->sendMitraActivationLink($user, MitraActivationLog::TRIGGER_ADMIN);

        if ($result['ok']) {
            return redirect()->route('superadmin.gowa.edit', ['tab' => 'riwayat'])
                ->with('success', 'Tautan aktivasi berhasil dikirim ulang ke '.$user->whatsapp_number.' ('.$user->name.').');
        }

        return redirect()->route('superadmin.gowa.edit', ['tab' => 'riwayat'])
            ->with('error', $result['error'] ?? 'Gagal mengirim ulang tautan aktivasi via WhatsApp.');
    }
}
