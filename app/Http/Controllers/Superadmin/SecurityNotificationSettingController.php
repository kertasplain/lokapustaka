<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\UpdateSecurityNotificationSettingsRequest;
use App\Models\GowaNotificationLog;
use App\Services\GowaNotificationService;
use App\Services\GowaSettingService;
use App\Services\SecurityNotificationService;
use App\Services\SecurityNotificationSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SecurityNotificationSettingController extends Controller
{
    public function __construct(
        private readonly SecurityNotificationSettingService $settings,
        private readonly SecurityNotificationService $securityNotifier,
        private readonly GowaSettingService $gowaSettings,
        private readonly GowaNotificationService $gowaNotifier,
    ) {}

    public function edit(Request $request): Response
    {
        $allowedPerPage = [6, 12, 24, 50];

        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $tab = trim((string) $request->query('tab', ''));
        $perPage = (int) $request->query('per_page', 6);
        if (! in_array($perPage, $allowedPerPage, true)) {
            $perPage = 6;
        }

        $gowa = $this->gowaSettings->config();
        $cfg = $this->settings->config();

        $logStats = [
            'total' => 0,
            'sent' => 0,
            'failed' => 0,
        ];

        $logs = [
            'data' => [],
            'links' => [],
            'from' => null,
            'to' => null,
            'total' => 0,
        ];

        if (Schema::hasTable('gowa_notification_logs')) {
            $baseQuery = GowaNotificationLog::query()
                ->where('notification_type', GowaNotificationLog::TYPE_SECURITY_ALERT);

            $logStats = [
                'total' => (clone $baseQuery)->count(),
                'sent' => (clone $baseQuery)->where('status', GowaNotificationLog::STATUS_SENT)->count(),
                'failed' => (clone $baseQuery)->where('status', GowaNotificationLog::STATUS_FAILED)->count(),
            ];

            $query = (clone $baseQuery)
                ->with('triggeredBy:id,name')
                ->latest('id');

            if ($search !== '') {
                $pattern = '%'.mb_strtolower($search, 'UTF-8').'%';
                $query->where(function ($subQuery) use ($pattern): void {
                    $subQuery->whereRaw("LOWER(COALESCE(recipient_name, '')) LIKE ?", [$pattern])
                        ->orWhere('phone', 'like', $pattern)
                        ->orWhereRaw('LOWER(message) LIKE ?', [$pattern]);
                });
            }

            if (in_array($status, [
                GowaNotificationLog::STATUS_SENT,
                GowaNotificationLog::STATUS_FAILED,
            ], true)) {
                $query->where('status', $status);
            }

            $logs = $query
                ->paginate($perPage)
                ->withQueryString()
                ->through(fn (GowaNotificationLog $log): array => [
                    'id' => $log->id,
                    'recipient_name' => $log->recipient_name,
                    'phone' => $log->phone,
                    'message' => $log->message,
                    'message_excerpt' => Str::limit(trim((string) preg_replace('/\s+/', ' ', $log->message)), 110),
                    'status' => $log->status,
                    'status_label' => $log->statusLabel(),
                    'error_message' => $log->error_message,
                    'triggered_by_name' => $log->triggeredBy?->name ?? $log->sourceLabel(),
                    'source_label' => $log->sourceLabel(),
                    'sent_at' => $log->sent_at?->format('d M Y H:i'),
                    'created_at' => $log->created_at?->format('d M Y H:i'),
                ])
                ->toArray();
        }

        return Inertia::render('Superadmin/SecurityNotification/Index', [
            'securityNotif' => $this->settings->forFrontend(),
            'gowaReady' => $gowa['enabled'] && $gowa['base_url'] !== '',
            'recipientsCount' => count($this->gowaNotifier->parseRecipients($cfg['recipients_raw'])),
            'logs' => $logs,
            'logStats' => $logStats,
            'logFilters' => [
                'search' => $search,
                'status' => $status,
                'per_page' => $perPage,
                'tab' => $tab,
            ],
        ]);
    }

    public function update(UpdateSecurityNotificationSettingsRequest $request): RedirectResponse
    {
        $this->settings->update($request->validated());

        return redirect()->route('superadmin.security-notifications.edit')
            ->with('success', 'Pengaturan notifikasi keamanan Superadmin berhasil disimpan.');
    }

    public function test(Request $request): RedirectResponse
    {
        $result = $this->securityNotifier->sendTestNotification($request->user());

        return redirect()->route('superadmin.security-notifications.edit')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
