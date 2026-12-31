<?php

namespace App\Actions\Fortify;

use App\Services\HcaptchaSettingService;
use App\Services\SecurityNotificationService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VerifyHcaptchaOnLogin
{
    public function __construct(
        private readonly HcaptchaSettingService $hcaptcha,
        private readonly SecurityNotificationService $securityNotifier,
    ) {}

    /**
     * @param  callable(Request): mixed  $next
     */
    public function handle(Request $request, callable $next): mixed
    {
        $email = (string) $request->input('email', '');

        if (trim((string) $request->input('hp_confirm_code', '')) !== '') {
            $this->securityNotifier->notifyBotLoginAttempt(
                $request,
                'Terdeteksi mengisi field honeypot tersembunyi pada form login',
                $email,
            );

            throw ValidationException::withMessages([
                'email' => 'Permintaan login ditolak oleh sistem keamanan.',
            ]);
        }

        $botMatch = $this->securityNotifier->detectBotUserAgent($request->userAgent());
        if ($botMatch !== null) {
            $this->securityNotifier->notifyBotLoginAttempt(
                $request,
                "User-Agent teridentifikasi sebagai bot/otomasi ({$botMatch})",
                $email,
            );
        }

        $result = $this->hcaptcha->verifyToken(
            (string) $request->input('h-captcha-response', ''),
            $request->ip(),
        );

        if (! $result['ok']) {
            $this->securityNotifier->notifyBotLoginAttempt(
                $request,
                'Gagal verifikasi hCaptcha: '.($result['error'] ?? 'Token tidak valid'),
                $email,
            );

            throw ValidationException::withMessages([
                'h-captcha-response' => $result['error'] ?? 'Verifikasi hCaptcha gagal.',
            ]);
        }

        return $next($request);
    }
}
