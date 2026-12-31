<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\MitraActivationLog;
use App\Models\User;
use App\Services\GowaNotificationService;
use Closure;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class MitraActivationController extends Controller
{
    public function show(Request $request, int $id, string $hash): Response|RedirectResponse
    {
        $user = $this->resolveValidActivationUser($request, $id, $hash);

        if (! $user) {
            return Inertia::render('Auth/ActivateAccount', [
                'state' => 'invalid',
                'verifyUrl' => '',
                'userName' => '',
                'userEmail' => '',
                'whatsappNumber' => '',
                'isAuthenticated' => $request->user() !== null,
                'expiresAt' => '',
                'expiryMinutes' => User::ACTIVATION_OPEN_WINDOW_MINUTES,
            ]);
        }

        $isSameUser = $request->user() !== null && (int) $request->user()->id === (int) $user->id;

        if ($user->hasVerifiedEmail()) {
            if ($isSameUser) {
                return redirect()->to($this->targetDashboardUrl($user));
            }

            return Inertia::render('Auth/ActivateAccount', [
                'state' => 'already_verified',
                'verifyUrl' => '',
                'userName' => (string) $user->name,
                'userEmail' => (string) $user->email,
                'whatsappNumber' => (string) ($user->whatsapp_number ?? ''),
                'isAuthenticated' => false,
                'expiresAt' => '',
                'expiryMinutes' => User::ACTIVATION_OPEN_WINDOW_MINUTES,
            ]);
        }

        if ($user->isActivationLinkExpiredAfterOpen()) {
            return Inertia::render('Auth/ActivateAccount', [
                'state' => 'expired',
                'verifyUrl' => '',
                'userName' => (string) $user->name,
                'userEmail' => (string) $user->email,
                'whatsappNumber' => (string) ($user->whatsapp_number ?? ''),
                'isAuthenticated' => $isSameUser,
                'expiresAt' => '',
                'expiryMinutes' => User::ACTIVATION_OPEN_WINDOW_MINUTES,
            ]);
        }

        if ($user->activation_link_opened_at === null && ! $this->isLinkPreviewCrawler($request)) {
            $user->forceFill(['activation_link_opened_at' => now()])->save();
            $user->refresh();
        }

        $expiresAt = ($user->activation_link_opened_at ?? now())
            ->copy()
            ->addMinutes(User::ACTIVATION_OPEN_WINDOW_MINUTES);

        return Inertia::render('Auth/ActivateAccount', [
            'state' => 'ready',
            'verifyUrl' => $request->getRequestUri(),
            'userName' => (string) $user->name,
            'userEmail' => (string) $user->email,
            'whatsappNumber' => (string) ($user->whatsapp_number ?? ''),
            'isAuthenticated' => $isSameUser,
            'expiresAt' => $expiresAt->toIso8601String(),
            'expiryMinutes' => User::ACTIVATION_OPEN_WINDOW_MINUTES,
        ]);
    }

    public function verify(Request $request, int $id, string $hash): SymfonyResponse
    {
        $user = $this->resolveValidActivationUser($request, $id, $hash);

        if (! $user) {
            session()->flash('error', 'Tautan aktivasi tidak valid atau sudah kedaluwarsa.');

            return $this->redirectResponse($request, route('login'));
        }

        if ($user->hasVerifiedEmail()) {
            if ($request->user() && (int) $request->user()->id === (int) $user->id) {
                return $this->redirectResponse($request, $this->targetDashboardUrl($user));
            }

            session()->flash('login_email', $user->email);
            session()->flash('success', 'Akun Anda sudah aktif. Silakan masuk ke portal.');

            return $this->redirectResponse($request, route('login'));
        }

        if ($user->isActivationLinkExpiredAfterOpen()) {
            session()->flash(
                'error',
                'Tautan aktivasi sudah kedaluwarsa karena melebihi batas waktu '.User::ACTIVATION_OPEN_WINDOW_MINUTES.' menit setelah dibuka. Silakan kirim ulang tautan aktivasi via WhatsApp.',
            );

            $fallbackUrl = $request->user() ? route('verification.notice') : route('login');

            return $this->redirectResponse($request, $fallbackUrl);
        }

        if ($user->activation_link_opened_at === null) {
            $user->forceFill(['activation_link_opened_at' => now()])->save();
        }

        $user->markEmailAsVerified();
        event(new Verified($user));

        if ($user->isMitra() && (! $request->user() || (int) $request->user()->id !== (int) $user->id)) {
            Auth::login($user, true);
            $request->session()->regenerate();
        }

        $isSameUser = $request->user() && (int) $request->user()->id === (int) $user->id;

        if ($isSameUser) {
            session()->flash('success', 'Akun Mitra Anda berhasil diaktivasi! Selamat datang di Dashboard.');

            return $this->redirectResponse($request, $this->targetDashboardUrl($user));
        }

        session()->flash('login_email', $user->email);
        session()->flash('success', 'Akun Mitra Anda berhasil diaktivasi! Silakan masuk menggunakan email Anda.');

        return $this->redirectResponse($request, route('login'));
    }

    public function resend(Request $request, GowaNotificationService $gowa): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->hasVerifiedEmail()) {
            return redirect()->to($this->targetDashboardUrl($user));
        }

        $validated = $request->validate([
            'whatsapp_number' => [
                'required',
                'string',
                'max:30',
                function (string $attribute, mixed $value, Closure $fail) use ($gowa): void {
                    if ($gowa->normalizePhoneNumber((string) $value) === null) {
                        $fail('Masukkan nomor WhatsApp aktif yang valid (contoh: 081234567890).');
                    }
                },
            ],
        ], [
            'whatsapp_number.required' => 'Nomor WhatsApp aktif wajib diisi untuk mengirim ulang tautan aktivasi.',
        ]);

        $normalized = $gowa->normalizePhoneNumber((string) $validated['whatsapp_number']);

        if ($normalized !== null && $user->whatsapp_number !== $normalized) {
            $user->forceFill(['whatsapp_number' => $normalized])->save();
        }

        $result = $gowa->sendMitraActivationLink($user, MitraActivationLog::TRIGGER_RESEND);

        if ($result['ok']) {
            return redirect()->route('verification.notice')
                ->with('status', 'activation-link-sent');
        }

        return redirect()->route('verification.notice')
            ->with('activation_error', $result['error'] ?? 'Gagal mengirim tautan aktivasi via WhatsApp.');
    }

    private function resolveValidActivationUser(Request $request, int $id, string $hash): ?User
    {
        if (! $request->hasValidSignature()) {
            return null;
        }

        $user = User::query()->find($id);
        if (! $user) {
            return null;
        }

        if (! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return null;
        }

        return $user;
    }

    private function isLinkPreviewCrawler(Request $request): bool
    {
        $ua = strtolower((string) $request->userAgent());
        if ($ua === '') {
            return false;
        }

        foreach (['whatsapp', 'facebookexternalhit', 'facebot', 'twitterbot', 'telegrambot', 'slackbot', 'discordbot', 'linkedinbot'] as $token) {
            if (str_contains($ua, $token)) {
                return true;
            }
        }

        return false;
    }

    private function targetDashboardUrl(User $user): string
    {
        return $user->isMitra() ? route('mitra.dashboard') : route('dashboard');
    }

    private function redirectResponse(Request $request, string $url): SymfonyResponse
    {
        if ($request->header('X-Inertia')) {
            return Inertia::location($url);
        }

        return redirect()->to($url);
    }
}
