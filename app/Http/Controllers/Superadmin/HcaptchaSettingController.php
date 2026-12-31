<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\UpdateHcaptchaSettingsRequest;
use App\Services\HcaptchaSettingService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class HcaptchaSettingController extends Controller
{
    public function __construct(private readonly HcaptchaSettingService $hcaptchaSettings) {}

    public function edit(): Response
    {
        return Inertia::render('Superadmin/Hcaptcha/Index', [
            'hcaptcha' => $this->hcaptchaSettings->forFrontend(),
        ]);
    }

    public function update(UpdateHcaptchaSettingsRequest $request): RedirectResponse
    {
        $this->hcaptchaSettings->update($request->validated());

        return redirect()->route('superadmin.hcaptcha.edit')
            ->with('success', 'Pengaturan keamanan login hCaptcha berhasil disimpan.');
    }
}
