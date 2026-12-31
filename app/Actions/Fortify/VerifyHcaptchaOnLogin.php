<?php

namespace App\Actions\Fortify;

use App\Services\HcaptchaSettingService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VerifyHcaptchaOnLogin
{
    public function __construct(private readonly HcaptchaSettingService $hcaptcha) {}

    /**
     * @param  callable(Request): mixed  $next
     */
    public function handle(Request $request, callable $next): mixed
    {
        $result = $this->hcaptcha->verifyToken(
            (string) $request->input('h-captcha-response', ''),
            $request->ip(),
        );

        if (! $result['ok']) {
            throw ValidationException::withMessages([
                'h-captcha-response' => $result['error'] ?? 'Verifikasi hCaptcha gagal.',
            ]);
        }

        return $next($request);
    }
}
