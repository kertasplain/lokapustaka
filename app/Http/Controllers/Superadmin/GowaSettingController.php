<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\TestGowaNotificationRequest;
use App\Http\Requests\Superadmin\UpdateGowaSettingsRequest;
use App\Models\MitraActivationLog;
use App\Models\User;
use App\Services\GowaNotificationService;
use App\Services\GowaSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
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
        $logSearch = trim((string) $request->query('log_search', ''));
        $logStatus = trim((string) $request->query('log_status', ''));
        $tab = trim((string) $request->query('tab', ''));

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
                ->paginate(15)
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
                'tab' => $tab,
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

        $result = $this->gowaNotifier->sendMessage($target, $message);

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
