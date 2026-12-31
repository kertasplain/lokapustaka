<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\UpdateInlisliteSettingsRequest;
use App\Models\GowaNotificationLog;
use App\Models\InlisliteReminderLog;
use App\Services\GowaNotificationService;
use App\Services\GowaSettingService;
use App\Services\IndonesianHolidayService;
use App\Services\InlisliteLibrarySyncService;
use App\Services\InlisliteReminderService;
use App\Services\InlisliteSettingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class InlisliteReminderController extends Controller
{
    public function __construct(
        private readonly InlisliteSettingService $settings,
        private readonly InlisliteReminderService $service,
        private readonly InlisliteLibrarySyncService $syncService,
        private readonly GowaSettingService $gowaSettings,
        private readonly GowaNotificationService $gowaNotifier,
        private readonly IndonesianHolidayService $holidays,
    ) {}

    public function edit(): Response
    {
        $config = $this->settings->config();
        $gowa = $this->gowaSettings->config();

        $logs = InlisliteReminderLog::query()
            ->with('triggeredBy:id,name')
            ->latest('id')
            ->limit(200)
            ->get()
            ->map(function (InlisliteReminderLog $log): array {
                $errorMessage = $log->error_message;
                if (is_string($errorMessage) && (str_contains($errorMessage, 'status HTTP 400') || stripos($errorMessage, 'not on WhatsApp') !== false)) {
                    $errorMessage = 'Nomor tidak ada di Whatsapp';
                }

                return [
                    'id' => $log->id,
                    'notification_type' => $log->notification_type ?: InlisliteReminderLog::TYPE_DUE_REMINDER,
                    'type_label' => $log->typeLabel(),
                    'due_date' => $log->due_date?->format('Y-m-d'),
                    'member_no' => $log->member_no,
                    'member_name' => $log->member_name,
                    'phone' => $log->phone,
                    'books_count' => $log->books_count,
                    'books_summary' => $log->books_summary,
                    'status' => $log->status,
                    'error_message' => $errorMessage,
                    'sent_at' => $log->sent_at?->format('d M Y H:i'),
                    'created_at' => $log->created_at?->format('d M Y H:i'),
                    'triggered_by_name' => $log->triggeredBy?->name ?? 'Jadwal Otomatis',
                    'timestamp_sort' => ($log->sent_at ?? $log->created_at)?->timestamp ?? 0,
                ];
            })
            ->values()
            ->all();

        $dailyReportLogs = [];
        if (Schema::hasTable('gowa_notification_logs')) {
            $dailyReportLogs = GowaNotificationLog::query()
                ->with('triggeredBy:id,name')
                ->where('notification_type', GowaNotificationLog::TYPE_DAILY_REPORT)
                ->latest('id')
                ->limit(100)
                ->get()
                ->map(fn (GowaNotificationLog $log): array => [
                    'id' => 'daily-'.$log->id,
                    'notification_type' => GowaNotificationLog::TYPE_DAILY_REPORT,
                    'type_label' => $log->typeLabel(),
                    'recipient_name' => $log->recipient_name,
                    'phone' => $log->phone,
                    'message' => $log->message,
                    'message_excerpt' => Str::limit(trim((string) preg_replace('/\s+/', ' ', $log->message)), 110),
                    'status' => $log->status,
                    'error_message' => $log->error_message,
                    'sent_at' => $log->sent_at?->format('d M Y H:i'),
                    'created_at' => $log->created_at?->format('d M Y H:i'),
                    'triggered_by_name' => $log->triggeredBy?->name ?? $log->sourceLabel(),
                    'timestamp_sort' => ($log->sent_at ?? $log->created_at)?->timestamp ?? 0,
                ])
                ->values()
                ->all();
        }

        $resolvedTarget = $this->syncService->resolveTargetPerpustakaan();
        $adminBidangRecipientsCount = count($this->gowaNotifier->parseRecipients($gowa['admin_bidang_phones']));
        $lastHeartbeat = Cache::get('scheduler:last_heartbeat_at');

        $interval = max(1, (int) ($config['sync_interval_minutes'] ?? 10));
        $nowWib = now('Asia/Jakarta');
        $minutesUntilNext = $interval - ($nowWib->minute % $interval);
        $nextSyncAt = $nowWib->copy()->addMinutes($minutesUntilNext)->startOfMinute()->format('d M Y H:i');

        return Inertia::render('Superadmin/Inlislite/Index', [
            'inlislite' => $this->settings->forFrontend(),
            'schedulerStatus' => [
                'active' => is_string($lastHeartbeat) && $lastHeartbeat !== '',
                'last_heartbeat_at' => is_string($lastHeartbeat) ? $lastHeartbeat : '',
                'next_sync_at' => $nextSyncAt,
            ],
            'gowaReady' => $gowa['base_url'] !== '',
            'gowaPhone' => $gowa['account_phone'],
            'adminBidangRecipientsCount' => $adminBidangRecipientsCount,
            'defaultDueDate' => now('Asia/Jakarta')->addDays($config['days_before'])->format('Y-m-d'),
            'todayDate' => $nowWib->format('Y-m-d'),
            'targetPerpustakaan' => $resolvedTarget ? [
                'id' => $resolvedTarget->id,
                'npp' => $resolvedTarget->npp,
                'nama' => $resolvedTarget->nama,
            ] : null,
            'logs' => $logs,
            'dailyReportLogs' => $dailyReportLogs,
            'holidayInfo' => [
                'is_holiday_today' => $this->holidays->isHoliday($nowWib),
                'today_holiday_name' => $this->holidays->getHolidayName($nowWib),
                'today_formatted' => $nowWib->copy()->locale('id')->translatedFormat('d F Y'),
                'upcoming' => $this->holidays->upcomingHolidays($nowWib, 5),
            ],
        ]);
    }

    public function update(UpdateInlisliteSettingsRequest $request): RedirectResponse
    {
        $this->settings->update($request->validated());

        return redirect()->route('superadmin.inlislite.edit')
            ->with('success', 'Pengaturan reminder INLISLite v3.3 berhasil disimpan.');
    }

    public function testConnection(): JsonResponse
    {
        return response()->json($this->service->testConnection());
    }

    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'due_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $targetDate = ! empty($validated['due_date'])
            ? Carbon::createFromFormat('Y-m-d', $validated['due_date'], 'Asia/Jakarta')
            : null;

        return response()->json($this->service->fetchDueLoans($targetDate));
    }

    public function send(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'due_date' => ['nullable', 'date_format:Y-m-d'],
            'force' => ['nullable', 'boolean'],
        ]);

        $targetDate = ! empty($validated['due_date'])
            ? Carbon::createFromFormat('Y-m-d', $validated['due_date'], 'Asia/Jakarta')
            : null;

        $result = $this->service->sendDueReminders(
            $request->user(),
            $targetDate,
            (bool) ($validated['force'] ?? false),
        );

        return redirect()->route('superadmin.inlislite.edit')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function previewCirculation(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:loan,return'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $targetDate = ! empty($validated['date'])
            ? Carbon::createFromFormat('Y-m-d', $validated['date'], 'Asia/Jakarta')
            : null;

        return response()->json($this->service->fetchCirculationEvents($validated['type'], $targetDate));
    }

    public function sendCirculation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:loan,return'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'force' => ['nullable', 'boolean'],
        ]);

        $targetDate = ! empty($validated['date'])
            ? Carbon::createFromFormat('Y-m-d', $validated['date'], 'Asia/Jakarta')
            : null;

        $result = $this->service->sendCirculationNotifications(
            $validated['type'],
            $request->user(),
            $targetDate,
            (bool) ($validated['force'] ?? false),
        );

        return redirect()->route('superadmin.inlislite.edit')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function syncData(Request $request): RedirectResponse
    {
        $result = $this->syncService->syncLibraryData($request->user());

        return redirect()->route('superadmin.inlislite.edit')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function sendDailyReport(Request $request): RedirectResponse
    {
        $result = $this->syncService->sendDailyReportToAdminBidang(null, true, $request->user());

        return redirect()->route('superadmin.inlislite.edit')
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
