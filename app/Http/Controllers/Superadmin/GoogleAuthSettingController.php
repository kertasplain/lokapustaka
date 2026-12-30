<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\UpdateGoogleAuthSettingsRequest;
use App\Services\GoogleAuthSettingService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class GoogleAuthSettingController extends Controller
{
    public function __construct(private readonly GoogleAuthSettingService $googleAuthSettings) {}

    public function edit(): Response
    {
        return Inertia::render('Superadmin/GoogleAuth/Index', [
            'googleAuth' => $this->googleAuthSettings->forFrontend(),
        ]);
    }

    public function update(UpdateGoogleAuthSettingsRequest $request): RedirectResponse
    {
        $this->googleAuthSettings->update($request->validated());

        return redirect()->route('superadmin.google-auth.edit')
            ->with('success', 'Pengaturan Google Auth (OAuth 2.0) berhasil disimpan.');
    }
}
