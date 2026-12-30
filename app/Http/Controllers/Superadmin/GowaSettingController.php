<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\TestGowaNotificationRequest;
use App\Http\Requests\Superadmin\UpdateGowaSettingsRequest;
use App\Services\GowaNotificationService;
use App\Services\GowaSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class GowaSettingController extends Controller
{
    public function __construct(
        private readonly GowaSettingService $gowaSettings,
        private readonly GowaNotificationService $gowaNotifier,
    ) {}

    public function edit(): Response
    {
        return Inertia::render('Superadmin/Gowa/Index', [
            'gowa' => $this->gowaSettings->forFrontend(),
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
}
